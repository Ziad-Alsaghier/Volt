<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AddonCategory;
use App\Enums\CheckInStatus;
use App\Enums\DenialReason;
use App\Enums\FreezeStatus;
use App\Enums\LeadTemperature;
use App\Enums\MemberAddonStatus;
use App\Enums\MemberStatus;
use App\Enums\OfferStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StageType;
use App\Enums\SubscriptionStatus;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Expense;
use App\Models\Freeze;
use App\Models\Lead;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use App\Models\Offer;
use App\Models\Payment;
use App\Models\PipelineStage;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class ReportsAnalyticsService
{
    public function __construct(
        private readonly OccupancyService $occupancyService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $tab, string $startDate, string $endDate, ?int $branchId = null): array
    {
        $tab = in_array($tab, ['finance', 'members', 'addons', 'attendance', 'crm'], true) ? $tab : 'finance';
        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $end = CarbonImmutable::parse($endDate)->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        if (app()->runningUnitTests()) {
            return $this->compute($tab, $start, $end, $branchId);
        }

        $key = sprintf(
            'volt:reports:%s:%s:%s:%s:%s',
            $tab,
            $start->toDateString(),
            $end->toDateString(),
            $branchId ?? 'all',
            app()->getLocale(),
        );

        return Cache::remember($key, 30, fn (): array => $this->compute($tab, $start, $end, $branchId));
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public function exportDataset(string $tab, string $startDate, string $endDate, ?int $branchId = null): array
    {
        $data = $this->build($tab, $startDate, $endDate, $branchId);
        $currency = (string) config('volt.currency_symbol', 'ج.م');

        return match ($tab) {
            'members' => [
                'headers' => [__('reports.csv.metric'), __('reports.csv.value')],
                'rows' => [
                    [__('reports.members.total'), (string) $data['kpis']['total']],
                    [__('reports.members.active'), (string) $data['kpis']['active']],
                    [__('reports.members.expiring'), (string) $data['kpis']['expiring']],
                    [__('reports.members.expired'), (string) $data['kpis']['expired']],
                    [__('reports.members.frozen'), (string) $data['kpis']['frozen']],
                    [__('reports.members.new_in_period'), (string) $data['kpis']['new_in_period']],
                    [__('reports.members.retention_rate'), $data['kpis']['retention_pct'].'%'],
                ],
            ],
            'addons' => [
                'headers' => [__('reports.addons.category'), __('reports.addons.assigned'), __('reports.addons.revenue')." ({$currency})", __('reports.addons.used_sessions'), __('reports.addons.total_sessions'), __('reports.addons.utilization')],
                'rows' => array_map(
                    static fn (array $r): array => [
                        (string) $r['label'],
                        (string) $r['count'],
                        number_format((float) $r['revenue'], 2, '.', ''),
                        (string) $r['used'],
                        (string) $r['total'],
                        $r['pct'].'%',
                    ],
                    $data['categories'],
                ),
            ],
            'attendance' => [
                'headers' => [__('reports.attendance.hour'), __('reports.attendance.visits')],
                'rows' => array_map(
                    static fn (array $h): array => [$h['label'], (string) $h['count']],
                    $data['hourly'],
                ),
            ],
            'crm' => [
                'headers' => [__('reports.crm.stage'), __('reports.crm.leads_count'), __('reports.crm.share'), __('reports.crm.expected_value')." ({$currency})"],
                'rows' => array_map(
                    static fn (array $s): array => [
                        (string) $s['label'],
                        (string) $s['count'],
                        $s['pct'].'%',
                        number_format((float) $s['value'], 2, '.', ''),
                    ],
                    $data['funnel'],
                ),
            ],
            default => [
                'headers' => [__('reports.finance.bucket'), __('reports.finance.revenue')." ({$currency})", __('reports.finance.expenses')." ({$currency})", __('reports.finance.net_profit')." ({$currency})"],
                'rows' => array_map(
                    static fn (array $b): array => [
                        (string) $b['label'],
                        number_format((float) $b['sales'], 2, '.', ''),
                        number_format((float) $b['expenses'], 2, '.', ''),
                        number_format((float) $b['profit'], 2, '.', ''),
                    ],
                    $data['series'],
                ),
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(string $tab, CarbonImmutable $start, CarbonImmutable $end, ?int $branchId): array
    {
        return match ($tab) {
            'members' => $this->buildMembersReport($start, $end, $branchId),
            'addons' => $this->buildAddonsReport($start, $end, $branchId),
            'attendance' => $this->buildAttendanceReport($start, $end, $branchId),
            'crm' => $this->buildCrmReport($start, $end, $branchId),
            default => $this->buildFinanceReport($start, $end, $branchId),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFinanceReport(CarbonImmutable $start, CarbonImmutable $end, ?int $branchId): array
    {
        $days = max(1, (int) $start->diffInDays($end) + 1);
        $prevEnd = $start->subSecond();
        $prevStart = $prevEnd->subDays($days - 1)->startOfDay();

        $salesHalalas = (int) $this->scopeBranch(
            Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$start, $end]),
            $branchId,
        )->sum('amount_halalas');

        $prevSalesHalalas = (int) $this->scopeBranch(
            Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$prevStart, $prevEnd]),
            $branchId,
        )->sum('amount_halalas');

        $refundedHalalas = (int) $this->scopeBranch(
            Payment::query()->where('status', PaymentStatus::Refunded)->whereBetween('paid_at', [$start, $end]),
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

        $subTaxHalalas = (int) $this->scopeBranch(
            Subscription::query()->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->sum('tax_halalas');

        $addonTaxHalalas = (int) $this->scopeBranch(
            MemberAddon::query()->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->sum('tax_halalas');

        $subOutstanding = (int) $this->scopeBranch(
            Subscription::query()->where('balance_halalas', '>', 0)->where('status', '!=', SubscriptionStatus::Cancelled),
            $branchId,
        )->sum('balance_halalas');

        $addonOutstanding = (int) $this->scopeBranch(
            MemberAddon::query()->where('balance_halalas', '>', 0)->where('status', '!=', MemberAddonStatus::Cancelled),
            $branchId,
        )->sum('balance_halalas');

        $sales = round($salesHalalas / 100, 2);
        $expenses = round($expensesHalalas / 100, 2);
        $netProfit = round(($salesHalalas - $expensesHalalas) / 100, 2);
        $prevProfit = round(($prevSalesHalalas - $prevExpensesHalalas) / 100, 2);
        $marginPct = $salesHalalas > 0 ? round((($salesHalalas - $expensesHalalas) / $salesHalalas) * 100, 1) : 0.0;
        $outstanding = round(($subOutstanding + $addonOutstanding) / 100, 2);
        $taxTotal = round(($subTaxHalalas + $addonTaxHalalas) / 100, 2);
        $refunded = round($refundedHalalas / 100, 2);

        // Series (7 balanced buckets across selected range)
        $bucketCount = min(10, max(5, $days <= 7 ? $days : 7));
        $bucketSize = max(1, (int) ceil($days / $bucketCount));
        $series = [];
        $salesValues = [];
        $expenseValues = [];
        $profitValues = [];

        $cursor = $start;
        while ($cursor->lte($end)) {
            $bEnd = $cursor->addDays($bucketSize - 1)->endOfDay();
            if ($bEnd->gt($end)) {
                $bEnd = $end;
            }

            $bSales = ((int) $this->scopeBranch(
                Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$cursor, $bEnd]),
                $branchId,
            )->sum('amount_halalas')) / 100;

            $bExp = ((int) $this->scopeBranch(
                Expense::query()->whereBetween('spent_at', [$cursor->toDateString(), $bEnd->toDateString()]),
                $branchId,
            )->sum('amount_halalas')) / 100;

            $bProfit = round($bSales - $bExp, 2);
            $series[] = [
                'label' => $cursor->format('M d'),
                'sales' => round($bSales, 2),
                'expenses' => round($bExp, 2),
                'profit' => $bProfit,
            ];
            $salesValues[] = $bSales;
            $expenseValues[] = $bExp;
            $profitValues[] = max(0.0, $bProfit);

            $cursor = $bEnd->addDay()->startOfDay();
        }

        $maxBar = max(1.0, max(array_merge([1.0], $salesValues, $expenseValues)));
        foreach ($series as &$item) {
            $item['sales_pct'] = $item['sales'] > 0 ? max(5.0, round(($item['sales'] / $maxBar) * 100, 1)) : 0.0;
            $item['expenses_pct'] = $item['expenses'] > 0 ? max(5.0, round(($item['expenses'] / $maxBar) * 100, 1)) : 0.0;
        }
        unset($item);

        // Payment Methods breakdown
        $pmPalette = [
            PaymentMethod::Mada->value => '#E01B1B',
            PaymentMethod::Cash->value => '#22C55E',
            PaymentMethod::Card->value => '#00A6E0',
            PaymentMethod::ApplePay->value => '#A855F7',
            PaymentMethod::BankTransfer->value => '#F59E0B',
        ];
        $pmRows = $this->scopeBranch(
            Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$start, $end]),
            $branchId,
        )
            ->selectRaw('method, COUNT(*) as tx_count, SUM(amount_halalas) as total_halalas')
            ->groupBy('method')
            ->get();

        $paymentMethods = [];
        foreach ($pmRows as $row) {
            $methodEnum = $row->method instanceof PaymentMethod ? $row->method : PaymentMethod::tryFrom((string) $row->method);
            $val = (string) ($methodEnum?->value ?? $row->method);
            $amt = ((int) $row->total_halalas) / 100;
            $paymentMethods[] = [
                'label' => $methodEnum?->getLabel() ?? $val,
                'count' => (int) $row->tx_count,
                'amount' => round($amt, 2),
                'pct' => $salesHalalas > 0 ? round((((int) $row->total_halalas) / $salesHalalas) * 100, 1) : 0.0,
                'color' => $pmPalette[$val] ?? '#94A3B8',
            ];
        }
        usort($paymentMethods, static fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        // Expense Categories breakdown
        $expRows = $this->scopeBranch(
            Expense::query()->with('category')->whereBetween('spent_at', [$start->toDateString(), $end->toDateString()]),
            $branchId,
        )
            ->get()
            ->groupBy('category_id');

        $expenseCategories = [];
        foreach ($expRows as $group) {
            $cat = $group->first()?->category;
            $sumHalalas = (int) $group->sum('amount_halalas');
            $expenseCategories[] = [
                'label' => $cat ? (string) $cat->getTranslation('name', app()->getLocale()) : __('reports.uncategorized'),
                'count' => $group->count(),
                'amount' => round($sumHalalas / 100, 2),
                'pct' => $expensesHalalas > 0 ? round(($sumHalalas / $expensesHalalas) * 100, 1) : 0.0,
            ];
        }
        usort($expenseCategories, static fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        // Recent Paid Payments
        $recentPayments = $this->scopeBranch(
            Payment::query()->with(['member', 'memberAddon'])->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$start, $end]),
            $branchId,
        )
            ->latest('paid_at')
            ->limit(8)
            ->get()
            ->map(static fn (Payment $p): array => [
                'receipt' => (string) $p->receipt_no,
                'member' => (string) ($p->member?->getTranslation('name', app()->getLocale()) ?? '—'),
                'source' => $p->member_addon_id !== null ? __('addons.singular') : __('subscriptions.singular'),
                'method' => $p->method?->getLabel() ?? '—',
                'amount' => round($p->amount_halalas / 100, 2),
                'date' => $p->paid_at?->format('Y-m-d H:i') ?? '—',
            ])
            ->all();

        return [
            'kpis' => [
                'sales' => $sales,
                'sales_delta' => $this->deltaPct($salesHalalas, $prevSalesHalalas),
                'expenses' => $expenses,
                'expenses_delta' => $this->deltaPct($expensesHalalas, $prevExpensesHalalas),
                'net_profit' => $netProfit,
                'profit_delta' => $this->deltaPct((int) round($netProfit * 100), (int) round($prevProfit * 100)),
                'margin_pct' => $marginPct,
                'tax_total' => $taxTotal,
                'outstanding' => $outstanding,
                'refunded' => $refunded,
            ],
            'sparks' => [
                'sales' => $this->sparkPath($salesValues),
                'expenses' => $this->sparkPath($expenseValues),
                'profit' => $this->sparkPath($profitValues),
            ],
            'series' => $series,
            'payment_methods' => $paymentMethods,
            'expense_categories' => $expenseCategories,
            'recent_payments' => $recentPayments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMembersReport(CarbonImmutable $start, CarbonImmutable $end, ?int $branchId): array
    {
        $base = fn () => $this->scopeBranch(Member::query(), $branchId);
        $total = $base()->count();
        $active = $base()->where('status', MemberStatus::Active)->count();
        $expiring = $base()->where('status', MemberStatus::ExpiringSoon)->count();
        $frozen = $base()->where('status', MemberStatus::Frozen)->count();
        $expired = $base()->where('status', MemberStatus::Expired)->count();
        $blocked = $base()->where('status', MemberStatus::Blocked)->count();
        $newInPeriod = $base()->whereBetween('created_at', [$start, $end])->count();
        $retentionPct = $total > 0 ? round((($active + $expiring + $frozen) / $total) * 100, 1) : 0.0;

        // Donut arcs
        $segments = [
            ['label' => MemberStatus::Active->getLabel(), 'count' => $active, 'color' => '#22C55E'],
            ['label' => MemberStatus::ExpiringSoon->getLabel(), 'count' => $expiring, 'color' => '#F59E0B'],
            ['label' => MemberStatus::Frozen->getLabel(), 'count' => $frozen, 'color' => '#00A6E0'],
            ['label' => MemberStatus::Expired->getLabel(), 'count' => $expired, 'color' => '#E01B1B'],
            ['label' => MemberStatus::Blocked->getLabel(), 'count' => $blocked, 'color' => '#64748B'],
        ];
        $circumference = 2 * M_PI * 42;
        $offset = 0.0;
        $donutArcs = [];
        foreach ($segments as $seg) {
            $pct = $total > 0 ? ($seg['count'] / $total) * 100 : 0.0;
            $dash = ($pct / 100) * $circumference;
            $donutArcs[] = [
                'label' => $seg['label'],
                'count' => $seg['count'],
                'pct' => round($pct, 1),
                'color' => $seg['color'],
                'dasharray' => round($dash, 2).' '.round($circumference, 2),
                'dashoffset' => round(-$offset, 2),
            ];
            $offset += $dash;
        }

        // Plans distribution
        $subsGrouped = $this->scopeBranch(
            Subscription::query()->with('plan')->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->get()->groupBy('plan_id');

        $totalSubRev = max(1, (int) $subsGrouped->flatten()->sum('total_halalas'));
        $plansBreakdown = [];
        foreach ($subsGrouped as $group) {
            $plan = $group->first()?->plan;
            $revHalalas = (int) $group->sum('total_halalas');
            $plansBreakdown[] = [
                'label' => $plan ? (string) $plan->getTranslation('name', app()->getLocale()) : '—',
                'count' => $group->count(),
                'revenue' => round($revHalalas / 100, 2),
                'pct' => round(($revHalalas / $totalSubRev) * 100, 1),
                'color' => $plan?->color ?: '#E01B1B',
            ];
        }
        usort($plansBreakdown, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        // Freeze stats
        $freezes = $this->scopeBranch(
            Freeze::query()->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->get();

        $freezeStats = [
            'active' => $freezes->where('status', FreezeStatus::Active)->count(),
            'pending' => $freezes->where('status', FreezeStatus::Pending)->count(),
            'completed' => $freezes->where('status', FreezeStatus::Completed)->count(),
            'total_days' => (int) $freezes->sum('days'),
            'fees_collected' => round(((int) $freezes->where('fee_waived', false)->sum('fee_halalas')) / 100, 2),
        ];

        $recentSubs = $this->scopeBranch(
            Subscription::query()->with(['member', 'plan'])->whereBetween('created_at', [$start, $end]),
            $branchId,
        )
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(static fn (Subscription $s): array => [
                'member' => (string) ($s->member?->getTranslation('name', app()->getLocale()) ?? '—'),
                'code' => (string) ($s->member?->member_code ?? '—'),
                'plan' => (string) ($s->plan?->getTranslation('name', app()->getLocale()) ?? '—'),
                'status' => $s->status->getLabel(),
                'total' => round($s->total_halalas / 100, 2),
                'balance' => round($s->balance_halalas / 100, 2),
                'ends_at' => $s->ends_at?->format('Y-m-d') ?? '—',
            ])
            ->all();

        return [
            'kpis' => [
                'total' => $total,
                'active' => $active,
                'expiring' => $expiring,
                'frozen' => $frozen,
                'expired' => $expired,
                'new_in_period' => $newInPeriod,
                'retention_pct' => $retentionPct,
            ],
            'donut' => $donutArcs,
            'plans' => $plansBreakdown,
            'freeze_stats' => $freezeStats,
            'recent_subscriptions' => $recentSubs,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAddonsReport(CarbonImmutable $start, CarbonImmutable $end, ?int $branchId): array
    {
        $addons = $this->scopeBranch(
            MemberAddon::query()->with(['addon', 'trainer', 'member'])->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->get();

        $allActiveCount = $this->scopeBranch(
            MemberAddon::query()->where('status', MemberAddonStatus::Active),
            $branchId,
        )->count();

        $usages = $this->scopeBranch(
            MemberAddonUsage::query()->with(['memberAddon.addon', 'member', 'performer'])->whereBetween('used_at', [$start, $end]),
            $branchId,
        )->latest('used_at')->get();

        $totalRevenueHalalas = (int) $addons->sum('total_halalas');
        $totalSessions = (int) $addons->sum(fn (MemberAddon $ma): int => (int) ($ma->sessions_total ?? 0));
        $usedSessions = (int) $addons->sum('sessions_used');
        $deductedQty = (int) $usages->whereNull('reversed_at')->sum('quantity');
        $reversedQty = (int) $usages->whereNotNull('reversed_at')->sum('quantity');

        $catColors = [
            AddonCategory::Classes->value => '#00A6E0',
            AddonCategory::Coaching->value => '#E01B1B',
            AddonCategory::Nutrition->value => '#22C55E',
            AddonCategory::General->value => '#94A3B8',
        ];

        $categories = [];
        foreach (AddonCategory::cases() as $cat) {
            $group = $addons->filter(fn (MemberAddon $ma): bool => $ma->category === $cat);
            $cRev = (int) $group->sum('total_halalas');
            $cTotal = (int) $group->sum(fn (MemberAddon $ma): int => (int) ($ma->sessions_total ?? 0));
            $cUsed = (int) $group->sum('sessions_used');
            $categories[] = [
                'key' => $cat->value,
                'label' => $cat->getLabel(),
                'count' => $group->count(),
                'revenue' => round($cRev / 100, 2),
                'total' => $cTotal,
                'used' => $cUsed,
                'pct' => $cTotal > 0 ? round(($cUsed / $cTotal) * 100, 1) : 0.0,
                'color' => $catColors[$cat->value] ?? '#94A3B8',
            ];
        }

        // Trainer / specialist leaderboard
        $trainers = [];
        foreach ($addons->groupBy('trainer_id') as $group) {
            $trainer = $group->first()?->trainer;
            $tTotal = (int) $group->sum(fn (MemberAddon $ma): int => (int) ($ma->sessions_total ?? 0));
            $tUsed = (int) $group->sum('sessions_used');
            $trainers[] = [
                'name' => $trainer?->name ?? __('addons.fields.no_trainer'),
                'count' => $group->count(),
                'revenue' => round(((int) $group->sum('total_halalas')) / 100, 2),
                'used' => $tUsed,
                'total' => $tTotal,
                'pct' => $tTotal > 0 ? round(($tUsed / $tTotal) * 100, 1) : 0.0,
            ];
        }
        usort($trainers, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        $recentUsages = $usages->take(10)->map(static fn (MemberAddonUsage $u): array => [
            'member' => (string) ($u->member?->getTranslation('name', app()->getLocale()) ?? '—'),
            'addon' => (string) ($u->memberAddon?->addon?->getTranslation('name', app()->getLocale()) ?? '—'),
            'quantity' => $u->quantity,
            'reversed' => $u->isReversed(),
            'performer' => $u->performer?->name ?? '—',
            'date' => $u->used_at?->format('Y-m-d H:i') ?? '—',
        ])->all();

        return [
            'kpis' => [
                'revenue' => round($totalRevenueHalalas / 100, 2),
                'assigned' => $addons->count(),
                'active_total' => $allActiveCount,
                'deducted_qty' => $deductedQty,
                'reversed_qty' => $reversedQty,
                'utilization_pct' => $totalSessions > 0 ? round(($usedSessions / $totalSessions) * 100, 1) : 0.0,
            ],
            'categories' => $categories,
            'trainers' => $trainers,
            'recent_usages' => $recentUsages,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttendanceReport(CarbonImmutable $start, CarbonImmutable $end, ?int $branchId): array
    {
        $checkIns = $this->scopeBranch(
            CheckIn::query()->whereBetween('checked_in_at', [$start, $end]),
            $branchId,
        )->get();

        $total = $checkIns->count();
        $allowed = $checkIns->where('status', CheckInStatus::Allowed)->count();
        $warning = $checkIns->where('status', CheckInStatus::Warning)->count();
        $denied = $checkIns->where('status', CheckInStatus::Denied)->count();
        $overrides = $checkIns->whereNotNull('overridden_by')->count();
        $avgDuration = (int) round((float) ($checkIns->whereNotNull('duration_minutes')->avg('duration_minutes') ?? 0));
        $approvalRate = $total > 0 ? round((($allowed + $warning) / $total) * 100, 1) : 100.0;

        // 24-hour distribution
        $hourCounts = array_fill(0, 24, 0);
        foreach ($checkIns as $ci) {
            if ($ci->checked_in_at !== null) {
                $hourCounts[(int) $ci->checked_in_at->format('G')]++;
            }
        }
        $maxHour = max(1, max($hourCounts));
        $peakHour = array_search(max($hourCounts), $hourCounts, true);
        $hourly = [];
        for ($h = 0; $h < 24; $h++) {
            $hourly[] = [
                'label' => sprintf('%02d:00', $h),
                'count' => $hourCounts[$h],
                'pct' => $hourCounts[$h] > 0 ? max(6.0, round(($hourCounts[$h] / $maxHour) * 100, 1)) : 3.0,
                'is_peak' => $hourCounts[$h] > 0 && $h === $peakHour,
            ];
        }

        // Denial reasons breakdown
        $denials = [];
        foreach ($checkIns->where('status', CheckInStatus::Denied)->groupBy(fn (CheckIn $c): string => $c->denial_reason?->value ?? 'unknown') as $key => $group) {
            $enum = DenialReason::tryFrom((string) $key);
            $denials[] = [
                'label' => $enum?->getLabel() ?? (string) $key,
                'count' => $group->count(),
                'pct' => $denied > 0 ? round(($group->count() / $denied) * 100, 1) : 0.0,
            ];
        }
        usort($denials, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $occBranchId = (int) ($branchId ?? Branch::query()->where('is_active', true)->value('id') ?? 1);
        $occupancy = $this->occupancyService->snapshot($occBranchId);

        return [
            'kpis' => [
                'total' => $total,
                'allowed' => $allowed + $warning,
                'denied' => $denied,
                'overrides' => $overrides,
                'avg_duration' => $avgDuration,
                'approval_rate' => $approvalRate,
                'peak_hour' => sprintf('%02d:00', (int) $peakHour),
                'occupancy_pct' => $occupancy['percent'],
            ],
            'hourly' => $hourly,
            'denials' => $denials,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCrmReport(CarbonImmutable $start, CarbonImmutable $end, ?int $branchId): array
    {
        $leads = $this->scopeBranch(
            Lead::query()->with(['stage', 'source', 'owner'])->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->get();

        $totalLeads = $leads->count();
        $wonLeads = $leads->filter(fn (Lead $l): bool => $l->stage?->type === StageType::Won)->count();
        $lostLeads = $leads->filter(fn (Lead $l): bool => $l->stage?->type === StageType::Lost)->count();
        $openLeads = max(0, $totalLeads - $wonLeads - $lostLeads);
        $conversionPct = $totalLeads > 0 ? round(($wonLeads / $totalLeads) * 100, 1) : 0.0;
        $pipelineValue = round(((int) $leads->sum('expected_value_halalas')) / 100, 2);

        $approvedOffersHalalas = (int) $this->scopeBranch(
            Offer::query()->whereIn('status', [OfferStatus::Approved, OfferStatus::Sent, OfferStatus::Accepted])->whereBetween('created_at', [$start, $end]),
            $branchId,
        )->sum('total_halalas');

        // Funnel by stages
        $stages = PipelineStage::query()->orderBy('sort_order')->get();
        $funnel = [];
        $maxStageCount = max(1, $totalLeads);
        foreach ($stages as $stage) {
            $group = $leads->where('stage_id', $stage->id);
            if ($group->isEmpty()) {
                continue;
            }
            $funnel[] = [
                'label' => (string) $stage->getTranslation('name', app()->getLocale()),
                'count' => $group->count(),
                'value' => round(((int) $group->sum('expected_value_halalas')) / 100, 2),
                'pct' => round(($group->count() / $maxStageCount) * 100, 1),
                'color' => $stage->color ?: ($stage->type === StageType::Won ? '#22C55E' : ($stage->type === StageType::Lost ? '#E01B1B' : '#00A6E0')),
            ];
        }

        // Sources breakdown
        $sources = [];
        foreach ($leads->groupBy('source_id') as $group) {
            $source = $group->first()?->source;
            $won = $group->filter(fn (Lead $l): bool => $l->stage?->type === StageType::Won)->count();
            $sources[] = [
                'label' => $source ? (string) $source->getTranslation('name', app()->getLocale()) : '—',
                'count' => $group->count(),
                'won' => $won,
                'pct' => $group->count() > 0 ? round(($won / $group->count()) * 100, 1) : 0.0,
            ];
        }
        usort($sources, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        // Temperature donut
        $hot = $leads->where('temperature', LeadTemperature::Hot)->count();
        $warm = $leads->where('temperature', LeadTemperature::Warm)->count();
        $cold = $leads->where('temperature', LeadTemperature::Cold)->count();
        $tempSegments = [
            ['label' => LeadTemperature::Hot->getLabel(), 'count' => $hot, 'color' => '#E01B1B'],
            ['label' => LeadTemperature::Warm->getLabel(), 'count' => $warm, 'color' => '#F59E0B'],
            ['label' => LeadTemperature::Cold->getLabel(), 'count' => $cold, 'color' => '#00A6E0'],
        ];
        $circumference = 2 * M_PI * 42;
        $offset = 0.0;
        $tempDonut = [];
        foreach ($tempSegments as $seg) {
            $pct = $totalLeads > 0 ? ($seg['count'] / $totalLeads) * 100 : 0.0;
            $dash = ($pct / 100) * $circumference;
            $tempDonut[] = [
                'label' => $seg['label'],
                'count' => $seg['count'],
                'pct' => round($pct, 1),
                'color' => $seg['color'],
                'dasharray' => round($dash, 2).' '.round($circumference, 2),
                'dashoffset' => round(-$offset, 2),
            ];
            $offset += $dash;
        }

        // Owners leaderboard
        $owners = [];
        foreach ($leads->groupBy('owner_id') as $group) {
            $owner = $group->first()?->owner;
            $won = $group->filter(fn (Lead $l): bool => $l->stage?->type === StageType::Won)->count();
            $owners[] = [
                'name' => $owner?->name ?? '—',
                'total' => $group->count(),
                'won' => $won,
                'pct' => $group->count() > 0 ? round(($won / $group->count()) * 100, 1) : 0.0,
                'value' => round(((int) $group->sum('expected_value_halalas')) / 100, 2),
            ];
        }
        usort($owners, static fn (array $a, array $b): int => $b['won'] <=> $a['won']);

        return [
            'kpis' => [
                'total' => $totalLeads,
                'open' => $openLeads,
                'won' => $wonLeads,
                'lost' => $lostLeads,
                'conversion_pct' => $conversionPct,
                'pipeline_value' => $pipelineValue,
                'approved_offers_value' => round($approvedOffersHalalas / 100, 2),
            ],
            'funnel' => $funnel,
            'sources' => $sources,
            'temperature_donut' => $tempDonut,
            'owners' => $owners,
        ];
    }

    private function scopeBranch(Builder $query, ?int $branchId): Builder
    {
        return $branchId !== null ? $query->where('branch_id', $branchId) : $query;
    }

    private function deltaPct(int $current, int $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * @param  list<float>  $values
     */
    private function sparkPath(array $values): string
    {
        $count = count($values);
        if ($count === 0) {
            return 'M 0 28 L 120 28';
        }
        if ($count === 1) {
            return 'M 0 18 L 120 18';
        }

        $max = max(1.0, max($values));
        $min = min($values);
        $span = max(1.0, $max - $min);
        $points = [];
        for ($i = 0; $i < $count; $i++) {
            $x = round(($i / ($count - 1)) * 120, 1);
            $y = round(28 - ((($values[$i] - $min) / $span) * 22), 1);
            $points[] = ($i === 0 ? 'M ' : 'L ').$x.' '.$y;
        }

        return implode(' ', $points);
    }
}
