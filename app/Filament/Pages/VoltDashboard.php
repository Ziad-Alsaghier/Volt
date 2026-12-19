<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\DashboardAnalyticsService;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class VoltDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected string $view = 'filament.pages.volt-dashboard';

    public string $period = 'month';

    public string $branchId = '';

    public function getHeading(): string
    {
        return '';
    }

    public function setPeriod(string $period): void
    {
        if (in_array($period, ['today', '7d', '30d', 'month', 'year'], true)) {
            $this->period = $period;
        }
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('dashboard.view') || $user->roles()->exists());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $canViewAllBranches = $user !== null && ($user->canViewAllBranches() || $user->can('dashboard.view_all_branches'));
        $effectiveBranchId = $this->branchId !== '' ? (int) $this->branchId : null;

        // Non-executive staff stay scoped to their assigned branch (fail-closed if branchless)
        if ($user !== null && ! $canViewAllBranches) {
            $effectiveBranchId = $user->branch_id !== null ? (int) $user->branch_id : -1;
        }

        $data = app(DashboardAnalyticsService::class)->build($this->period, $effectiveBranchId);
        $data['canViewFinancials'] = $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('dashboard.view_financials'));
        $data['canSelectAllBranches'] = $canViewAllBranches;

        return $data;
    }
}
