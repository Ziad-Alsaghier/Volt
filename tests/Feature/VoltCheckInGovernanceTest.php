<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\DenialReason;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Plan;
use App\Services\CheckInService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Which subscription decides a check-in, and when a subscription counts as expired.
 * Both used to be wrong: expiry came only from the stored status, and the newest row
 * won regardless of state.
 */
class VoltCheckInGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Plan $plan;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->branch = Branch::query()->firstOrFail();
        $this->plan = Plan::query()->where('is_active', true)->firstOrFail();
        $this->member = Member::query()->create([
            'branch_id' => $this->branch->id,
            'name' => ['ar' => 'عضو حوكمة', 'en' => 'Governance Member'],
            'phone' => '+201055553333',
            'status' => MemberStatus::Active,
        ]);
    }

    public function test_check_in_refuses_a_plan_that_ended_even_when_the_stored_status_is_still_active(): void
    {
        $subscription = app(SubscriptionService::class)->create($this->member, $this->plan);

        // The status was never resynced: the row still says active, the calendar says otherwise.
        $subscription->update([
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);

        $result = app(CheckInService::class)->attempt($this->member->member_code, $this->branch->id, CheckInMethod::Qr);

        $this->assertSame(CheckInStatus::Denied, $result->status);
        $this->assertContains(DenialReason::Expired, $result->reasons);
    }

    public function test_check_in_uses_the_running_plan_not_a_newer_queued_renewal(): void
    {
        $running = app(SubscriptionService::class)->create($this->member, $this->plan);
        $this->assertSame(SubscriptionStatus::Active, $running->fresh()->status);

        // A queued renewal created afterwards has the higher id - it must not decide entry.
        $queued = app(SubscriptionService::class)->create($this->member, $this->plan, [
            'starts_at' => now()->addMonth(),
        ]);
        $this->assertSame(SubscriptionStatus::Queued, $queued->fresh()->status);

        $result = app(CheckInService::class)->attempt($this->member->member_code, $this->branch->id, CheckInMethod::Qr);

        $this->assertNotContains(DenialReason::NotStarted, $result->reasons);
        $this->assertNotSame(CheckInStatus::Denied, $result->status, 'Check-in was denied: '
            .implode(',', array_map(static fn ($r): string => $r->value, $result->reasons)));
    }
}
