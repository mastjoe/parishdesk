<?php

namespace App\Enums;

/**
 * Where an announcement stands. It is never stored: it follows from the
 * announcement's publish and expiry times.
 */
enum AnnouncementStatus: string
{
    case Published = 'published';
    case Scheduled = 'scheduled';
    case Draft = 'draft';
    case Expired = 'expired';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Published => 'Published',
            self::Scheduled => 'Scheduled',
            self::Draft => 'Draft',
            self::Expired => 'Expired',
        };
    }
}
