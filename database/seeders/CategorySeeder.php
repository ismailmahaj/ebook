<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Fiction', 'slug' => 'fiction', 'description' => 'Livres de fiction'],
            ['name' => 'Non-Fiction', 'slug' => 'non-fiction', 'description' => 'Livres non-fiction'],
            ['name' => 'Science-Fiction', 'slug' => 'science-fiction', 'description' => 'Science-fiction et fantastique'],
            ['name' => 'Romance', 'slug' => 'romance', 'description' => 'Livres romantiques'],
            ['name' => 'Thriller', 'slug' => 'thriller', 'description' => 'Thrillers et suspenses'],
            ['name' => 'Mystère', 'slug' => 'mystere', 'description' => 'Livres de mystère'],
            ['name' => 'Biographie', 'slug' => 'biographie', 'description' => 'Biographies et mémoires'],
            ['name' => 'Histoire', 'slug' => 'histoire', 'description' => 'Livres historiques'],
            ['name' => 'Philosophie', 'slug' => 'philosophie', 'description' => 'Philosophie et pensée'],
            ['name' => 'Développement Personnel', 'slug' => 'developpement-personnel', 'description' => 'Développement personnel et motivation'],
            ['name' => 'Business', 'slug' => 'business', 'description' => 'Business et entrepreneuriat'],
            ['name' => 'Technologie', 'slug' => 'technologie', 'description' => 'Technologie et informatique'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
