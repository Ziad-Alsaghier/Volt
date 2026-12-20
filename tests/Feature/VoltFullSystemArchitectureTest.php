<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CheckInStatus;
use App\Enums\FreezeStatus;
use App\Enums\MemberAddonStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Events\CashRegisterClosed;
use App\Events\InvoicePaid;
use App\Events\SubscriptionExpiringSoon;
use App\Events\SubscriptionExtended;
use App\Events\SubscriptionStatusChanged;
use App\Jobs\ProcessDomainAlertJob;
use App\Jobs\SendExpiryWarningJob;
use App\Jobs\SyncSubscriptionStatusJob;
use App\Jobs\WarmDashboardCacheJob;
use App\Models\Addon;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Freeze;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MemberAddonService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Services\VoltNotifier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class VoltFullSystemArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_subscriptions_command_queues_on_proper_queues_and_respects_dry_run(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);

        $branch = Branch::query()->where('code', 'RYD-01')->firstOrFail();
        $plan = Plan::query()->where('is_active', true)->firstOrFail();
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();

        $expiringSub = app(SubscriptionService::class)->create($member, $plan);
        $expiringSub->update(['ends_at' => now()->addDays(2), 'status' => SubscriptionStatus::ExpiringSoon]);

        // Dry run must NOT dispatch any jobs
        $this->artisan('volt:check-subscriptions', [
            '--dry-run' => true,
            '--branch' => $branch->id,
            '--warning-days' => 3,
        ])->assertSuccessful();

        Queue::assertNotPushed(SyncSubscriptionStatusJob::class);
        Queue::assertNotPushed(SendExpiryWarningJob::class);
        Queue::assertNotPushed(WarmDashboardCacheJob::class);

        // Live run dispatches onto exact dedicated queues
        $this->artisan('volt:check-subscriptions', [
            '--branch' => $branch->id,
            '--warning-days' => 3,
        ])->assertSuccessful();

        Queue::assertPushedOn('critical', SyncSubscriptionStatusJob::class);
        Queue::assertPushedOn('notifications', SendExpiryWarningJob::class);
        Queue::assertPushedOn('default', WarmDashboardCacheJob::class);
    }

    public function test_expiry_warning_job_is_idempotent_and_sends_only_in_app_notifications(): void
    {
        Http::fake();
        Event::fake([SubscriptionExpiringSoon::class]);
        Cache::flush();

        $this->seed(DatabaseSeeder::class);

        $plan = Plan::query()->where('is_active', true)->firstOrFail();
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $sub = app(SubscriptionService::class)->create($member, $plan);
        $sub->update(['ends_at' => now()->addDays(2)]);

        $notifier = app(VoltNotifier::class);
        $job = new SendExpiryWarningJob($sub->id, 2);

        $beforeCount = $owner->notifications()->count();
        $job->handle($notifier);
        $job->handle($notifier); // second run on same day must be ignored!

        $afterCount = $owner->notifications()->count();
        $this->assertSame($beforeCount + 1, $afterCount);
        Event::assertDispatchedTimes(SubscriptionExpiringSoon::class, 1);
        Http::assertNothingSent();
    }

    public function test_sync_freezes_and_auto_checkout_commands_execute_atomically(): void
    {
        $this->seed(DatabaseSeeder::class);

        $branch = Branch::query()->where('code', 'RYD-01')->firstOrFail();
        $plan = Plan::query()->where('is_active', true)->firstOrFail();
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $sub = app(SubscriptionService::class)->create($member, $plan);

        // Create due scheduled freeze
        $scheduled = Freeze::query()->create([
            'subscription_id' => $sub->id,
            'member_id' => $member->id,
            'branch_id' => $branch->id,
            'starts_at' => today(),
            'ends_at' => today()->addDays(5),
            'days' => 5,
            'reason' => 'travel',
            'status' => FreezeStatus::Scheduled,
        ]);

        // Create stale open check-in
        $staleCheckIn = CheckIn::query()->create([
            'member_id' => $member->id,
            'subscription_id' => $sub->id,
            'branch_id' => $branch->id,
            'checked_in_at' => now()->subHours(6),
            'method' => 'qr',
            'status' => CheckInStatus::Allowed,
        ]);

        // Dry run keeps records unchanged
        $this->artisan('volt:sync-freezes', ['--dry-run' => true])->assertSuccessful();
        $this->artisan('volt:auto-checkout', ['--dry-run' => true, '--hours' => 3])->assertSuccessful();
        $this->assertSame(FreezeStatus::Scheduled, $scheduled->fresh()->status);
        $this->assertNull($staleCheckIn->fresh()->checked_out_at);

        // Live runs process both atomically
        $this->artisan('volt:sync-freezes', ['--branch' => $branch->id])->assertSuccessful();
        $this->artisan('volt:auto-checkout', ['--branch' => $branch->id, '--hours' => 3])->assertSuccessful();

        $this->assertSame(FreezeStatus::Active, $scheduled->fresh()->status);
        $this->assertSame(SubscriptionStatus::Frozen, $sub->fresh()->status);
        $this->assertNotNull($staleCheckIn->fresh()->checked_out_at);
    }

    public function test_check_subscriptions_sync_mode_expires_overdue_addons(): void
    {
        $this->seed(DatabaseSeeder::class);

        $addon = MemberAddon::query()->where('code', 'ADD-DEMO-PT01')->firstOrFail();
        $addon->update(['ends_at' => now()->subDays(2), 'status' => MemberAddonStatus::Active]);

        $this->artisan('volt:check-subscriptions', ['--sync' => true])->assertSuccessful();

        $this->assertSame(MemberAddonStatus::Expired, $addon->fresh()->status);
    }

    public function test_subscription_lifecycle_events_fire_correctly(): void
    {
        Event::fake([SubscriptionStatusChanged::class, SubscriptionExtended::class]);

        $this->seed(DatabaseSeeder::class);
        $plan = Plan::query()->where('is_active', true)->firstOrFail();
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $subService = app(SubscriptionService::class);

        $sub = $subService->create($member, $plan);
        $subService->extend($sub, 15);
        Event::assertDispatched(SubscriptionExtended::class, fn (SubscriptionExtended $e) => $e->daysAdded === 15);

        $sub->update(['ends_at' => now()->subDays(30)]);
        $subService->syncStatus($sub->fresh('plan'));
        Event::assertDispatched(SubscriptionStatusChanged::class, fn (SubscriptionStatusChanged $e) => $e->toStatus === SubscriptionStatus::Expired);
    }

    public function test_health_check_passes_on_clean_system_and_flags_anomalies(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->artisan('volt:health-check')->assertSuccessful();

        // Inject anomaly (overused sessions) -> health-check MUST fail
        $sub = Subscription::query()->firstOrFail();
        $sub->update(['sessions_total' => 5, 'sessions_used' => 9]);

        $this->artisan('volt:health-check')->assertFailed();
    }

    public function test_all_filament_admin_pages_return_200_for_owner(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();

        $urls = [
            '/admin',
            '/admin/front-desk',
            '/admin/pipeline-board',
            '/admin/volt-settings',
            '/admin/members',
            '/admin/subscriptions',
            '/admin/freezes',
            '/admin/guest-invitations',
            '/admin/check-ins',
            '/admin/plans',
            '/admin/features',
            '/admin/addons',
            '/admin/member-addons',
            '/admin/gym-classes',
            '/admin/payments',
            '/admin/invoices',
            '/admin/expenses',
            '/admin/cash-registers',
            '/admin/leads',
            '/admin/pipelines',
            '/admin/offers',
            '/admin/branches',
            '/admin/users',
            '/admin/roles',
            '/admin/notification-templates',
            '/admin/audit-logs',
        ];

        $this->actingAs($owner);
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_rbac_blocks_unauthorized_routes_and_all_lang_files_match(): void
    {
        $this->seed(DatabaseSeeder::class);
        $reception = User::query()->where('email', 'reception@voltgym.test')->firstOrFail();

        // Receptionist must NOT access governance / settings / audit logs / roles
        $this->actingAs($reception)->get('/admin/volt-settings')->assertForbidden();
        $this->actingAs($reception)->get('/admin/roles')->assertForbidden();
        $this->actingAs($reception)->get('/admin/audit-logs')->assertForbidden();

        // Verify ALL lang/ar/*.php files have 100% key parity with lang/en/*.php
        $arFiles = array_map('basename', glob(base_path('lang/ar/*.php')) ?: []);
        $enFiles = array_map('basename', glob(base_path('lang/en/*.php')) ?: []);
        sort($arFiles);
        sort($enFiles);

        $this->assertSame($arFiles, $enFiles, 'Mismatch in translation filenames between lang/ar and lang/en');

        foreach ($arFiles as $file) {
            $arKeys = array_keys(Arr::dot(require base_path("lang/ar/{$file}")));
            $enKeys = array_keys(Arr::dot(require base_path("lang/en/{$file}")));
            sort($arKeys);
            sort($enKeys);
            $this->assertSame($arKeys, $enKeys, "Translation key mismatch in {$file}");
        }
    }

    public function test_job_queue_assignments_and_after_commit_flags(): void
    {
        $alertJob = new ProcessDomainAlertJob(1, 'Test');
        $syncJob = new SyncSubscriptionStatusJob(1);
        $warnJob = new SendExpiryWarningJob(1, 2);
        $warmJob = new WarmDashboardCacheJob(1);

        $this->assertSame('notifications', $alertJob->queue);
        $this->assertTrue((bool) $alertJob->afterCommit);

        $this->assertSame('critical', $syncJob->queue);
        $this->assertTrue((bool) $syncJob->afterCommit);

        $this->assertSame('notifications', $warnJob->queue);
        $this->assertTrue((bool) $warnJob->afterCommit);

        $this->assertSame('default', $warmJob->queue);
        $this->assertTrue((bool) $warmJob->afterCommit);

        $this->assertTrue((bool) config('queue.connections.database.after_commit'));

        // Keep Event classes referenced cleanly
        $this->assertTrue(class_exists(CashRegisterClosed::class));
        $this->assertTrue(class_exists(InvoicePaid::class));
    }

    public function test_sequential_double_deduction_beyond_quota_is_refused(): void
    {
        // The genuine race lives in VoltAddonConcurrencyTest (two processes, real row
        // locking). This keeps the sequential guard covered on every engine.
        $this->seed(DatabaseSeeder::class);
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $addon = Addon::query()->firstOrFail();
        $service = app(MemberAddonService::class);

        $ma = $service->assign($member, $addon, ['sessions_total' => 1]);
        $service->deduct($ma, 1);

        $this->expectException(\InvalidArgumentException::class);
        $service->deduct($ma->fresh(), 1);
    }

    public function test_qa_regressions_addon_payment_isolation_blocked_guard_and_audit_immutability(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $plan = Plan::query()->where('is_active', true)->firstOrFail();
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $addon = Addon::query()->firstOrFail();

        // 1. CRITICAL regression: Add-on payment linked to subscription MUST NOT inflate subscription paid_halalas
        $sub = app(SubscriptionService::class)->create($member, $plan, ['paid_halalas' => 0]);
        $ma = app(MemberAddonService::class)->assign($member, $addon, [
            'subscription_id' => $sub->id,
            'paid_halalas' => 0,
        ]);
        app(PaymentService::class)->recordForAddon($ma, $ma->balance_halalas, PaymentMethod::Cash, 'ADD-ISO-1', $owner);

        // Now record a partial payment on the subscription itself — must ONLY sum subscription payments (whereNull member_addon_id)
        app(PaymentService::class)->record($sub->fresh(), 10000, PaymentMethod::Cash, 'SUB-ISO-1', $owner);
        $this->assertSame(10000, $sub->fresh()->paid_halalas);

        // 2. HIGH regression: Paying for a Blocked member must NOT resurrect them to Active
        $member->update(['status' => MemberStatus::Blocked, 'blocked_reason' => 'Debt dispute']);
        app(PaymentService::class)->record($sub->fresh(), 10000, PaymentMethod::Cash, 'SUB-BLK-1', $owner);
        $this->assertSame(MemberStatus::Blocked, $member->fresh()->status);

        // 3. HIGH regression: AuditLog immutability blocks forceDelete/restore/deleteAny even for Owner
        $log = AuditLog::query()->first();
        if ($log !== null) {
            $this->assertFalse($owner->can('forceDelete', $log));
            $this->assertFalse($owner->can('restore', $log));
        }
        $this->assertFalse($owner->can('deleteAny', AuditLog::class));
        $this->assertFalse($owner->can('forceDeleteAny', AuditLog::class));

        // 4. HIGH regression: Gate::before does NOT bypass UserPolicy self-delete guard
        $this->assertFalse($owner->can('delete', $owner));
    }
}
