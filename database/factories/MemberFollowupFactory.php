<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FollowupState;
use App\Models\Branch;
use App\Models\Member;
use App\Models\MemberFollowup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberFollowup>
 */
class MemberFollowupFactory extends Factory
{
    protected $model = MemberFollowup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'branch_id' => Branch::factory(),
            'owner_id' => User::factory(),
            'created_by' => User::factory(),
            'subject' => fake()->sentence(3),
            'notes' => null,
            'due_at' => today()->addDay()->setTime(10, 0),
            'state' => FollowupState::Open,
        ];
    }

    public function forMember(Member $member): static
    {
        return $this->state(fn (): array => [
            'member_id' => $member->id,
            'branch_id' => $member->branch_id,
        ]);
    }

    public function dueOn(string $date): static
    {
        return $this->state(fn (): array => ['due_at' => $date.' 10:00:00']);
    }

    public function overdue(): static
    {
        return $this->state(fn (): array => ['due_at' => today()->subDays(2)->setTime(10, 0)]);
    }

    public function done(): static
    {
        return $this->state(fn (): array => [
            'state' => FollowupState::Done,
            'closed_at' => now(),
        ]);
    }
}
