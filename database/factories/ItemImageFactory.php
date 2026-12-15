<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\ItemImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ItemImage>
 */
class ItemImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = (string) Str::uuid();

        return [
            'item_id' => Item::factory(),
            'public_path' => "items/public/{$uuid}.webp",
            'thumbnail_path' => "items/thumbnails/{$uuid}.webp",
            'perceptual_hash' => fake()->regexify('[0-9a-f]{16}'),
            'color_histogram' => array_fill(0, 72, round(1 / 72, 6)),
            'redactions' => [],
            'original_bytes' => fake()->numberBetween(900_000, 4_500_000),
            'processed_bytes' => fake()->numberBetween(120_000, 480_000),
            'width' => 1280,
            'height' => 960,
        ];
    }
}
