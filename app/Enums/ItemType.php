<?php

/** TelUFound - Type of a lost and found report. */

namespace App\Enums;

enum ItemType: string
{
    case Lost = 'hilang';
    case Found = 'temuan';

    public function label(): string
    {
        return $this === self::Lost ? __('Hilang') : __('Temuan');
    }

    public function opposite(): self
    {
        return $this === self::Lost ? self::Found : self::Lost;
    }
}
