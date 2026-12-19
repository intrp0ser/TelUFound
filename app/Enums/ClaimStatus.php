<?php

/** TelUFound - Lifecycle state of an ownership claim. */

namespace App\Enums;

enum ClaimStatus: string
{
    case Pending = 'menunggu';
    case Accepted = 'diterima';
    case Rejected = 'ditolak';
    case Cancelled = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
