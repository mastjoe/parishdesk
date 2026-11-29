<?php

namespace Database\Factories;

use App\Enums\CertificateRequestStatus;
use App\Enums\SacramentType;
use App\Models\CertificateRequest;
use App\Models\Member;
use App\Models\SacramentRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificateRequest>
 */
class CertificateRequestFactory extends Factory
{
    /**
     * Define the model's default state: a described baptism, still waiting.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_no' => 'CRT/'.now()->format('Y').'/'.fake()->unique()->numerify('####'),
            'member_id' => Member::factory(),
            'requested_by' => User::factory(),
            'sacrament_type' => SacramentType::Baptism,
            'particulars' => ['received_around' => (string) fake()->numberBetween(1970, 2020)],
            'purpose' => fake()->randomElement(['School admission', 'Marriage', 'Confirmation class', null]),
        ];
    }

    /**
     * Ask for the certificate of a register entry of the member.
     */
    public function forRecord(SacramentRecord $record): static
    {
        return $this->state(fn (array $attributes) => [
            'member_id' => $record->member_id ?? $attributes['member_id'],
            'sacrament_type' => $record->type,
            'sacrament_record_id' => $record->id,
            'particulars' => null,
        ]);
    }

    /**
     * Mark the certificate as issued and ready to collect.
     */
    public function ready(): static
    {
        return $this->state(fn (array $attributes) => [
            'sacrament_record_id' => $attributes['sacrament_record_id'] ?? SacramentRecord::factory()->ofType($attributes['sacrament_type']),
            'status' => CertificateRequestStatus::Ready,
            'ready_at' => now(),
        ]);
    }
}
