<?php

namespace Database\Factories;

use App\Enums\OperationColor;
use App\Models\HrCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HrCategory>
 */
class HrCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Catégorie '.fake()->unique()->numerify('######'),
            'color' => fake()->randomElement(OperationColor::cases()),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['archived_at' => now()]);
    }
}
