<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\MemberAddonStatus;
use App\Enums\SubscriptionStatus;
use App\Jobs\SendExpiryWarningJob;
use App\Jobs\SyncSubscriptionStatusJob;
use App\Jobs\WarmDashboardCacheJob;
use App\Models\MemberAddon;
use App\Models\Subscription;
use App\Services\MemberAddonService;
use App\Services\SubscriptionService;
use App\Services\VoltNotifier;
use Illuminate\Console\Command;

class VoltCheckSubscriptionsCommand extends Command
{
    protected $signature = 'volt:check-subscriptions
        {--dry-run : Preview actions without modifying data or dispatching jobs}
        {--branch= : Limit check to a specific branch ID}
        {--warning-days=3 : Notify staff for subscriptions expiring within N days}
        {--sync : Execute status sync and warnings inline instead of queuing jobs}';

    protected $description = 'Audit and sync member subscriptions, expiring warnings, queued activations, and member add-ons.';

    public function handle(
        SubscriptionService $subscriptionService,
        MemberAddonService $memberAddonService,
        VoltNotifier $notifier,
    ): int {
        $dryRun = (bool) $this->option('dry-run');
        $runSync = (bool) $this->option('sync');
        $warningDays = max(1, min(30, (int) $this->option('warning-days')));
        $branchOption = $this->option('branch');
        $branchId = filled($branchOption) ? (int) $branchOption : null;

        $subQuery = Subscription::query()
            ->with(['plan', 'member'])
            ->whereIn('status', [
                SubscriptionStatus::Queued,
                SubscriptionStatus::Active,
                SubscriptionStatus::ExpiringSoon,
                SubscriptionStatus::Grace,
            ])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId));

        $checkedSubs = 0;
        $statusJobsDispatched = 0;
        $warningJobsDispatched = 0;

        $subQuery->chunkById(100, function ($subs) use (
            $dryRun,
            $runSync,
            $warningDays,
            $subscriptionService,
            $notifier,
            &$checkedSubs,
            &$statusJobsDispatched,
            &$warningJobsDispatched,
        ): void {
            foreach ($subs as $sub) {
                $checkedSubs++;

                if (! $dryRun) {
                    if ($runSync) {
                        $subscriptionService->syncStatus($sub);
                    } else {
                        SyncSubscriptionStatusJob::dispatch($sub->id);
                    }
                    $statusJobsDispatched++;
                } else {
                    $statusJobsDispatched++;
                }

                // Check if within expiry warning window
                if (in_array($sub->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)
                    && $sub->ends_at !== null
                    && $sub->ends_at->between(now()->startOfDay(), now()->addDays($warningDays)->endOfDay())) {
                    $daysLeft = max(0, $sub->daysRemaining());
                    if (! $dryRun) {
                        if ($runSync) {
                            (new SendExpiryWarningJob($sub->id, $daysLeft))->handle($notifier);
                        } else {
                            SendExpiryWarningJob::dispatch($sub->id, $daysLeft);
                        }
                    }
                    $warningJobsDispatched++;
                }
            }
        });

        // Also sync Active member add-ons whose expiry has passed
        $addonQuery = MemberAddon::query()
            ->where('status', MemberAddonStatus::Active)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId));

        $checkedAddons = 0;
        $expiredAddons = 0;
        $addonQuery->chunkById(100, function ($addons) use ($dryRun, $memberAddonService, &$checkedAddons, &$expiredAddons): void {
            foreach ($addons as $addon) {
                $checkedAddons++;
                if ($addon->ends_at !== null && $addon->ends_at->isPast()) {
                    $expiredAddons++;
                    if (! $dryRun) {
                        $memberAddonService->syncStatus($addon);
                    }
                }
            }
        });

        if (! $dryRun && ! $runSync) {
            WarmDashboardCacheJob::dispatch($branchId);
        }

        $this->table(
            ['Metric', 'Count', 'Mode'],
            [
                ['Subscriptions Checked', $checkedSubs, $dryRun ? 'dry-run' : ($runSync ? 'sync' : 'queued')],
                ['Status Syncs', $statusJobsDispatched, $dryRun ? 'dry-run' : ($runSync ? 'sync' : 'queue:critical')],
                ['Expiry Warnings (≤'.$warningDays.'d)', $warningJobsDispatched, $dryRun ? 'dry-run' : ($runSync ? 'sync' : 'queue:notifications')],
                ['Active Add-ons Checked', $checkedAddons, $dryRun ? 'dry-run' : 'live'],
                ['Expired Add-ons Synced', $expiredAddons, $dryRun ? 'dry-run' : 'live'],
            ],
        );

        return self::SUCCESS;
    }
}
