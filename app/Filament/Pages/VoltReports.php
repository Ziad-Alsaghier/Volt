<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Branch;
use App\Services\ReportsAnalyticsService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * @property-read bool $canSelectAllBranches
 * @property-read bool $canExport
 * @property-read list<string> $allowedTabs
 */
class VoltReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.volt-reports';

    /** @var list<string> */
    private const ALL_TABS = ['finance', 'members', 'addons', 'attendance', 'crm'];

    public string $activeTab = 'finance';

    public string $preset = 'month';

    public string $startDate = '';

    public string $endDate = '';

    public ?int $branchId = null;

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

    public function getHeading(): string
    {
        return '';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return false;
        }

        if ($user->isOwnerOrSuperAdmin() || $user->can('reports.view')) {
            return true;
        }

        foreach (self::ALL_TABS as $tab) {
            if ($user->can("reports.{$tab}")) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public function getAllowedTabsProperty(): array
    {
        $user = auth()->user();
        if ($user === null) {
            return [];
        }

        if ($user->isOwnerOrSuperAdmin()) {
            return self::ALL_TABS;
        }

        $allowed = [];
        foreach (self::ALL_TABS as $tab) {
            if ($user->can("reports.{$tab}")) {
                $allowed[] = $tab;
            }
        }

        // Backwards compatibility if user only has generic reports.view without specific tab keys
        if ($allowed === [] && $user->can('reports.view')) {
            return self::ALL_TABS;
        }

        return $allowed;
    }

    public function getCanExportProperty(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('reports.export'));
    }

    public function getCanPrintProperty(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('reports.print'));
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $user = auth()->user();
        if ($user !== null && ! $this->canSelectAllBranches) {
            $this->branchId = $user->branch_id !== null ? (int) $user->branch_id : -1;
        }

        $allowedTabs = $this->allowedTabs;
        if ($allowedTabs !== [] && ! in_array($this->activeTab, $allowedTabs, true)) {
            $this->activeTab = $allowedTabs[0];
        }

        $this->applyPreset('month');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, $this->allowedTabs, true)) {
            $this->activeTab = $tab;
        }
    }

    public function applyPreset(string $preset): void
    {
        $today = CarbonImmutable::today();
        [$start, $end] = match ($preset) {
            'today' => [$today, $today],
            '7d' => [$today->subDays(6), $today],
            '30d' => [$today->subDays(29), $today],
            'year' => [$today->startOfYear(), $today],
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };

        $this->preset = in_array($preset, ['today', '7d', '30d', 'month', 'year'], true) ? $preset : 'month';
        $this->startDate = $start->toDateString();
        $this->endDate = $end->toDateString();
    }

    public function updatedStartDate(): void
    {
        $this->preset = 'custom';
    }

    public function updatedEndDate(): void
    {
        $this->preset = 'custom';
    }

    public function updatedBranchId(): void
    {
        $this->branchId = $this->resolveScopedBranchId();
    }

    /** @return Collection<int, Branch> */
    public function getBranchesProperty(): Collection
    {
        $user = auth()->user();
        if ($user !== null && ! $this->canSelectAllBranches) {
            return Branch::query()->whereKey($user->branch_id ?? -1)->get();
        }

        return Branch::query()->where('is_active', true)->orderBy('id')->get();
    }

    public function getCanSelectAllBranchesProperty(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->canViewAllBranches() || $user->can('reports.view_all_branches'));
    }

    /** @return array<string, mixed> */
    public function getReportDataProperty(): array
    {
        if (! in_array($this->activeTab, $this->allowedTabs, true)) {
            return [];
        }

        return app(ReportsAnalyticsService::class)->build(
            tab: $this->activeTab,
            startDate: $this->startDate ?: now()->startOfMonth()->toDateString(),
            endDate: $this->endDate ?: now()->endOfMonth()->toDateString(),
            branchId: $this->resolveScopedBranchId(),
        );
    }

    public function exportCsv(ReportsAnalyticsService $service): StreamedResponse
    {
        abort_unless(static::canAccess() && $this->canExport && in_array($this->activeTab, $this->allowedTabs, true), 403);

        $dataset = $service->exportDataset(
            tab: $this->activeTab,
            startDate: $this->startDate ?: now()->startOfMonth()->toDateString(),
            endDate: $this->endDate ?: now()->endOfMonth()->toDateString(),
            branchId: $this->resolveScopedBranchId(),
        );

        $filename = sprintf('volt-report-%s-%s.csv', $this->activeTab, now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($dataset): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Arabic display in Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map([$this, 'csvSafe'], $dataset['headers']));
            foreach ($dataset['rows'] as $row) {
                fputcsv($out, array_map([$this, 'csvSafe'], $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function resolveScopedBranchId(): ?int
    {
        $user = auth()->user();
        if ($user !== null && ! $this->canSelectAllBranches) {
            return $user->branch_id !== null ? (int) $user->branch_id : -1;
        }

        return $this->branchId !== null && $this->branchId > 0 ? $this->branchId : null;
    }

    /**
     * Neutralize spreadsheet formula injection (=, +, -, @, tab, CR).
     */
    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
