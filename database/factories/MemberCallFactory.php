<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Models\Branch;
use App\Models\Member;
use App\Models\MemberCall;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberCall>
 */
class MemberCallFactory extends Factory
{
    protected $model = MemberCall::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'branch_id' => Branch::factory(),
            'staff_id' => User::factory(),
            'logged_by_id' => User::factory(),
            'direction' => CallDirection::Outgoing,
            'outcome' => CallOutcome::Answered,
            'duration_seconds' => 90,
            'subject' => fake()->sentence(3),
            'notes' => '<p>'.fake()->sentence(8).'</p>',
            'called_at' => now()->subHours(2),
        ];
    }

    public function forMember(Member $member): static
    {
        return $this->state(fn (): array => [
            'member_id' => $member->id,
            'branch_id' => $member->branch_id,
        ]);
    }

    public function missed(): static
    {
        return $this->state(fn (): array => [
            'outcome' => CallOutcome::NoAnswer,
            'duration_seconds' => 0,
        ]);
    }
}
