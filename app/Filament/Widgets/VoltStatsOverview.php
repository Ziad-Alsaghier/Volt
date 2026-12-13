<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\FreezeStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\Freeze;
use App\Models\Member;
use App\Models\Payment;
use App\Services\OccupancyService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VoltStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $branchId = (int) (auth()->user()?->branch_id ?? Branch::query()->value('id') ?? 1);
        $occupancy = app(OccupancyService::class)->snapshot($branchId);

        $activeMembers = Member::query()->where('status', MemberStatus::Active)->count();
        $expiringMembers = Member::query()->where('status', MemberStatus::ExpiringSoon)->count();
        $frozenCount = Freeze::query()->where('status', FreezeStatus::Active)->count();
        $monthlyRevenueHalalas = (int) Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount_halalas');

        return [
            Stat::make(__('dashboard.stats.currently_inside'), "{$occupancy['current']} / {$occupancy['capacity']}")
                ->description("{$occupancy['percent']}% ".__('dashboard.stats.capacity_load'))
                ->color('info')
                ->icon('heroicon-o-bolt'),
            Stat::make(__('dashboard.stats.active_members'), number_format($activeMembers))
                ->description("{$expiringMembers} ".__('dashboard.stats.expiring_soon'))
                ->color('success')
                ->icon('heroicon-o-users'),
            Stat::make(__('dashboard.stats.frozen_members'), number_format($frozenCount))
                ->description(__('dashboard.stats.ice_freeze_active'))
                ->color('info')
                ->icon('heroicon-o-sparkles'),
            Stat::make(
                __('dashboard.stats.revenue_mtd'),
                number_format($monthlyRevenueHalalas / 100, 2).' '.config('volt.currency_symbol', 'ر.س'),
            )
                ->description(__('dashboard.stats.sar_vat_included'))
                ->color('primary')
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
