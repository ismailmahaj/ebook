<?php

namespace Database\Seeders;

use App\Models\User;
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
        // Seed categories first (required for ebooks)
        $this->call([
            CategorySeeder::class,
        ]);

        // Seed ebooks
        $this->call([
            EbookSeeder::class,
        ]);
    }
}
