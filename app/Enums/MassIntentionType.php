<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * What a Mass is offered for.
 */
enum MassIntentionType: string
{
    use HasOptions;

    case Thanksgiving = 'thanksgiving';
    case ReposeOfSoul = 'repose_of_soul';
    case SpecialIntention = 'special_intention';
    case Birthday = 'birthday';
    case Anniversary = 'anniversary';
    case Healing = 'healing';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Thanksgiving => 'Thanksgiving',
            self::ReposeOfSoul => 'Repose of the soul',
            self::SpecialIntention => 'Special intention',
            self::Birthday => 'Birthday',
            self::Anniversary => 'Anniversary',
            self::Healing => 'Healing',
        };
    }
}
