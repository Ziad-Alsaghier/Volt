<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\FreezeStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Freeze;
use App\Models\MemberAddon;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VoltHealthCheckCommand extends Command
{
    protected $signature = 'volt:health-check';

    protected $description = 'Verify database, queues, required tables, and data integrity invariants for VOLT GYM.';

    public function handle(): int
    {
        $checks = [];
        $failed = false;

        // 1. Database connectivity
        try {
            DB::connection()->getPdo();
            $checks[] = ['Database Connection', 'OK', 'Connected'];
        } catch (\Throwable $e) {
            $checks[] = ['Database Connection', 'FAIL', $e->getMessage()];
            $this->table(['Check', 'Status', 'Details'], $checks);

            return self::FAILURE;
        }

        // 2. Critical tables existence
        $requiredTables = [
            'users', 'members', 'subscriptions', 'payments', 'invoices',
            'freezes', 'guest_invitations', 'check_ins', 'addons',
            'member_addons', 'member_addon_usages', 'member_notes',
            'leads', 'pipelines', 'offers', 'jobs', 'failed_jobs',
            'notifications', 'audit_logs',
        ];
        $missing = array_values(array_filter($requiredTables, static fn (string $t): bool => ! Schema::hasTable($t)));
        if ($missing === []) {
            $checks[] = ['Required Tables', 'OK', count($requiredTables).' present'];
        } else {
            $failed = true;
            $checks[] = ['Required Tables', 'FAIL', 'Missing: '.implode(', ', $missing)];
        }

        // 3. Queue after_commit configuration
        $defaultQueue = (string) config('queue.default');
        $afterCommit = (bool) config("queue.connections.{$defaultQueue}.after_commit", false);
        if ($defaultQueue === 'sync' || $afterCommit) {
            $checks[] = ['Queue after_commit', 'OK', "driver={$defaultQueue}, after_commit=".($afterCommit ? 'true' : 'false')];
        } else {
            $failed = true;
            $checks[] = ['Queue after_commit', 'FAIL', "driver={$defaultQueue} has after_commit=false"];
        }

        // 4. Failed jobs count
        $failedJobs = (int) DB::table('failed_jobs')->count();
        $checks[] = ['Failed Jobs', $failedJobs === 0 ? 'OK' : 'WARN', (string) $failedJobs];

        // 5. Subscription invariants
        $invalidSubSessions = Subscription::query()
            ->whereNotNull('sessions_total')
            ->whereColumn('sessions_used', '>', 'sessions_total')
            ->count();
        $invalidSubBalances = Subscription::query()
            ->whereColumn('balance_halalas', '>', 'total_halalas')
            ->count();

        if ($invalidSubSessions === 0 && $invalidSubBalances === 0) {
            $checks[] = ['Subscription Invariants', 'OK', '0 anomalies'];
        } else {
            $failed = true;
            $checks[] = ['Subscription Invariants', 'FAIL', "overused={$invalidSubSessions}, bad_balance={$invalidSubBalances}"];
        }

        // 6. Member Add-on invariants
        $invalidAddonSessions = MemberAddon::query()
            ->whereNotNull('sessions_total')
            ->whereColumn('sessions_used', '>', 'sessions_total')
            ->count();
        $invalidAddonBalances = MemberAddon::query()
            ->whereColumn('balance_halalas', '>', 'total_halalas')
            ->count();

        if ($invalidAddonSessions === 0 && $invalidAddonBalances === 0) {
            $checks[] = ['Member Add-on Invariants', 'OK', '0 anomalies'];
        } else {
            $failed = true;
            $checks[] = ['Member Add-on Invariants', 'FAIL', "overused={$invalidAddonSessions}, bad_balance={$invalidAddonBalances}"];
        }

        // 7. Orphaned active freezes on cancelled/expired subscriptions
        $orphanedFreezes = Freeze::query()
            ->where('status', FreezeStatus::Active)
            ->whereHas('subscription', fn ($q) => $q->whereIn('status', [
                SubscriptionStatus::Cancelled->value,
                SubscriptionStatus::Expired->value,
            ]))
            ->count();

        if ($orphanedFreezes === 0) {
            $checks[] = ['Freeze Consistency', 'OK', '0 orphaned active freezes'];
        } else {
            $failed = true;
            $checks[] = ['Freeze Consistency', 'FAIL', "{$orphanedFreezes} active freeze(s) on cancelled/expired sub"];
        }

        $this->table(['Check', 'Status', 'Details'], $checks);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
