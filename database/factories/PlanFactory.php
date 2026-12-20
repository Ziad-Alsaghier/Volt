<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => 'باقة '.fake()->numerify('###'), 'en' => fake()->words(2, true).' Plan'],
            'price_halalas' => 90000,
            'joining_fee_halalas' => 0,
            'sessions_count' => 12,
            'invitations_count' => 0,
            'duration_value' => 1,
            'duration_unit' => 'months',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function unlimitedSessions(): static
    {
        return $this->state(fn (): array => ['sessions_count' => null]);
    }
}
