<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'plan_id' => Plan::factory(),
            'branch_id' => Branch::factory(),
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->addDays(25),
            'original_ends_at' => now()->addDays(25),
            'status' => SubscriptionStatus::Active,
            'price_snapshot_halalas' => 90000,
            'total_halalas' => 103500,
            'paid_halalas' => 103500,
            'balance_halalas' => 0,
            'sessions_total' => 12,
            'invitations_total' => 0,
            'invitations_used' => 0,
            'auto_renew' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->addDays(25),
        ]);
    }

    public function queued(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Queued,
            'starts_at' => now()->addMonth(),
            'ends_at' => now()->addMonths(2),
        ]);
    }

    public function pendingPayment(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::PendingPayment,
            'paid_halalas' => 0,
            'balance_halalas' => 103500,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Expired,
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function forMember(Member $member): static
    {
        return $this->state(fn (): array => [
            'member_id' => $member->id,
            'branch_id' => $member->branch_id,
        ]);
    }

    public function onPlan(Plan $plan): static
    {
        return $this->state(fn (): array => ['plan_id' => $plan->id]);
    }
}
