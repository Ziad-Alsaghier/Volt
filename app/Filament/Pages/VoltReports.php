<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\CheckInStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentStatus;
use App\Models\CheckIn;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Payment;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class VoltReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.volt-reports';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('modules.reports.title');
    }

    public function getTitle(): string
    {
        return __('modules.reports.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager', 'Accountant']) || $user->can('reports.view'));
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetricsProperty(): array
    {
        $revenueHalalas = (int) Payment::query()->where('status', PaymentStatus::Paid)->sum('amount_halalas');
        $expensesHalalas = (int) Expense::query()->sum('amount_halalas');

        return [
            'revenue_sar' => number_format($revenueHalalas / 100, 2),
            'expenses_sar' => number_format($expensesHalalas / 100, 2),
            'net_sar' => number_format(($revenueHalalas - $expensesHalalas) / 100, 2),
            'active_members' => Member::query()->where('status', MemberStatus::Active)->count(),
            'frozen_members' => Member::query()->where('status', MemberStatus::Frozen)->count(),
            'expired_members' => Member::query()->where('status', MemberStatus::Expired)->count(),
            'total_checkins' => CheckIn::query()->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])->count(),
            'denied_checkins' => CheckIn::query()->where('status', CheckInStatus::Denied)->count(),
        ];
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        $metrics = $this->metrics;

        return response()->streamDownload(function () use ($metrics): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Metric', 'Value']);
            foreach ($metrics as $key => $value) {
                fputcsv($out, [$key, (string) $value]);
            }
            fclose($out);
        }, 'volt-gym-report-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
