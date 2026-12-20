<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Carbon\CarbonImmutable;

/**
 * How often a new event repeats. Each repeat becomes its own event, so one
 * occurrence can be changed without touching the others.
 */
enum EventRepeat: string
{
    use HasOptions;

    case Weekly = 'weekly';
    case Fortnightly = 'fortnightly';
    case Monthly = 'monthly';

    /**
     * The most events one series may create.
     */
    public const int MAX_OCCURRENCES = 60;

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'Every week',
            self::Fortnightly => 'Every two weeks',
            self::Monthly => 'Every month',
        };
    }

    /**
     * Get the start of the given occurrence, counting the first as 0. A
     * monthly event on the 31st falls on the last day of shorter months.
     */
    public function occurrence(CarbonImmutable $first, int $index): CarbonImmutable
    {
        return match ($this) {
            self::Weekly => $first->addWeeks($index),
            self::Fortnightly => $first->addWeeks($index * 2),
            self::Monthly => $first->addMonthsNoOverflow($index),
        };
    }
}
