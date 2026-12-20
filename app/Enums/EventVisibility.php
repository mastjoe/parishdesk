<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Who can see an event: anyone, or only parishioners in the portal.
 */
enum EventVisibility: string
{
    use HasOptions;

    case Public = 'public';
    case Members = 'members';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Public => 'Everyone',
            self::Members => 'Members only',
        };
    }
}
