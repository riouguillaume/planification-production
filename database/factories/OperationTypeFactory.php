<?php

namespace Database\Factories;

use App\Enums\OperationColor;
use App\Models\OperationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OperationType>
 */
class OperationTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Type '.fake()->unique()->numerify('######'),
            'color' => fake()->randomElement(OperationColor::cases()),
        ];
    }

    /**
     * Type archivé (A-11 : rétablissement testé avant l'existence de
     * l'archivage, qui arrive au lot D).
     */
    public function archived(): static
    {
        return $this->state(fn (): array => ['archived_at' => now()]);
    }
}
