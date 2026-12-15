<?php

namespace Database\Factories;

use App\Enums\Category;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(ItemType::cases());

        return [
            'user_id' => User::factory(),
            'type' => $type,
            'status' => ItemStatus::Active,
            'category' => fake()->randomElement(Category::cases()),
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(3),
            'primary_color' => fake()->randomElement(['Hitam', 'Putih', 'Abu-abu', 'Biru', 'Merah', 'Hijau', 'Cokelat']),
            'location' => fake()->randomElement(config('telufound.locations')),
            'location_detail' => fake()->boolean(40) ? fake()->sentence(4) : null,
            'occurred_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'storage_location' => $type === ItemType::Found ? fake()->sentence(6) : null,
            'is_hidden' => false,
            'closed_at' => null,
        ];
    }

    public function lost(): static
    {
        return $this->state(fn (): array => [
            'type' => ItemType::Lost,
            'storage_location' => null,
        ]);
    }

    public function found(): static
    {
        return $this->state(fn (): array => [
            'type' => ItemType::Found,
            'storage_location' => fake()->sentence(6),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => ItemStatus::Completed,
            'closed_at' => now(),
        ]);
    }
}
