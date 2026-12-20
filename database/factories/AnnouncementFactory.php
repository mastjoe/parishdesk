<?php

namespace Database\Factories;

use App\Enums\AnnouncementAudience;
use App\Models\Announcement;
use App\Models\Community;
use App\Models\Society;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * Define the model's default state: published an hour ago to all members.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'audience' => AnnouncementAudience::Everyone,
            'publish_at' => now()->subHour(),
        ];
    }

    /**
     * Leave the announcement unpublished.
     */
    public function draft(): static
    {
        return $this->state(['publish_at' => null]);
    }

    /**
     * Publish the announcement tomorrow.
     */
    public function scheduled(): static
    {
        return $this->state(['publish_at' => now()->addDay()]);
    }

    /**
     * Let the announcement run out an hour ago.
     */
    public function expired(): static
    {
        return $this->state(['publish_at' => now()->subWeek(), 'expires_at' => now()->subHour()]);
    }

    /**
     * Address the announcement to one society.
     */
    public function forSociety(Society $society): static
    {
        return $this->state(['audience' => AnnouncementAudience::Society, 'society_id' => $society->id]);
    }

    /**
     * Address the announcement to one community.
     */
    public function forCommunity(Community $community): static
    {
        return $this->state(['audience' => AnnouncementAudience::Community, 'community_id' => $community->id]);
    }

    /**
     * Ask for the announcement to be emailed as well.
     */
    public function emailed(): static
    {
        return $this->state(['email_members' => true]);
    }
}
