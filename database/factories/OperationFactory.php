<?php

namespace Database\Factories;

use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Support\HalfDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Operation>
 */
class OperationFactory extends Factory
{
    /**
     * Define the model's default state : une opération de 1 à 10
     * demi-journées dans les quatre semaines qui commencent cette semaine.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = HalfDay::currentWeekStart() + fake()->numberBetween(0, 46);

        return [
            'manufacturing_order_id' => ManufacturingOrder::factory(),
            'operation_type_id' => OperationType::factory(),
            'start_half_day' => $start,
            'end_half_day' => $start + fake()->numberBetween(1, 10),
        ];
    }

    /**
     * Opération sur l'intervalle [start, end[ de demi-journées.
     */
    public function between(int $start, int $end): static
    {
        return $this->state(fn (): array => ['start_half_day' => $start, 'end_half_day' => $end]);
    }
}
