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

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $effectiveBranchId = $this->branchId !== '' ? (int) $this->branchId : null;

        // Non-executive staff stay scoped to their assigned branch
        if ($user && ! $user->hasAnyRole(['Super Admin', 'Owner']) && $user->branch_id) {
            $effectiveBranchId = (int) $user->branch_id;
        }

        return app(DashboardAnalyticsService::class)->build($this->period, $effectiveBranchId);
    }
}
