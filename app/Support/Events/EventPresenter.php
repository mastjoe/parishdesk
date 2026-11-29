<?php

namespace App\Support\Events;

use App\Enums\EventRepeat;
use App\Enums\EventVisibility;
use App\Models\Event;
use App\Models\ParishSetting;
use Carbon\CarbonImmutable;

/**
 * Shapes events for the calendar and the event form, in the parish time zone.
 */
class EventPresenter
{
    /**
     * Describe an event for the calendar and lists. Load `media` first.
     *
     * `date` and `lastDate` are the first and last days it covers, so the
     * calendar can place it without knowing about time zones.
     *
     * @return array<string, mixed>
     */
    public static function row(Event $event): array
    {
        [$start, $end] = self::local($event);

        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'location' => $event->location,
            'visibility' => $event->visibility->value,
            'allDay' => $event->all_day,
            'startsAt' => $start->toIso8601String(),
            'endsAt' => $end?->toIso8601String(),
            'date' => $start->toDateString(),
            'lastDate' => self::lastDate($event, $start, $end),
            'time' => $event->all_day ? null : $start->format('H:i'),
            'endTime' => $event->all_day ? null : $end?->format('H:i'),
            'coverUrl' => $event->coverUrl(),
            'inSeries' => $event->series_id !== null,
        ];
    }

    /**
     * Describe an event opened for editing: its row, its form fields, and
     * how many later dates of its series there are. Load `media` first.
     *
     * @return array<string, mixed>
     */
    public static function editable(Event $event): array
    {
        return [
            ...self::row($event),
            'fields' => self::form($event),
            'followingCount' => $event->laterInSeriesCount(),
        ];
    }

    /**
     * Get the choices the event form offers.
     *
     * @return array{visibilities: list<array{value: string, label: string}>, repeats: list<array{value: string, label: string}>}
     */
    public static function formOptions(): array
    {
        return [
            'visibilities' => EventVisibility::options(),
            'repeats' => EventRepeat::options(),
        ];
    }

    /**
     * Get the form fields of an event, in the parish time zone.
     *
     * @return array<string, mixed>
     */
    public static function form(Event $event): array
    {
        [$start, $end] = self::local($event);
        $lastDate = self::lastDate($event, $start, $end);

        return [
            'title' => $event->title,
            'description' => $event->description ?? '',
            'location' => $event->location ?? '',
            'all_day' => $event->all_day,
            'starts_on' => $start->toDateString(),
            'start_time' => $event->all_day ? '' : $start->format('H:i'),
            'ends_on' => $lastDate !== $start->toDateString() ? $lastDate : '',
            'end_time' => $event->all_day ? '' : ($end?->format('H:i') ?? ''),
            'visibility' => $event->visibility->value,
        ];
    }

    /**
     * Get the month the event starts in, in the parish time zone, as the
     * calendar's "YYYY-MM" query value.
     */
    public static function month(Event $event): string
    {
        return self::local($event)[0]->format('Y-m');
    }

    /**
     * Get the start and end of the event in the parish time zone.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable|null}
     */
    private static function local(Event $event): array
    {
        $timezone = ParishSetting::current()->timezone;

        return [$event->starts_at->setTimezone($timezone), $event->ends_at?->setTimezone($timezone)];
    }

    /**
     * Get the last day the event covers. An all-day event ends at midnight
     * after its last day, so that day is the one before its end.
     */
    private static function lastDate(Event $event, CarbonImmutable $start, ?CarbonImmutable $end): string
    {
        if ($end === null) {
            return $start->toDateString();
        }

        return ($event->all_day ? $end->subDay() : $end)->toDateString();
    }
}
