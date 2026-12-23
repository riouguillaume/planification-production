<?php

namespace Database\Factories;

use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'last_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
        ];
    }

    /**
     * Personne liée à un compte, avec son nom (ADR 0014).
     */
    public function linkedTo(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->getKey(),
            'last_name' => $user->last_name,
            'first_name' => $user->first_name,
        ]);
    }
}
