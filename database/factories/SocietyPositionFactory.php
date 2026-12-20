<?php

namespace Database\Factories;

use App\Models\Society;
use App\Models\SocietyPosition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocietyPosition>
 */
class SocietyPositionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'society_id' => Society::factory(),
            'title' => fake()->unique()->randomElement(['President', 'Vice President', 'Secretary', 'Treasurer', 'Financial Secretary', 'Welfare Officer', 'Provost', 'PRO']).' '.fake()->unique()->numberBetween(1, 9999),
            'sort_order' => 0,
        ];
    }
}
