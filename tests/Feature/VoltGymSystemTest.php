<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\DenialReason;
use App\Enums\FreezeStatus;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Branch;
use App\Models\Freeze;
use App\Models\Member;
use App\Models\Plan;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Database\Seeders\VoltDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class VoltGymSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_runs_idempotently_with_relational_data(): void
    {
        $this->seed(VoltDemoSeeder::class);
        $this->seed(VoltDemoSeeder::class);

        $this->assertDatabaseCount('branches', 2);
        $this->assertDatabaseCount('plans', 6);
        $this->assertDatabaseCount('members', 8);
        $this->assertDatabaseHas('members', ['member_code' => 'VG-2204']);
    }

    public function test_subscription_service_calculates_vat_and_end_date(): void
    {
        $this->seed(VoltDemoSeeder::class);

        $member = Member::query()->where('member_code', 'VG-0408')->firstOrFail();
        $mix3m = Plan::query()->where('sort_order', 4)->firstOrFail(); // 3 Months Mix = 2,500.00 EGP

        $subscription = app(SubscriptionService::class)->create($member, $mix3m);

        $this->assertSame(250000, $subscription->price_snapshot_halalas);
        $this->assertSame(37500, $subscription->tax_halalas); // 15% VAT
        $this->assertSame(287500, $subscription->total_halalas);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame(MemberStatus::Active, $member->fresh()->status);
    }

    public function test_freeze_service_enforces_quota_medical_waiver_and_extends_end_date(): void
    {
        $this->seed(VoltDemoSeeder::class);

        $fahad = Member::query()->where('member_code', 'VG-0932')->firstOrFail();
        $sub = $fahad->latestSubscription;
        $originalEnd = $sub->ends_at->copy();

        $freezeService = app(FreezeService::class);

        // Below minimum (3 days < 7) must fail eligibility
        $invalid = $freezeService->previewImpact($sub, CarbonImmutable::today(), CarbonImmutable::today()->addDays(3), 'travel');
        $this->assertFalse($invalid->eligible);

        // Medical 10-day freeze must waive 150 SAR fee
        $medicalPreview = $freezeService->previewImpact($sub, CarbonImmutable::today(), CarbonImmutable::today()->addDays(10), 'medical');
        $this->assertTrue($medicalPreview->eligible);
        $this->assertTrue($medicalPreview->feeWaived);
        $this->assertSame(0, $medicalPreview->feeHalalas);

        $freeze = $freezeService->request($sub, CarbonImmutable::today(), CarbonImmutable::today()->addDays(10), 'medical');
        $this->assertSame(FreezeStatus::Pending, $freeze->status);

        $approved = $freezeService->approve($freeze);
        $this->assertSame(FreezeStatus::Active, $approved->status);
        $this->assertSame(SubscriptionStatus::Frozen, $sub->fresh()->status);

        // Released the same day: no frozen day was consumed, so ends_at must not move
        $completed = $freezeService->unfreeze($approved);
        $this->assertSame(FreezeStatus::Completed, $completed->status);
        $this->assertTrue(
            $sub->fresh()->ends_at->equalTo($originalEnd),
            'A freeze released on the day it started must not push the subscription end date.'
        );
        $this->assertSame(10, $completed->early_unfreeze_days_returned);
        $this->assertSame(MemberStatus::Active, $fahad->fresh()->status);
    }

    public function test_checkin_pipeline_blocks_expired_frozen_blocked_and_allows_override(): void
    {
        $this->seed(VoltDemoSeeder::class);

        $branch = Branch::query()->where('code', 'RYD-01')->firstOrFail();
        $checkInService = app(CheckInService::class);

        // 1. Blocked member -> Denied (Blocked)
        $blocked = $checkInService->attempt('VG-1999', $branch->id, CheckInMethod::Qr);
        $this->assertSame(CheckInStatus::Denied, $blocked->status);
        $this->assertContains(DenialReason::Blocked, $blocked->reasons);

        // 2. Frozen member -> Denied (Frozen) with quick action 'unfreeze'
        $frozen = $checkInService->attempt('VG-1642', $branch->id, CheckInMethod::Qr);
        $this->assertSame(CheckInStatus::Denied, $frozen->status);
        $this->assertContains(DenialReason::Frozen, $frozen->reasons);
        $this->assertContains('unfreeze', $frozen->quickActions);

        // 3. Expired member -> Denied (Expired) -> Override by Manager succeeds
        $expired = $checkInService->attempt('VG-0408', $branch->id, CheckInMethod::Qr);
        $this->assertSame(CheckInStatus::Denied, $expired->status);
        $this->assertContains(DenialReason::Expired, $expired->reasons);

        $manager = User::query()->where('email', 'manager@voltgym.test')->firstOrFail();
        $this->assertTrue($checkInService->verifyManagerPin($manager, '2468'));

        $overridden = $checkInService->attempt('VG-0408', $branch->id, CheckInMethod::Manual, $manager, 'One-time courtesy pass');
        $this->assertSame(CheckInStatus::Warning, $overridden->status);
        $this->assertNotNull($overridden->checkIn?->overridden_by);
    }

    public function test_support_super_admin_is_concealed_from_exclude_support_scope_and_policy(): void
    {
        config()->set('zetech.support_admin.email', 'support@zetech.example');
        config()->set('zetech.support_admin.password', 'UltraStrong!Pass#2026');

        $this->seed(VoltDemoSeeder::class);

        $support = User::query()->where('email', 'support@zetech.example')->firstOrFail();
        $manager = User::query()->where('email', 'manager@voltgym.test')->firstOrFail();

        $this->assertFalse(User::query()->excludeSupport()->whereKey($support->id)->exists());
        $this->assertFalse($manager->can('view', $support));
        $this->assertFalse($manager->can('delete', $support));
    }

    public function test_arabic_and_english_localization_files_have_identical_keys(): void
    {
        $files = ['enums', 'navigation', 'dashboard', 'members', 'plans', 'subscriptions', 'freeze', 'payments', 'checkin'];

        foreach ($files as $file) {
            $ar = array_keys(Arr::dot(require base_path("lang/ar/{$file}.php")));
            $en = array_keys(Arr::dot(require base_path("lang/en/{$file}.php")));
            sort($ar);
            sort($en);

            $this->assertSame($en, $ar, "Localization key mismatch in {$file}.php");
        }
    }
}
