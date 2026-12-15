<?php

/** TelUFound - Supported report categories. */

namespace App\Enums;

enum Category: string
{
    case WalletBag = 'dompet_tas';
    case IdentityCard = 'kartu_identitas';
    case Electronics = 'elektronik';
    case Keys = 'kunci';
    case Clothing = 'pakaian';
    case BooksStationery = 'buku_alat_tulis';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::WalletBag => __('Dompet/Tas'),
            self::IdentityCard => __('Kartu Identitas'),
            self::Electronics => __('Elektronik'),
            self::Keys => __('Kunci'),
            self::Clothing => __('Pakaian'),
            self::BooksStationery => __('Buku/Alat Tulis'),
            self::Other => __('Lainnya'),
        };
    }
}
