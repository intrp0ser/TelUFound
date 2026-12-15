<?php

/** TelUFound - Maps legacy demo locations to the current campus building names. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<string, string> */
    private array $map = [
        'Gedung A' => 'Gedung Bangkit',
        'Gedung B' => 'Gedung Lingian',
        'Gedung C' => 'Gedung Kultubai Utara',
        'Gedung D' => 'Gedung Panambulai',
        'Gedung E' => 'Gedung Karang',
        'Gedung F' => 'Gedung Sebatik',
        'Gedung G' => 'Gedung Selaru',
        'Gedung H' => 'Gedung Kawalusu',
        'Gedung I' => 'Gedung Intata',
        'Gedung K' => 'Gedung Miossu',
        'Gedung L' => 'Gedung Maratua',
        'Gedung M' => 'Gedung Marore',
        'Gedung N' => 'Gedung Manterawu',
        'Gedung P' => 'Gedung Mangudu',
        'Gedung Q' => 'Gedung Barung',
        'Perpustakaan' => 'Telkom University Landmark Tower (TULT)',
        'Student Center' => 'Gedung Alor',
        'Masjid Syamsul Ulum' => 'Gedung Panehan',
        'Lapangan' => 'Gedung Tokong Nanas (KU3)',
        'Parkiran' => 'Gedung Batek (Bandung Techno Park / TP1)',
        'Kantin' => 'Gedung Lingian',
        'Area Lain Kampus' => 'Gedung Alor',
    ];

    public function up(): void
    {
        foreach ($this->map as $old => $new) {
            DB::table('items')->where('location', $old)->update(['location' => $new]);
        }
    }

    public function down(): void
    {
        $reverse = [];

        foreach ($this->map as $old => $new) {
            $reverse[$new] ??= $old;
        }

        foreach ($reverse as $new => $old) {
            DB::table('items')->where('location', $new)->update(['location' => $old]);
        }
    }
};
