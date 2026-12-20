<?php

namespace Database\Factories;

use App\Enums\SocietyCategory;
use App\Models\Society;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Society>
 */
class SocietyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Legion of Mary', 'Catholic Women Organisation', 'Catholic Men Organisation', 'St. Cecilia Choir', 'Sacred Heart Society', 'Altar Servers', 'Catholic Youth Organisation']).' '.fake()->unique()->numberBetween(1, 9999),
            'category' => SocietyCategory::PiousSociety,
            'description' => fake()->optional()->sentence(),
            'patron' => fake()->optional()->randomElement(['Our Lady', 'St. Joseph', 'St. Cecilia', 'St. Anthony']),
            'meeting_schedule' => fake()->optional()->randomElement(['Sundays after the 8am Mass', 'First Saturday of the month, 4pm']),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the society no longer meets.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
