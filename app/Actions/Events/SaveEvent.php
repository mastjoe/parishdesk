<?php

namespace App\Actions\Events;

use App\Enums\EventRepeat;
use App\Enums\EventVisibility;
use App\Models\Event;
use App\Models\ParishSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adds events to the calendar, one at a time or as a repeating series,
 * changes them, and removes them.
 */
class SaveEvent
{
    /**
     * Add an event, or a series of events that repeats until a date.
     *
     * Each repeat keeps the first event's time of day in the parish time
     * zone and its length, and gets its own copy of the cover image.
     *
     * @param  array{title: string, description: string|null, location: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable|null, all_day: bool, visibility: EventVisibility}  $data
     * @return Collection<int, Event> The events created, the first one first
     *
     * @throws ValidationException When the series would be too long
     */
    public function create(array $data, User $creator, ?UploadedFile $cover = null, ?EventRepeat $repeat = null, ?CarbonImmutable $repeatUntil = null): Collection
    {
        $starts = $this->occurrences($data['starts_at'], $repeat, $repeatUntil);
        $length = $data['ends_at'] !== null ? $data['starts_at']->diffInSeconds($data['ends_at']) : null;
        $seriesId = count($starts) > 1 ? (string) Str::uuid() : null;

        return DB::transaction(function () use ($data, $creator, $cover, $starts, $length, $seriesId): Collection {
            $events = collect($starts)->map(fn (CarbonImmutable $start): Event => Event::query()->create([
                ...$data,
                'starts_at' => $start,
                'ends_at' => $length !== null ? $start->addSeconds((int) $length) : null,
                'series_id' => $seriesId,
                'created_by' => $creator->id,
            ]));

            if ($cover !== null) {
                $media = $events->first()->addMedia($cover)->toMediaCollection('cover');
                $events->skip(1)->each(fn (Event $event) => $media->copy($event, 'cover'));
            }

            return $events;
        });
    }

    /**
     * Change one event. Other events of its series stay as they are.
     *
     * @param  array{title: string, description: string|null, location: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable|null, all_day: bool, visibility: EventVisibility}  $data
     */
    public function update(Event $event, array $data, ?UploadedFile $cover = null, bool $removeCover = false): Event
    {
        $event->update($data);

        if ($cover !== null) {
            $event->addMedia($cover)->toMediaCollection('cover');
        } elseif ($removeCover) {
            $event->clearMediaCollection('cover');
        }

        return $event;
    }

    /**
     * Remove an event, or it and the later events of its series. Earlier
     * events of the series have happened and stay on the calendar.
     *
     * @return int How many events were removed
     */
    public function delete(Event $event, bool $withFollowing = false): int
    {
        if (! $withFollowing || $event->series_id === null) {
            $event->delete();

            return 1;
        }

        return DB::transaction(fn (): int => Event::query()
            ->where('series_id', $event->series_id)
            ->where('starts_at', '>=', $event->starts_at)
            ->get()
            ->each(fn (Event $following) => $following->delete())
            ->count());
    }

    /**
     * Get the start of every event in the series, in UTC.
     *
     * @return list<CarbonImmutable>
     *
     * @throws ValidationException
     */
    private function occurrences(CarbonImmutable $first, ?EventRepeat $repeat, ?CarbonImmutable $until): array
    {
        if ($repeat === null || $until === null) {
            return [$first];
        }

        $timezone = ParishSetting::current()->timezone;
        $localFirst = $first->setTimezone($timezone);
        $lastDay = $until->setTimezone($timezone)->endOfDay();
        $starts = [];

        for ($index = 0; ($start = $repeat->occurrence($localFirst, $index))->lte($lastDay); $index++) {
            if ($index === EventRepeat::MAX_OCCURRENCES) {
                throw ValidationException::withMessages(['repeat_until' => __('A series can have at most :count events. Choose an earlier end date.', ['count' => EventRepeat::MAX_OCCURRENCES])]);
            }

            $starts[] = $start->utc();
        }

        return $starts;
    }
}
