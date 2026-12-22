<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Informatique', 'slug' => 'informatique', 'description' => 'Ordinateurs, périphériques et accessoires'],
            ['name' => 'Maison', 'slug' => 'maison', 'description' => 'Mobilier et équipement pour la maison'],
            ['name' => 'Sport', 'slug' => 'sport', 'description' => 'Articles et accessoires de sport'],
            ['name' => 'Livres', 'slug' => 'livres', 'description' => 'Livres techniques et romans'],
            ['name' => 'Mode', 'slug' => 'mode', 'description' => 'Vêtements et accessoires de mode'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'description' => $category['description']]
            );
        }
    }
}
