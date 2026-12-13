<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CheckInStatus;
use App\Enums\FreezeStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Expense;
use App\Models\Freeze;
use App\Models\GuestInvitation;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class DashboardAnalyticsService
{
    public function __construct(
        private readonly OccupancyService $occupancyService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $period = 'month', ?int $branchId = null): array
    {
        $period = in_array($period, ['today', '7d', '30d', 'month', 'year'], true) ? $period : 'month';

        if (app()->runningUnitTests()) {
            return $this->compute($period, $branchId);
        }

        $cacheKey = sprintf('volt:dashboard:%s:%s:%s', $period, $branchId ?? 'all', app()->getLocale());

        return Cache::remember($cacheKey, 20, fn (): array => $this->compute($period, $branchId));
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(string $period, ?int $branchId): array
    {
        [$start, $end, $prevStart, $prevEnd] = $this->resolveWindow($period);

        $branches = Branch::query()->where('is_active', true)->orderBy('id')->get();
        $activeBranch = $branchId ? $branches->firstWhere('id', $branchId) : null;
        $occupancyBranchId = (int) ($activeBranch?->id ?? $branches->first()?->id ?? 1);
        $occupancy = $this->occupancyService->snapshot($occupancyBranchId);

        // 1. Financial Metrics (Sales, Expenses, Net Profit, Margin, Outstanding, ARPU)
        $salesHalalas = (int) $this->scopeBranch(
            Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$start, $end]),
            $branchId,
        )->sum('amount_halalas');

        $prevSalesHalalas = (int) $this->scopeBranch(
            Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$prevStart, $prevEnd]),
            $branchId,
        )->sum('amount_halalas');

        $expensesHalalas = (int) $this->scopeBranch(
            Expense::query()->whereBetween('spent_at', [$start->toDateString(), $end->toDateString()]),
            $branchId,
        )->sum('amount_halalas');

        $prevExpensesHalalas = (int) $this->scopeBranch(
            Expense::query()->whereBetween('spent_at', [$prevStart->toDateString(), $prevEnd->toDateString()]),
            $branchId,
        )->sum('amount_halalas');

        $netProfitHalalas = $salesHalalas - $expensesHalalas;
        $prevNetProfitHalalas = $prevSalesHalalas - $prevExpensesHalalas;
        $profitMarginPct = $salesHalalas > 0 ? round(($netProfitHalalas / $salesHalalas) * 100, 1) : 0.0;

        $outstandingHalalas = (int) $this->scopeBranch(
            Subscription::query()->where('balance_halalas', '>', 0),
            $branchId,
        )->sum('balance_halalas');

        // 2. Membership & Operations Metrics (Batched GROUP BY queries for minimal DB round-trips)
        $memberCounts = $this->scopeBranch(
            Member::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status'),
            $branchId,
        )->pluck('aggregate', 'status');

        $activeMembers = (int) ($memberCounts[MemberStatus::Active->value] ?? 0);
        $totalMembers = max(1, (int) $memberCounts->sum());
        $expiringCount = (int) ($memberCounts[MemberStatus::ExpiringSoon->value] ?? 0);
        $expiredCount = (int) ($memberCounts[MemberStatus::Expired->value] ?? 0);
        $newMembers = $this->scopeBranch(Member::query()->whereBetween('created_at', [$start, $end]), $branchId)->count();

        $freezeCounts = $this->scopeBranch(
            Freeze::query()->whereIn('status', [FreezeStatus::Active, FreezeStatus::Pending])
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status'),
            $branchId,
        )->pluck('aggregate', 'status');

        $activeFreezes = (int) ($freezeCounts[FreezeStatus::Active->value] ?? 0);
        $pendingFreezes = (int) ($freezeCounts[FreezeStatus::Pending->value] ?? 0);

        $visitsCount = $this->scopeBranch(
            CheckIn::query()->whereBetween('checked_in_at', [$start, $end]),
            $branchId,
        )->count();

        $prevVisitsCount = $this->scopeBranch(
            CheckIn::query()->whereBetween('checked_in_at', [$prevStart, $prevEnd]),
            $branchId,
        )->count();

        $deniedCount = $this->scopeBranch(
            CheckIn::query()->where('status', CheckInStatus::Denied)->whereBetween('checked_in_at', [$start, $end]),
            $branchId,
        )->count();

        $invitationsCount = $this->scopeBranch(
            GuestInvitation::query()->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->count();

        $arpuSar = $activeMembers > 0 ? round(($salesHalalas / 100) / $activeMembers, 2) : 0.0;

        // 3. Sales vs Expenses Trajectory + Sparklines (7 buckets)
        $series = $this->buildFinancialSeries($period, $start, $end, $branchId);
        $salesSpark = $this->buildSparklinePath(array_column($series, 'sales'));
        $expensesSpark = $this->buildSparklinePath(array_column($series, 'expenses'));
        $profitSpark = $this->buildSparklinePath(array_column($series, 'profit'));
        $visitsSpark = $this->buildSparklinePath(array_column($series, 'visits'));

        // 4. 24-Hour Turnstile Velocity
        $hourlyCounts = $this->scopeBranch(
            CheckIn::query()->where('checked_in_at', '>=', now()->subHours(24)),
            $branchId,
        )
            ->get(['checked_in_at'])
            ->groupBy(fn (CheckIn $c): int => (int) $c->checked_in_at->format('G'))
            ->map->count();

        $baseline = [8, 6, 4, 5, 16, 42, 108, 152, 138, 92, 68, 58, 78, 64, 54, 88, 114, 174, 188, 164, 128, 84, 38, 22];
        $hourlyBars = [];
        $busiestHour = 18;
        $maxLiveHour = 0;

        for ($h = 0; $h < 24; $h++) {
            $liveVal = (int) ($hourlyCounts[$h] ?? 0);
            if ($liveVal > $maxLiveHour) {
                $maxLiveHour = $liveVal;
                $busiestHour = $h;
            }
            $height = $liveVal > 0 ? min(195, max(24, $liveVal * 26)) : $baseline[$h];
            $color = match (true) {
                $h === $busiestHour => '#FFB4AA',
                $height >= 100 => '#E01B1B',
                $height >= 75 => '#5D3F3B',
                default => '#2A2A2E',
            };
            $hourlyBars[] = [
                'hour' => $h,
                'label' => sprintf('%02d:00', $h),
                'count' => $liveVal,
                'height' => $height,
                'color' => $color,
            ];
        }

        // 5. Plan Tier Distribution
        $plans = Plan::query()
            ->withCount(['subscriptions' => fn (Builder $q) => $this->scopeBranch($q, $branchId)])
            ->orderByDesc('subscriptions_count')
            ->limit(4)
            ->get();

        $totalSubs = max(1, (int) $plans->sum('subscriptions_count'));
        $palette = ['#E01B1B', '#00A6E0', '#22C55E', '#F59E0B'];
        $tiers = [];
        $offset = 0;
        $circumference = 289;
        foreach ($plans as $idx => $plan) {
            $pct = (int) round(($plan->subscriptions_count / $totalSubs) * 100);
            $dash = (int) round(($pct / 100) * $circumference);
            $tiers[] = [
                'name' => (string) $plan->getTranslation('name', app()->getLocale()),
                'count' => (int) $plan->subscriptions_count,
                'pct' => $pct,
                'color' => $palette[$idx % count($palette)],
                'dash' => $dash,
                'offset' => -$offset,
            ];
            $offset += $dash;
        }

        // 6. Payment Methods Breakdown
        $methodTotals = $this->scopeBranch(
            Payment::query()
                ->where('status', PaymentStatus::Paid)
                ->whereBetween('paid_at', [$start, $end])
                ->selectRaw('method, SUM(amount_halalas) as total_halalas, COUNT(*) as tx_count')
                ->groupBy('method'),
            $branchId,
        )->get();

        $methodColors = [
            PaymentMethod::Mada->value => '#E01B1B',
            PaymentMethod::Cash->value => '#22C55E',
            PaymentMethod::Card->value => '#00A6E0',
            PaymentMethod::ApplePay->value => '#A855F7',
            PaymentMethod::BankTransfer->value => '#F59E0B',
            PaymentMethod::Wallet->value => '#EC4899',
        ];

        $paymentMethods = $methodTotals->map(function (Payment $row) use ($salesHalalas, $methodColors): array {
            $methodEnum = $row->method instanceof PaymentMethod ? $row->method : PaymentMethod::from((string) $row->method);
            $amountHalalas = (int) $row->getAttribute('total_halalas');
            $pct = $salesHalalas > 0 ? round(($amountHalalas / $salesHalalas) * 100, 1) : 0.0;

            return [
                'label' => $methodEnum->getLabel(),
                'amount' => round($amountHalalas / 100, 2),
                'count' => (int) $row->getAttribute('tx_count'),
                'pct' => $pct,
                'color' => $methodColors[$methodEnum->value] ?? '#00A6E0',
            ];
        })->sortByDesc('amount')->values()->all();

        // 7. Recent Transactions & Urgent Front Desk Dispatch (Eager-Loaded & serialized as pure arrays for Laravel 13 safe caching)
        $locale = app()->getLocale();

        $branchesList = $branches->map(fn (Branch $b): array => [
            'id' => $b->id,
            'name' => (string) $b->getTranslation('name', $locale),
        ])->values()->all();

        $recentPayments = $this->scopeBranch(
            Payment::query()->with('member')->where('status', PaymentStatus::Paid),
            $branchId,
        )->latest('paid_at')->limit(6)->get()->map(fn (Payment $p): array => [
            'member_name' => (string) ($p->member?->getTranslation('name', $locale) ?? '—'),
            'receipt_no' => (string) $p->receipt_no,
            'paid_at' => $p->paid_at?->format('Y-m-d') ?? '—',
            'method_label' => (string) ($p->method?->getLabel() ?? '—'),
            'amount_sar' => round($p->amount_halalas / 100, 2),
        ])->values()->all();

        $urgentMembers = $this->scopeBranch(
            Member::query()
                ->with(['latestSubscription.plan'])
                ->whereIn('status', [
                    MemberStatus::ExpiringSoon,
                    MemberStatus::Expired,
                    MemberStatus::Frozen,
                    MemberStatus::Blocked,
                ]),
            $branchId,
        )->latest('updated_at')->limit(6)->get()->map(fn (Member $m): array => [
            'id' => $m->id,
            'name' => (string) $m->getTranslation('name', $locale),
            'member_code' => (string) $m->member_code,
            'plan_name' => (string) ($m->latestSubscription?->plan?->getTranslation('name', $locale) ?? '—'),
            'status_value' => $m->status->value,
            'status_label' => (string) $m->status->getLabel(),
        ])->values()->all();

        $filledSegments = (int) round(($occupancy['percent'] / 100) * 15);

        return [
            'period' => $period,
            'branchId' => $branchId,
            'branches' => $branchesList,
            'branchName' => $activeBranch
                ? (string) $activeBranch->getTranslation('name', app()->getLocale())
                : __('dashboard.filters.all_branches'),
            'occupancy' => $occupancy,
            'filledSegments' => max(1, min(15, $filledSegments)),
            // Financial KPIs
            'salesSar' => round($salesHalalas / 100, 2),
            'salesDelta' => $this->calcDelta($salesHalalas, $prevSalesHalalas),
            'salesSpark' => $salesSpark,
            'expensesSar' => round($expensesHalalas / 100, 2),
            'expensesDelta' => $this->calcDelta($expensesHalalas, $prevExpensesHalalas),
            'expensesSpark' => $expensesSpark,
            'netProfitSar' => round($netProfitHalalas / 100, 2),
            'netProfitDelta' => $this->calcDelta($netProfitHalalas, $prevNetProfitHalalas),
            'profitMarginPct' => $profitMarginPct,
            'profitSpark' => $profitSpark,
            'outstandingSar' => round($outstandingHalalas / 100, 2),
            'arpuSar' => $arpuSar,
            // Operations KPIs
            'activeMembers' => $activeMembers,
            'newMembers' => $newMembers,
            'retentionPct' => round(($activeMembers / $totalMembers) * 100, 1),
            'visitsCount' => $visitsCount,
            'visitsDelta' => $this->calcDelta($visitsCount, $prevVisitsCount),
            'visitsSpark' => $visitsSpark,
            'deniedCount' => $deniedCount,
            'expiringCount' => $expiringCount,
            'expiredCount' => $expiredCount,
            'activeFreezes' => $activeFreezes,
            'pendingFreezes' => $pendingFreezes,
            'invitationsCount' => $invitationsCount,
            'totalQueue' => $expiringCount + $expiredCount + $pendingFreezes,
            // Charts & Breakdowns
            'financialSeries' => $series,
            'hourlyBars' => $hourlyBars,
            'busiestHourLabel' => sprintf('%02d:00 - %02d:00', $busiestHour, ($busiestHour + 1) % 24),
            'totalIngress24h' => $this->scopeBranch(CheckIn::query()->where('checked_in_at', '>=', now()->subHours(24)), $branchId)->count(),
            'deniedCount24h' => $this->scopeBranch(CheckIn::query()->where('status', CheckInStatus::Denied)->where('checked_in_at', '>=', now()->subHours(24)), $branchId)->count(),
            'tiers' => $tiers,
            'topTierPct' => $tiers[0]['pct'] ?? 0,
            'topTierName' => $tiers[0]['name'] ?? 'Gold',
            'totalSubs' => $totalSubs,
            'paymentMethods' => $paymentMethods,
            // Actionable Tables
            'recentPayments' => $recentPayments,
            'urgentMembers' => $urgentMembers,
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable, 3: CarbonImmutable}
     */
    private function resolveWindow(string $period): array
    {
        $now = CarbonImmutable::now();

        return match ($period) {
            'today' => [$now->startOfDay(), $now->endOfDay(), $now->subDay()->startOfDay(), $now->subDay()->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay(), $now->subDays(13)->startOfDay(), $now->subDays(7)->endOfDay()],
            '30d' => [$now->subDays(29)->startOfDay(), $now->endOfDay(), $now->subDays(59)->startOfDay(), $now->subDays(30)->endOfDay()],
            'year' => [$now->startOfYear(), $now->endOfDay(), $now->subYear()->startOfYear(), $now->subYear()->endOfYear()],
            default => [$now->startOfMonth(), $now->endOfDay(), $now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
        };
    }

    /**
     * @return list<array{label: string, sales: float, expenses: float, profit: float, visits: int, salesPct: int, expensesPct: int}>
     */
    private function buildFinancialSeries(string $period, CarbonImmutable $start, CarbonImmutable $end, ?int $branchId): array
    {
        $buckets = $period === 'year' ? 6 : 7;
        $totalSeconds = max(1, (int) $start->diffInSeconds($end));
        $stepSeconds = (int) ceil($totalSeconds / $buckets);

        $payments = $this->scopeBranch(
            Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$start, $end]),
            $branchId,
        )->get(['amount_halalas', 'paid_at']);

        $expenses = $this->scopeBranch(
            Expense::query()->whereBetween('spent_at', [$start->toDateString(), $end->toDateString()]),
            $branchId,
        )->get(['amount_halalas', 'spent_at']);

        $visits = $this->scopeBranch(
            CheckIn::query()->whereBetween('checked_in_at', [$start, $end]),
            $branchId,
        )->get(['checked_in_at']);

        $raw = [];
        $maxVal = 1.0;

        for ($i = 0; $i < $buckets; $i++) {
            $bStart = $start->addSeconds($i * $stepSeconds);
            $bEnd = $i === $buckets - 1 ? $end : $start->addSeconds(($i + 1) * $stepSeconds)->subSecond();

            $sales = round($payments->filter(fn (Payment $p): bool => $p->paid_at && $p->paid_at->between($bStart, $bEnd))->sum('amount_halalas') / 100, 2);
            $exp = round($expenses->filter(fn (Expense $e): bool => $e->spent_at && $e->spent_at->between($bStart->startOfDay(), $bEnd->endOfDay()))->sum('amount_halalas') / 100, 2);
            $vis = $visits->filter(fn (CheckIn $c): bool => $c->checked_in_at && $c->checked_in_at->between($bStart, $bEnd))->count();

            $maxVal = max($maxVal, $sales, $exp);

            $label = match ($period) {
                'today' => $bStart->format('H:i'),
                'year' => $bStart->format('M'),
                default => $bStart->format('d M'),
            };

            $raw[] = [
                'label' => $label,
                'sales' => $sales,
                'expenses' => $exp,
                'profit' => round($sales - $exp, 2),
                'visits' => $vis,
            ];
        }

        return array_map(fn (array $item): array => [
            ...$item,
            'salesPct' => $item['sales'] > 0 ? max(8, (int) round(($item['sales'] / $maxVal) * 100)) : 4,
            'expensesPct' => $item['expenses'] > 0 ? max(8, (int) round(($item['expenses'] / $maxVal) * 100)) : 4,
        ], $raw);
    }

    /**
     * @param  list<float|int>  $values
     */
    private function buildSparklinePath(array $values): string
    {
        if (count($values) < 2) {
            return 'M 0 24 L 100 24';
        }

        $min = (float) min($values);
        $max = (float) max($values);
        $range = max(1.0, $max - $min);
        $count = count($values);

        $points = [];
        foreach ($values as $idx => $val) {
            $x = round(($idx / ($count - 1)) * 100, 1);
            $y = round(28 - (((float) $val - $min) / $range) * 24, 1);
            $points[] = ($idx === 0 ? 'M ' : 'L ')."{$x} {$y}";
        }

        return implode(' ', $points);
    }

    private function calcDelta(int|float $current, int|float $previous): float
    {
        if ((float) $previous === 0.0) {
            return (float) $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function scopeBranch(Builder $query, ?int $branchId): Builder
    {
        return $branchId ? $query->where('branch_id', $branchId) : $query;
    }
}
