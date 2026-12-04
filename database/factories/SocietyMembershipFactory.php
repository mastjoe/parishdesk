<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocietyMembership>
 */
class SocietyMembershipFactory extends Factory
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
            'member_id' => Member::factory(),
            'joined_on' => fake()->dateTimeBetween('-10 years', '-1 month'),
            'left_on' => null,
        ];
    }

    /**
     * Indicate that the member has left the society.
     */
    public function left(): static
    {
        return $this->state(fn (array $attributes) => [
            'joined_on' => now()->subYears(5),
            'left_on' => now()->subYear(),
        ]);
    }
}
