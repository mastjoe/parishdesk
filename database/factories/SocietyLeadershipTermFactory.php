<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\SocietyLeadershipTerm;
use App\Models\SocietyPosition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocietyLeadershipTerm>
 */
class SocietyLeadershipTermFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'society_position_id' => SocietyPosition::factory(),
            'society_id' => fn (array $attributes) => SocietyPosition::query()->whereKey($attributes['society_position_id'])->value('society_id'),
            'member_id' => Member::factory(),
            'started_on' => fake()->dateTimeBetween('-3 years', '-1 month'),
            'ended_on' => null,
            'elected_on' => null,
        ];
    }

    /**
     * Indicate that the term has ended.
     */
    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'started_on' => now()->subYears(6),
            'ended_on' => now()->subYears(3),
        ]);
    }
}
