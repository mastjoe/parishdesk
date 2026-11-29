<?php

namespace Database\Factories;

use App\Enums\EventVisibility;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state: a two-hour members' event next week.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $starts = CarbonImmutable::now()->addWeek()->setTime(10, 0);

        return [
            'title' => fake()->randomElement(['Parish Harvest', 'Youth Rally', 'Choir Rehearsal', 'Bible Study', 'CWO Meeting', 'Charity Visit']),
            'description' => fake()->sentence(12),
            'location' => fake()->randomElement(['Parish Hall', 'Main Church', 'Youth Centre', null]),
            'starts_at' => $starts,
            'ends_at' => $starts->addHours(2),
            'all_day' => false,
            'visibility' => EventVisibility::Members,
        ];
    }

    /**
     * Start the event at the given moment, keeping a two-hour length.
     */
    public function startingAt(string $moment): static
    {
        return $this->state(function (array $attributes) use ($moment) {
            $starts = CarbonImmutable::parse($moment);

            return ['starts_at' => $starts, 'ends_at' => $starts->addHours(2)];
        });
    }

    /**
     * Show the event to everyone, not only members.
     */
    public function public(): static
    {
        return $this->state(fn (array $attributes) => ['visibility' => EventVisibility::Public]);
    }
}
