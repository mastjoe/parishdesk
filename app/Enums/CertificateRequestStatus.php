<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a certificate request stands: waiting for the office, ready to
 * collect, collected, or closed without a certificate.
 */
enum CertificateRequestStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Ready = 'ready';
    case Collected = 'collected';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    /**
     * Get the human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting',
            self::Ready => 'Ready to collect',
            self::Collected => 'Collected',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Whether the office still has something to do for the request.
     */
    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Ready;
    }

    /**
     * Get the statuses the office still has something to do for.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Ready];
    }
}
