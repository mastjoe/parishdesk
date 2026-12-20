<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventRepeat;
use App\Enums\EventVisibility;
use App\Models\Event;
use App\Models\ParishSetting;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the event form. Dates and times are entered in the parish time
 * zone and handed to the action in UTC.
 */
class SaveEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event
            ? $this->user()->can('update', $event)
            : $this->user()->can('create', Event::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $creating = ! $this->route('event') instanceof Event;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'all_day' => ['boolean'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['exclude_if:all_day,true', 'required', 'date_format:H:i'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'end_time' => ['exclude_if:all_day,true', 'nullable', 'date_format:H:i'],
            'visibility' => ['required', Rule::enum(EventVisibility::class)],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'remove_cover' => ['boolean'],
            'repeat' => [Rule::excludeIf(! $creating), 'nullable', Rule::enum(EventRepeat::class)],
            'repeat_until' => [Rule::excludeIf(! $creating), 'required_with:repeat', 'nullable', 'date_format:Y-m-d', 'after:starts_on'],
        ];
    }

    /**
     * Check that a timed event ends after it starts.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->boolean('all_day')) {
                    return;
                }

                $event = $this->event();

                if ($event['ends_at'] !== null && $event['ends_at']->lte($event['starts_at'])) {
                    $validator->errors()->add('end_time', __('The event must end after it starts.'));
                }
            },
        ];
    }

    /**
     * Get the event as the SaveEvent action takes it.
     *
     * An all-day event runs from midnight on its first day to midnight after
     * its last day. A timed event without an end time has no end.
     *
     * @return array{title: string, description: string|null, location: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable|null, all_day: bool, visibility: EventVisibility}
     */
    public function event(): array
    {
        $timezone = ParishSetting::current()->timezone;
        $allDay = $this->boolean('all_day');
        $startsOn = (string) $this->input('starts_on');
        $endsOn = $this->filled('ends_on') ? (string) $this->input('ends_on') : $startsOn;

        $startsAt = $allDay
            ? CarbonImmutable::parse($startsOn, $timezone)->startOfDay()
            : CarbonImmutable::parse("{$startsOn} {$this->input('start_time')}", $timezone);

        $endsAt = match (true) {
            $allDay => CarbonImmutable::parse($endsOn, $timezone)->addDay()->startOfDay(),
            $this->filled('end_time') => CarbonImmutable::parse("{$endsOn} {$this->input('end_time')}", $timezone),
            default => null,
        };

        return [
            'title' => (string) $this->input('title'),
            'description' => $this->filled('description') ? (string) $this->input('description') : null,
            'location' => $this->filled('location') ? (string) $this->input('location') : null,
            'starts_at' => $startsAt->utc(),
            'ends_at' => $endsAt?->utc(),
            'all_day' => $allDay,
            'visibility' => EventVisibility::from((string) $this->input('visibility')),
        ];
    }

    /**
     * Get how often a new event repeats, if it does.
     */
    public function repeat(): ?EventRepeat
    {
        return EventRepeat::tryFrom((string) $this->validated('repeat'));
    }

    /**
     * Get the last day of a repeating series, in the parish time zone.
     */
    public function repeatUntil(): ?CarbonImmutable
    {
        $until = $this->validated('repeat_until');

        return $until !== null ? CarbonImmutable::parse($until, ParishSetting::current()->timezone) : null;
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'starts_on' => 'start date',
            'start_time' => 'start time',
            'ends_on' => 'end date',
            'end_time' => 'end time',
            'repeat_until' => 'repeat until',
        ];
    }
}
