<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * How much an announcement should stand out.
 */
enum AnnouncementPriority: string
{
    use HasOptions;

    case Normal = 'normal';
    case Important = 'important';
    case Urgent = 'urgent';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Important => 'Important',
            self::Urgent => 'Urgent',
        };
    }
}
