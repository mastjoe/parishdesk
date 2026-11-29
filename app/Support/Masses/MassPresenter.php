<?php

namespace App\Support\Masses;

use App\Models\MassIntention;
use App\Models\MassSchedule;

/**
 * Shapes the Mass schedule and Mass intentions for the admin and the portal.
 */
class MassPresenter
{
    /**
     * Describe a weekly Mass.
     *
     * @return array{id: int, dayOfWeek: int, day: string, time: string, language: string|null, location: string|null, notes: string|null, isActive: bool, label: string}
     */
    public static function schedule(MassSchedule $mass): array
    {
        return [
            'id' => $mass->id,
            'dayOfWeek' => $mass->day_of_week,
            'day' => $mass->dayName(),
            'time' => $mass->time,
            'language' => $mass->language,
            'location' => $mass->location,
            'notes' => $mass->notes,
            'isActive' => $mass->is_active,
            'label' => $mass->label(),
        ];
    }

    /**
     * Get the days of the week as select options, Sunday first.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function days(): array
    {
        return array_map(
            fn (int $value, string $label): array => ['value' => (string) $value, 'label' => $label],
            array_keys(MassSchedule::DAYS),
            MassSchedule::DAYS,
        );
    }

    /**
     * Describe an intention. Load `mass` first; the office list also loads
     * `handler`.
     *
     * @return array<string, mixed>
     */
    public static function intention(MassIntention $intention): array
    {
        return [
            'id' => $intention->id,
            'intentionNo' => $intention->intention_no,
            'requesterName' => $intention->requester_name,
            'memberId' => $intention->member_id,
            'fromPortal' => $intention->requested_by !== null,
            'type' => $intention->type->value,
            'typeLabel' => $intention->type->label(),
            'intention' => $intention->intention,
            'massDate' => $intention->mass_date->toDateString(),
            'mass' => $intention->mass !== null ? self::schedule($intention->mass) : null,
            'stipend' => $intention->stipend?->format(),
            'status' => $intention->status->value,
            'statusLabel' => $intention->status->label(),
            'cancelReason' => $intention->cancel_reason,
            'handler' => $intention->relationLoaded('handler') ? $intention->handler?->name : null,
            'createdAt' => $intention->created_at?->toIso8601String(),
        ];
    }
}
