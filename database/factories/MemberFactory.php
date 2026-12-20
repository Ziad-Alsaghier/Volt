<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Models\Branch;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            // Five digits so a factory code can never collide with the seeded demo
            // members (VG-2204 and friends), which used to fail the suite at random.
            'member_code' => 'VG-'.fake()->unique()->numerify('#####'),
            'name' => ['ar' => 'عضو '.fake()->numerify('####'), 'en' => fake()->name()],
            'phone' => '+2011'.fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'gender' => Gender::Male,
            'status' => MemberStatus::Active,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => MemberStatus::Active]);
    }

    public function blocked(): static
    {
        return $this->state(fn (): array => ['status' => MemberStatus::Blocked]);
    }

    public function atBranch(Branch $branch): static
    {
        return $this->state(fn (): array => ['branch_id' => $branch->id]);
    }

    public function forTrainer(User $trainer): static
    {
        return $this->state(fn (): array => ['assigned_trainer_id' => $trainer->id]);
    }
}
