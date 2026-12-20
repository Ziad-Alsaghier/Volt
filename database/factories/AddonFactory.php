<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AddonCategory;
use App\Models\Addon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Addon>
 */
class AddonFactory extends Factory
{
    protected $model = Addon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => 'إضافة '.fake()->numerify('###'), 'en' => fake()->words(2, true).' Add-on'],
            'price_halalas' => 25000,
            'category' => AddonCategory::General,
            'sessions_count' => 5,
            'duration_days' => 30,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function classes(): static
    {
        return $this->state(fn (): array => ['category' => AddonCategory::Classes]);
    }
}
