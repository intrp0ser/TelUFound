<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'item_id' => Item::factory(),
            'reason' => fake()->randomElement([
                'Informasi tidak sesuai',
                'Foto tidak pantas',
                'Spam atau penipuan',
                'Barang berbahaya',
                'Lainnya',
            ]),
            'details' => fake()->paragraph(2),
            'status' => 'terbuka',
            'handled_by' => null,
            'resolution_note' => null,
        ];
    }

    public function handled(): static
    {
        return $this->state(fn (): array => [
            'status' => 'ditangani',
            'handled_by' => User::factory()->admin(),
            'resolution_note' => 'Laporan sedang ditinjau oleh tim moderasi.',
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => 'selesai',
            'handled_by' => User::factory()->admin(),
            'resolution_note' => 'Laporan ditindaklanjuti dan laporan barang telah diperbaiki.',
        ]);
    }
}
