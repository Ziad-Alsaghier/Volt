<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->randomElement(['Riyadh', 'Jeddah', 'Dammam']);

        return [
            'code' => 'BR-'.fake()->unique()->numerify('####'),
            'name' => ['ar' => 'فرع '.$city, 'en' => $city.' Branch'],
            'city' => $city,
            'address' => fake()->streetAddress(),
            'phone' => '+9661'.fake()->numerify('#######'),
            'capacity' => 120,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
