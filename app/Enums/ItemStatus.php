<?php

/** TelUFound - Lifecycle state of a report. */

namespace App\Enums;

enum ItemStatus: string
{
    case Active = 'aktif';
    case Completed = 'selesai';
    case Closed = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Aktif'),
            self::Completed => __('Selesai'),
            self::Closed => __('Ditutup'),
        };
    }
}
