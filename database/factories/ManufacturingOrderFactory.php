<?php

namespace Database\Factories;

use App\Models\ManufacturingOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ManufacturingOrder>
 */
class ManufacturingOrderFactory extends Factory
{
    /**
     * Dernière position attribuée : chaque OF fabriqué se place après les
     * précédents. Les tests qui dépendent d'un ordre précis fixent la
     * position eux-mêmes.
     */
    private static int $lastPosition = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        self::$lastPosition += ManufacturingOrder::POSITION_STEP;

        return [
            'number' => 'OF-'.fake()->unique()->numerify('######'),
            'description' => fake()->optional()->sentence(4),
            'position' => self::$lastPosition,
        ];
    }

    /**
     * OF terminé (E2 bis).
     */
    public function completed(): static
    {
        return $this->state(fn (): array => ['completed_at' => now()]);
    }
}
