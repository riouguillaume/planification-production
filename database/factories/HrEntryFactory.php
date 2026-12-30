<?php

namespace Database\Factories;

use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\Person;
use App\Support\HalfDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HrEntry>
 */
class HrEntryFactory extends Factory
{
    /**
     * Define the model's default state : une journée de la semaine courante.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = HalfDay::currentWeekStart() + 2 * fake()->numberBetween(0, 4);

        return [
            'person_id' => Person::factory(),
            'hr_category_id' => HrCategory::factory(),
            'start_half_day' => $start,
            'end_half_day' => $start + 2,
        ];
    }

    /**
     * Entrée sur l'intervalle [start, end[ de demi-journées.
     */
    public function between(int $start, int $end): static
    {
        return $this->state(fn (): array => ['start_half_day' => $start, 'end_half_day' => $end]);
    }
}
