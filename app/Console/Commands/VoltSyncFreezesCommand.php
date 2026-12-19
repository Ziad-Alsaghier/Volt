<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\FreezeStatus;
use App\Models\Freeze;
use App\Services\FreezeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class VoltSyncFreezesCommand extends Command
{
    protected $signature = 'volt:sync-freezes
        {--dry-run : Preview freezes to activate or unfreeze without modifying data}
        {--branch= : Limit sync to a specific branch ID}';

    protected $description = 'Activate due scheduled freezes and auto-unfreeze completed active freezes atomically.';

    public function handle(FreezeService $freezeService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $branchOption = $this->option('branch');
        $branchId = filled($branchOption) ? (int) $branchOption : null;

        $activatedCount = 0;
        $unfrozenCount = 0;
        $errorsCount = 0;

        Freeze::query()
            ->where('status', FreezeStatus::Scheduled)
            ->whereDate('starts_at', '<=', today())
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->chunkById(100, function ($freezes) use ($dryRun, $freezeService, &$activatedCount, &$errorsCount): void {
                foreach ($freezes as $freeze) {
                    if ($dryRun) {
                        $activatedCount++;

                        continue;
                    }

                    try {
                        $freezeService->activateScheduled($freeze);
                        $activatedCount++;
                    } catch (Throwable $e) {
                        $errorsCount++;
                        Log::error('volt:sync-freezes activation failed', ['freeze_id' => $freeze->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        Freeze::query()
            ->where('status', FreezeStatus::Active)
            ->whereDate('ends_at', '<=', today())
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->chunkById(100, function ($freezes) use ($dryRun, $freezeService, &$unfrozenCount, &$errorsCount): void {
                foreach ($freezes as $freeze) {
                    if ($dryRun) {
                        $unfrozenCount++;

                        continue;
                    }

                    try {
                        $freezeService->unfreeze($freeze);
                        $unfrozenCount++;
                    } catch (Throwable $e) {
                        $errorsCount++;
                        Log::error('volt:sync-freezes unfreeze failed', ['freeze_id' => $freeze->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        $this->table(
            ['Action', 'Count', 'Mode'],
            [
                ['Scheduled Freezes Activated', $activatedCount, $dryRun ? 'dry-run' : 'live'],
                ['Active Freezes Unfrozen', $unfrozenCount, $dryRun ? 'dry-run' : 'live'],
                ['Errors', $errorsCount, $dryRun ? 'dry-run' : 'logged'],
            ],
        );

        return $errorsCount === 0 ? self::SUCCESS : self::FAILURE;
    }
}
