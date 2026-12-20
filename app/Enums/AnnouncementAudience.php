<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Who an announcement is for.
 */
enum AnnouncementAudience: string
{
    use HasOptions;

    case Everyone = 'everyone';
    case Society = 'society';
    case Community = 'community';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Everyone => 'All members',
            self::Society => 'One society',
            self::Community => 'One community',
        };
    }
}
