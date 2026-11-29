<?php

namespace App\Support\Events;

use App\Models\ParishSetting;
use Carbon\CarbonImmutable;

/**
 * The month a calendar shows, read from a "YYYY-MM" query value, and the
 * whole weeks its grid covers, Sunday to Saturday, in the parish time zone.
 */
final readonly class CalendarMonth
{
    private function __construct(
        public CarbonImmutable $month,
    ) {}

    /**
     * Read the month, falling back to the current one in the parish.
     */
    public static function from(?string $value): self
    {
        $timezone = ParishSetting::current()->timezone;

        $month = is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $value, $timezone)
            : null;

        return new self(($month ?: CarbonImmutable::now($timezone))->startOfMonth());
    }

    /**
     * Read a "YYYY-MM-DD" day from a query value, such as the day a new
     * event is added on, or null when it is not one.
     */
    public static function day(?string $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        // A day that does not exist, like 31 February, rolls over and reads back differently.
        return CarbonImmutable::createFromFormat('!Y-m-d', $value)?->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * Get the first moment the grid shows: the Sunday on or before the 1st.
     */
    public function gridStart(): CarbonImmutable
    {
        return $this->month->startOfWeek(CarbonImmutable::SUNDAY);
    }

    /**
     * Get the moment after the grid ends: the Sunday after the last week.
     */
    public function gridEnd(): CarbonImmutable
    {
        return $this->month->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY)->addSecond()->startOfDay();
    }

    /**
     * Describe the month for the calendar header and its navigation.
     *
     * @return array{value: string, label: string, previous: string, next: string, gridStart: string, gridEnd: string, today: string}
     */
    public function toArray(): array
    {
        return [
            'value' => $this->month->format('Y-m'),
            'label' => $this->month->format('F Y'),
            'previous' => $this->month->subMonth()->format('Y-m'),
            'next' => $this->month->addMonth()->format('Y-m'),
            'gridStart' => $this->gridStart()->toDateString(),
            'gridEnd' => $this->gridEnd()->subDay()->toDateString(),
            'today' => ParishSetting::today()->toDateString(),
        ];
    }
}
