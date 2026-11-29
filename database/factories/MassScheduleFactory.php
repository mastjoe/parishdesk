<?php

namespace Database\Factories;

use App\Models\MassSchedule;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MassSchedule>
 */
class MassScheduleFactory extends Factory
{
    /**
     * Define the model's default state: an English Sunday Mass.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'day_of_week' => CarbonInterface::SUNDAY,
            'time' => fake()->randomElement(['06:30', '08:00', '10:00', '17:00']),
            'language' => fake()->randomElement(['English', 'Igbo', null]),
            'location' => null,
            'is_active' => true,
        ];
    }

    /**
     * Celebrate the Mass on another day of the week.
     */
    public function on(int $dayOfWeek, string $time = '06:30'): static
    {
        return $this->state(fn (array $attributes) => ['day_of_week' => $dayOfWeek, 'time' => $time]);
    }
}
