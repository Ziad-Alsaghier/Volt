<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CheckInStatus;
use App\Models\CheckIn;
use App\Services\CheckInService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class VoltAutoCheckOutCommand extends Command
{
    protected $signature = 'volt:auto-checkout
        {--dry-run : Preview stale check-ins without closing them}
        {--branch= : Limit auto check-out to a specific branch ID}
        {--hours= : Override configured auto check-out hours}';

    protected $description = 'Automatically check out stale open check-in sessions past the configured hour threshold.';

    public function handle(CheckInService $checkInService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $branchOption = $this->option('branch');
        $branchId = filled($branchOption) ? (int) $branchOption : null;
        $hours = filled($this->option('hours'))
            ? max(1, (int) $this->option('hours'))
            : (int) config('volt-checkin.auto_checkout_hours', 3);

        $foundCount = 0;
        $errorsCount = 0;

        CheckIn::query()
            ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
            ->whereNull('checked_out_at')
            ->where('checked_in_at', '<=', now()->subHours($hours))
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->chunkById(100, function ($checkIns) use ($dryRun, $checkInService, &$foundCount, &$errorsCount): void {
                foreach ($checkIns as $checkIn) {
                    $foundCount++;
                    if ($dryRun) {
                        continue;
                    }

                    try {
                        $checkInService->checkOut($checkIn);
                    } catch (Throwable $e) {
                        $errorsCount++;
                        Log::error('volt:auto-checkout failed', ['check_in_id' => $checkIn->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        $this->table(
            ['Metric', 'Value'],
            [
                ['Threshold (hours)', $hours],
                ['Stale Check-ins Found', $foundCount],
                ['Errors', $errorsCount],
                ['Mode', $dryRun ? 'dry-run' : 'live'],
            ],
        );

        return $errorsCount === 0 ? self::SUCCESS : self::FAILURE;
    }
}
