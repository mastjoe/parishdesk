<?php

namespace Database\Factories;

use App\Enums\MassIntentionStatus;
use App\Enums\MassIntentionType;
use App\Models\MassIntention;
use App\Models\MassSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MassIntention>
 */
class MassIntentionFactory extends Factory
{
    /**
     * Define the model's default state: a thanksgiving a member asked for,
     * for next Sunday, not scheduled yet.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'intention_no' => 'MI/'.now()->format('Y').'/'.fake()->unique()->numerify('#####'),
            'requested_by' => User::factory(),
            'requester_name' => fake()->name(),
            'type' => MassIntentionType::Thanksgiving,
            'intention' => 'Thanksgiving for '.fake()->firstName().'\'s safe delivery',
            'mass_date' => CarbonImmutable::now()->next(CarbonImmutable::SUNDAY),
        ];
    }

    /**
     * Book the intention for a Mass, as the office does.
     */
    public function scheduledFor(MassSchedule $mass, string $date): static
    {
        return $this->state(fn (array $attributes) => [
            'mass_date' => $date,
            'mass_schedule_id' => $mass->id,
            'status' => MassIntentionStatus::Scheduled,
            'scheduled_at' => now(),
        ]);
    }
}
