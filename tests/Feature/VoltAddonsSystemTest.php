<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AddonCategory;
use App\Enums\FreezeStatus;
use App\Enums\MemberAddonStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\MemberAddonChanged;
use App\Filament\Pages\FrontDesk;
use App\Filament\Resources\Members\MemberResource;
use App\Jobs\ProcessDomainAlertJob;
use App\Livewire\AddonUsageHistory;
use App\Models\Addon;
use App\Models\Branch;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Services\FreezeService;
use App\Services\MemberAddonService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Services\VoltNotifier;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class VoltAddonsSystemTest extends TestCase
{
    use RefreshDatabase;

    private function seedSystem(): array
    {
        $this->seed(DatabaseSeeder::class);

        $branch = Branch::query()->where('code', 'RYD-01')->firstOrFail();
        $otherBranch = Branch::query()->where('code', 'JED-01')->firstOrFail();
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $plan = Plan::query()->where('sort_order', 4)->firstOrFail();
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $classesAddon = Addon::query()->where('category', AddonCategory::Classes)->firstOrFail();
        $coachingAddon = Addon::query()->where('category', AddonCategory::Coaching)->firstOrFail();
        $nutritionAddon = Addon::query()->where('category', AddonCategory::Nutrition)->firstOrFail();

        return [$branch, $otherBranch, $owner, $plan, $member, $classesAddon, $coachingAddon, $nutritionAddon];
    }

    public function test_seeder_populates_classes_coaching_and_nutrition_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('addons', ['category' => 'classes']);
        $this->assertDatabaseHas('addons', ['category' => 'coaching']);
        $this->assertDatabaseHas('addons', ['category' => 'nutrition']);
        $this->assertDatabaseHas('member_addons', ['code' => 'ADD-DEMO-PT01']);
        $this->assertDatabaseHas('member_addons', ['code' => 'ADD-DEMO-NUT1']);
        $this->assertDatabaseHas('member_addons', ['code' => 'ADD-DEMO-CLS1']);
    }

    public function test_assign_validates_blocked_inactive_discount_and_cross_member_subscription(): void
    {
        Event::fake([MemberAddonChanged::class]);

        [$branch, $otherBranch, $owner, $plan, $member, $classesAddon, $coachingAddon] = $this->seedSystem();
        $service = app(MemberAddonService::class);

        // Happy path standalone Coaching addon with VAT & Payment
        $assigned = $service->assign($member, $coachingAddon, [
            'discount_halalas' => 40000,
            'payment_method' => PaymentMethod::Cash,
            'details' => ['training_goal' => 'fat_loss', 'workout_plan' => 'PPL'],
        ]);
        $this->assertSame(MemberAddonStatus::Active, $assigned->status);
        $this->assertSame(200000, $assigned->price_snapshot_halalas - $assigned->discount_halalas);
        $this->assertSame(230000, $assigned->total_halalas); // +15% VAT
        $this->assertSame(230000, $assigned->paid_halalas);
        $this->assertSame(0, $assigned->balance_halalas);
        $this->assertDatabaseHas('payments', ['member_addon_id' => $assigned->id, 'status' => PaymentStatus::Paid->value]);
        Event::assertDispatched(MemberAddonChanged::class, fn (MemberAddonChanged $e) => $e->action === 'purchased');

        // Cross-member subscription injection must be blocked
        $otherMember = Member::query()->where('id', '!=', $member->id)->firstOrFail();
        $otherSub = app(SubscriptionService::class)->create($otherMember, $plan);
        try {
            $service->assign($member, $classesAddon, ['subscription_id' => $otherSub->id]);
            $this->fail('Cross-member subscription link must throw');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Excessive discount must throw
        try {
            $service->assign($member, $classesAddon, ['discount_halalas' => $classesAddon->price_halalas + 1]);
            $this->fail('Excessive discount must throw');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Inactive addon must throw
        $classesAddon->update(['is_active' => false]);
        try {
            $service->assign($member, $classesAddon);
            $this->fail('Inactive addon must throw');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Blocked member must throw
        $classesAddon->update(['is_active' => true]);
        $member->update(['status' => MemberStatus::Blocked]);
        $this->expectException(InvalidArgumentException::class);
        $service->assign($member, $classesAddon);
    }

    public function test_deduct_metrics_low_balance_completion_and_reversal(): void
    {
        Event::fake([MemberAddonChanged::class]);

        [$branch, $otherBranch, $owner, $plan, $member, $classesAddon, $coachingAddon, $nutritionAddon] = $this->seedSystem();
        $service = app(MemberAddonService::class);

        $gymClass = GymClass::query()->create([
            'branch_id' => $branch->id,
            'trainer_id' => $owner->id,
            'name' => ['ar' => 'كروس فت', 'en' => 'CrossFit'],
            'day_of_week' => 'monday',
            'starts_at' => '18:00',
            'ends_at' => '19:00',
            'capacity' => 20,
            'is_active' => true,
        ]);

        // Nutrition with 3 sessions -> test metrics persistence + low_balance + completion + reversal
        $nut = $service->assign($member, $nutritionAddon, [
            'sessions_total' => 3,
            'details' => ['current_weight_kg' => 86.0, 'target_weight_kg' => 79.0],
        ]);

        $usage1 = $service->deduct($nut, 1, [
            'notes' => 'Week 2 InBody check',
            'metrics' => ['current_weight_kg' => 84.2, 'body_fat_pct' => 18.5],
        ]);

        $nut->refresh();
        $this->assertSame(1, $nut->sessions_used);
        $this->assertSame(2, $nut->remainingSessions());
        $this->assertSame(84.2, (float) $nut->details['current_weight_kg']);
        Event::assertDispatched(MemberAddonChanged::class, fn (MemberAddonChanged $e) => $e->action === 'low_balance' && $e->remainingSessions === 2);

        // Deduct remaining 2 -> auto-marks Completed
        $service->deduct($nut, 2, ['notes' => 'Final check-in']);
        $nut->refresh();
        $this->assertSame(MemberAddonStatus::Completed, $nut->status);
        $this->assertSame(0, $nut->remainingSessions());

        // Cannot deduct from completed addon
        try {
            $service->deduct($nut, 1);
            $this->fail('Should block deducting from Completed addon');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Reverse usage1 -> restores 1 session & reactivates Completed -> Active
        $service->reverseUsage($usage1, 'Wrong member selected', $owner);
        $nut->refresh();
        $this->assertSame(MemberAddonStatus::Active, $nut->status);
        $this->assertSame(1, $nut->remainingSessions());

        // Double reversal must fail
        try {
            $service->reverseUsage($usage1, 'Duplicate reversal attempt', $owner);
            $this->fail('Double reversal must throw');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Classes deduction records gym_class_id
        $cls = $service->assign($member, $classesAddon, ['sessions_total' => 5]);
        $clsUsage = $service->deduct($cls, 1, ['gym_class_id' => $gymClass->id]);
        $this->assertSame($gymClass->id, $clsUsage->gym_class_id);
    }

    public function test_deduct_blocks_pending_frozen_expired_and_cancelled_addons(): void
    {
        [$branch, $otherBranch, $owner, $plan, $member, $classesAddon] = $this->seedSystem();
        $service = app(MemberAddonService::class);

        // Pending payment cannot deduct
        $pending = $service->assign($member, $classesAddon, ['paid_halalas' => 0]);
        $this->assertSame(MemberAddonStatus::PendingPayment, $pending->status);
        try {
            $service->deduct($pending, 1);
            $this->fail('PendingPayment addon must block deduction');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Pay via PaymentService -> auto-activates addon!
        $payment = app(PaymentService::class)->recordForAddon($pending, $pending->balance_halalas, PaymentMethod::Mada, 'ADD-PAY-1', $owner);
        $this->assertSame(MemberAddonStatus::Active, $pending->fresh()->status);

        // Refund updates balance back
        app(PaymentService::class)->refund($payment, 'Mistake');
        $this->assertSame($pending->fresh()->total_halalas, $pending->fresh()->balance_halalas);

        // Expired addon auto-transitions & blocks deduction
        $pending->update(['ends_at' => now()->subDay()]);
        try {
            $service->deduct($pending->fresh(), 1);
            $this->fail('Expired addon must block deduction');
        } catch (InvalidArgumentException) {
            $this->assertSame(MemberAddonStatus::Expired, $pending->fresh()->status);
        }

        // Cancelled addon requires reason & blocks deduction
        $toCancel = $service->assign($member, $classesAddon);
        $cancelled = $service->cancel($toCancel, 'Member relocated');
        $this->assertSame('Member relocated', $cancelled->cancelled_reason);
        $this->expectException(InvalidArgumentException::class);
        $service->deduct($cancelled, 1);
    }

    public function test_renew_preserves_details_and_queues_after_current_expiry(): void
    {
        Event::fake([MemberAddonChanged::class]);

        [$branch, $otherBranch, $owner, $plan, $member, $classesAddon, $coachingAddon] = $this->seedSystem();
        $service = app(MemberAddonService::class);

        $original = $service->assign($member, $coachingAddon, [
            'trainer_id' => $owner->id,
            'duration_days' => 30,
            'details' => ['training_goal' => 'strength', 'workout_plan' => '5x5'],
        ]);

        $renewed = $service->renew($original);
        $this->assertSame($owner->id, $renewed->trainer_id);
        $this->assertSame('strength', $renewed->details['training_goal']);
        $this->assertSame($original->ends_at->toDateString(), $renewed->starts_at->toDateString());
        Event::assertDispatched(MemberAddonChanged::class, fn (MemberAddonChanged $e) => $e->action === 'renewed');
    }

    public function test_subscription_freeze_and_unfreeze_syncs_linked_member_addons(): void
    {
        [$branch, $otherBranch, $owner, $plan, $member, $classesAddon] = $this->seedSystem();
        $sub = app(SubscriptionService::class)->create($member, $plan);
        $addon = app(MemberAddonService::class)->assign($member, $classesAddon, ['subscription_id' => $sub->id]);
        $originalEnd = $addon->ends_at->copy();

        $freezeService = app(FreezeService::class);
        $freeze = $freezeService->request($sub, CarbonImmutable::today(), CarbonImmutable::today()->addDays(10), 'medical');
        if ($freeze->status === FreezeStatus::Pending) {
            $freezeService->approve($freeze);
        }

        $this->assertSame(MemberAddonStatus::Frozen, $addon->fresh()->status);

        $freezeService->unfreeze($freeze->fresh());
        $this->assertSame(MemberAddonStatus::Active, $addon->fresh()->status);
        $this->assertTrue(
            $addon->fresh()->ends_at->equalTo($originalEnd),
            'A freeze released on the day it started must not extend the linked add-on.'
        );
    }

    public function test_events_queue_in_app_only_and_policy_enforces_rbac_and_branch(): void
    {
        Http::fake();
        Queue::fake();

        [$branch, $otherBranch, $owner, $plan, $member, $classesAddon] = $this->seedSystem();
        $ma = app(MemberAddonService::class)->assign($member, $classesAddon);

        Queue::assertPushed(ProcessDomainAlertJob::class);

        $job = new ProcessDomainAlertJob($branch->id, 'Addon Alert', 'Zero external HTTP', 'info');
        $job->handle(app(VoltNotifier::class));
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $owner->id]);
        Http::assertNothingSent();

        // RBAC & Branch Isolation
        $otherBranchUser = User::query()->create([
            'name' => 'Jeddah Reception',
            'email' => 'jedrec@voltgym.test',
            'password' => 'StrongPass@2026!',
            'branch_id' => $otherBranch->id,
            'is_active' => true,
        ]);
        $otherBranchUser->assignRole('Receptionist');
        $this->assertFalse($otherBranchUser->can('view', $ma));
        $this->assertFalse($otherBranchUser->can('deduct', $ma));

        $sameBranchReception = User::query()->where('email', 'reception@voltgym.test')->firstOrFail();
        $this->assertTrue($sameBranchReception->can('deduct', $ma));
        $this->assertFalse($sameBranchReception->can('reverse', $ma));

        $branchlessUser = User::query()->create([
            'name' => 'Branchless Rec',
            'email' => 'nobre@voltgym.test',
            'password' => 'StrongPass@2026!',
            'branch_id' => null,
            'is_active' => true,
        ]);
        $branchlessUser->assignRole('Receptionist');
        $this->assertFalse($branchlessUser->can('view', $ma));
    }

    public function test_member_360_profile_renders_addons_and_translation_parity(): void
    {
        [$branch, $otherBranch, $owner, $plan, $member] = $this->seedSystem();

        $this->actingAs($owner)
            ->get(MemberResource::getUrl('view', ['record' => $member]))
            ->assertOk()
            ->assertSee('ADD-DEMO-PT01')
            ->assertSee('ADD-DEMO-NUT1');

        foreach (['addons', 'alerts', 'checkin'] as $file) {
            $ar = array_keys(Arr::dot(require base_path("lang/ar/{$file}.php")));
            $en = array_keys(Arr::dot(require base_path("lang/en/{$file}.php")));
            sort($ar);
            sort($en);
            $this->assertSame($ar, $en, "Translation key mismatch in lang/{ar,en}/{$file}.php");
        }
    }

    public function test_front_desk_deduct_modal_confirms_before_deducting(): void
    {
        [$branch, $otherBranch, $owner, $plan, $member] = $this->seedSystem();
        $ma = MemberAddon::query()->where('code', 'ADD-DEMO-PT01')->firstOrFail();
        $usedBefore = $ma->sessions_used;

        $component = Livewire::actingAs($owner)
            ->test(FrontDesk::class)
            ->set('identifier', $member->member_code)
            ->call('scan')
            ->call('openDeductModal', $ma->id)
            ->assertSet('deductAddonId', $ma->id);

        // Opening the popup must NOT deduct yet
        $this->assertSame($usedBefore, $ma->fresh()->sessions_used);

        $component
            ->set('deductQuantity', 1)
            ->set('deductNotes', 'Confirmed via popup')
            ->call('confirmDeductAddon')
            ->assertSet('deductAddonId', null);

        $this->assertSame($usedBefore + 1, $ma->fresh()->sessions_used);
    }

    public function test_addon_usage_history_smart_return_policy_and_manager_pin(): void
    {
        [$branch, $otherBranch, $owner, $plan, $member] = $this->seedSystem();
        $reception = User::query()->where('email', 'reception@voltgym.test')->firstOrFail();
        $ma = MemberAddon::query()->where('code', 'ADD-DEMO-PT01')->firstOrFail();

        // 1. Today's deduction: Receptionist can return WITHOUT PIN (reason mandatory)
        $todayUsage = app(MemberAddonService::class)->deduct($ma, 1, ['notes' => 'Accidental today click']);

        Livewire::actingAs($reception)
            ->test(AddonUsageHistory::class, ['memberAddonId' => $ma->id])
            ->assertStatus(200)
            ->call('openReturnModal', $todayUsage->id)
            ->assertStatus(200)
            ->assertSet('returningUsageId', $todayUsage->id)
            ->assertSet('requiresManagerPin', false)
            ->set('returnReason', '')
            ->call('confirmReturn')
            ->assertStatus(200)
            ->assertHasErrors(['returnReason'])
            ->set('returnReason', 'Clicked by mistake today')
            ->call('confirmReturn')
            ->assertSet('returningUsageId', null);

        $this->assertNotNull($todayUsage->fresh()->reversed_at);

        // 2. Older deduction: Receptionist REQUIRES Manager PIN
        $oldUsage = MemberAddonUsage::query()
            ->where('member_addon_id', $ma->id)
            ->whereNull('reversed_at')
            ->firstOrFail();
        $oldUsage->update(['used_at' => now()->subDays(3)]);

        Livewire::actingAs($reception)
            ->test(AddonUsageHistory::class, ['memberAddonId' => $ma->id])
            ->call('openReturnModal', $oldUsage->id)
            ->assertSet('requiresManagerPin', true)
            ->set('returnReason', 'Late adjustment')
            ->set('managerPin', '0000')
            ->call('confirmReturn')
            ->assertHasErrors(['managerPin']);

        $this->assertNull($oldUsage->fresh()->reversed_at);

        // Valid branch manager PIN succeeds and logs manager name
        Livewire::actingAs($reception)
            ->test(AddonUsageHistory::class, ['memberAddonId' => $ma->id])
            ->call('openReturnModal', $oldUsage->id)
            ->set('returnReason', 'Approved late adjustment')
            ->set('managerPin', '2468')
            ->call('confirmReturn')
            ->assertSet('returningUsageId', null);

        $this->assertNotNull($oldUsage->fresh()->reversed_at);
        $this->assertStringContainsString('[PIN:', (string) $oldUsage->fresh()->reversal_reason);
    }
}
