<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberAddonStatus;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Addon;
use App\Models\Branch;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Factories must produce rows that satisfy every foreign key and constraint, and
 * their named states must be deterministic - tests should never hand-build the
 * same five rows inline.
 */
class VoltFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_and_member_factories_produce_valid_rows(): void
    {
        $branch = Branch::factory()->create();
        $member = Member::factory()->atBranch($branch)->create();

        $this->assertSame($branch->id, $member->branch_id);
        $this->assertSame(MemberStatus::Active, $member->status);
        $this->assertNotEmpty($member->ulid);
        $this->assertNotEmpty($member->member_code);

        $this->assertSame(MemberStatus::Blocked, Member::factory()->blocked()->create()->status);
        $this->assertFalse(Branch::factory()->inactive()->create()->is_active);
    }

    public function test_plan_and_subscription_factories_with_states(): void
    {
        $member = Member::factory()->create();
        $plan = Plan::factory()->create();

        $active = Subscription::factory()->forMember($member)->onPlan($plan)->active()->create();
        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertSame($member->id, $active->member_id);
        $this->assertSame($plan->id, $active->plan_id);

        $this->assertSame(SubscriptionStatus::Queued, Subscription::factory()->forMember($member)->queued()->create()->status);
        $this->assertSame(SubscriptionStatus::Expired, Subscription::factory()->forMember($member)->expired()->create()->status);

        $pending = Subscription::factory()->forMember($member)->pendingPayment()->create();
        $this->assertSame(SubscriptionStatus::PendingPayment, $pending->status);
        $this->assertSame(0, $pending->paid_halalas);

        $this->assertFalse(Plan::factory()->inactive()->create()->is_active);
    }

    public function test_addon_and_usage_factories_with_states(): void
    {
        $member = Member::factory()->create();
        $addon = Addon::factory()->classes()->create();

        $memberAddon = MemberAddon::factory()->forMember($member)->create([
            'addon_id' => $addon->id,
            'sessions_total' => 4,
        ]);

        $this->assertSame(MemberAddonStatus::Active, $memberAddon->status);
        $this->assertSame(0, (int) $memberAddon->fresh()->sessions_used);

        $used = MemberAddon::factory()->forMember($member)->usedSessions(2)->create(['sessions_total' => 4]);
        $this->assertSame(2, $used->fresh()->sessions_used);

        $usage = MemberAddonUsage::factory()->forAddon($used)->create();
        $this->assertSame($used->id, $usage->member_addon_id);
        $this->assertSame($member->id, $usage->member_id);

        $this->assertSame(MemberAddonStatus::Completed, MemberAddon::factory()->forMember($member)->completed()->create()->status);
        $this->assertNull(MemberAddon::factory()->forMember($member)->unlimited()->create()->sessions_total);
    }
}
