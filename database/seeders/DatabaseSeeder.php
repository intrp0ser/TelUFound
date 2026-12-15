<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! config('telufound.seed_demo_data')) {
            $this->command?->warn('Data demo dilewati. Set SEED_DEMO_DATA=true untuk menjalankannya.');

            return;
        }

        $this->call(DemoContentSeeder::class);
    }
}
