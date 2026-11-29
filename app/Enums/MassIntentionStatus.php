<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a Mass intention stands. A member's booking waits as requested
 * until the office schedules it; the office's own bookings start scheduled.
 */
enum MassIntentionStatus: string
{
    use HasOptions;

    case Requested = 'requested';
    case Scheduled = 'scheduled';
    case Offered = 'offered';
    case Cancelled = 'cancelled';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Requested',
            self::Scheduled => 'Scheduled',
            self::Offered => 'Offered',
            self::Cancelled => 'Cancelled',
        };
    }
}
