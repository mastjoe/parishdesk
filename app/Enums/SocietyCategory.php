<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The kind of group a society is. The Parish Pastoral Council and the
 * finance committee are societies too, in the council and committee
 * categories, so they get a leadership history like any other.
 */
enum SocietyCategory: string
{
    use HasOptions;

    case PiousSociety = 'pious_society';
    case Choir = 'choir';
    case Youth = 'youth';
    case MensOrganisation = 'mens_organisation';
    case WomensOrganisation = 'womens_organisation';
    case LiturgicalMinistry = 'liturgical_ministry';
    case Council = 'council';
    case Committee = 'committee';
    case Other = 'other';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::PiousSociety => 'Pious society',
            self::Choir => 'Choir',
            self::Youth => 'Youth',
            self::MensOrganisation => "Men's organisation",
            self::WomensOrganisation => "Women's organisation",
            self::LiturgicalMinistry => 'Liturgical ministry',
            self::Council => 'Council',
            self::Committee => 'Committee',
            self::Other => 'Other',
        };
    }
}
