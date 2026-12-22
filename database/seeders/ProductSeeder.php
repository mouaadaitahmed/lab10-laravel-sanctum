<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['category' => 'informatique', 'name' => 'Laptop Dell XPS 15', 'slug' => 'laptop-dell-xps-15', 'description' => 'Ordinateur portable 15 pouces', 'price' => 1299.99, 'stock' => 10, 'is_active' => true],
            ['category' => 'informatique', 'name' => 'Souris sans fil', 'slug' => 'souris-sans-fil', 'description' => 'Souris optique sans fil', 'price' => 29.99, 'stock' => 50, 'is_active' => true],
            ['category' => 'informatique', 'name' => 'Clavier mécanique', 'slug' => 'clavier-mecanique', 'description' => 'Clavier mécanique rétroéclairé', 'price' => 89.99, 'stock' => 25, 'is_active' => true],
            ['category' => 'informatique', 'name' => 'Écran 27 pouces', 'slug' => 'ecran-27-pouces', 'description' => 'Écran QHD 27 pouces', 'price' => 349.99, 'stock' => 12, 'is_active' => true],
            ['category' => 'informatique', 'name' => 'Disque SSD 1 To', 'slug' => 'disque-ssd-1-to', 'description' => 'SSD NVMe 1 To', 'price' => 109.99, 'stock' => 40, 'is_active' => true],
            ['category' => 'maison', 'name' => 'Chaise ergonomique', 'slug' => 'chaise-ergonomique', 'description' => 'Chaise de bureau ergonomique', 'price' => 199.99, 'stock' => 15, 'is_active' => true],
            ['category' => 'maison', 'name' => 'Bureau en bois', 'slug' => 'bureau-en-bois', 'description' => 'Bureau en bois massif', 'price' => 299.99, 'stock' => 5, 'is_active' => true],
            ['category' => 'maison', 'name' => 'Lampe de bureau', 'slug' => 'lampe-de-bureau', 'description' => 'Lampe LED réglable', 'price' => 39.99, 'stock' => 30, 'is_active' => true],
            ['category' => 'maison', 'name' => 'Canapé trois places', 'slug' => 'canape-trois-places', 'description' => 'Canapé en tissu gris', 'price' => 699.99, 'stock' => 3, 'is_active' => true],
            ['category' => 'sport', 'name' => 'Ballon de football', 'slug' => 'ballon-de-football', 'description' => 'Ballon taille 5', 'price' => 39.99, 'stock' => 40, 'is_active' => true],
            ['category' => 'sport', 'name' => 'Tapis de yoga', 'slug' => 'tapis-de-yoga', 'description' => 'Tapis antidérapant 6 mm', 'price' => 24.99, 'stock' => 0, 'is_active' => true],
            ['category' => 'sport', 'name' => 'Haltères 10 kg', 'slug' => 'halteres-10-kg', 'description' => 'Paire d\'haltères réglables', 'price' => 79.99, 'stock' => 18, 'is_active' => true],
            ['category' => 'sport', 'name' => 'Vélo de ville', 'slug' => 'velo-de-ville', 'description' => 'Vélo de ville 7 vitesses', 'price' => 449.99, 'stock' => 6, 'is_active' => true],
            ['category' => 'livres', 'name' => 'Laravel en pratique', 'slug' => 'laravel-en-pratique', 'description' => 'Guide pratique du framework Laravel', 'price' => 34.99, 'stock' => 35, 'is_active' => true],
            ['category' => 'livres', 'name' => 'Bases de données relationnelles', 'slug' => 'bases-de-donnees-relationnelles', 'description' => 'Modélisation et langage SQL', 'price' => 42.50, 'stock' => 22, 'is_active' => true],
            ['category' => 'livres', 'name' => 'Roman historique', 'slug' => 'roman-historique', 'description' => 'Roman historique en français', 'price' => 19.99, 'stock' => 60, 'is_active' => true],
            ['category' => 'livres', 'name' => 'Ancien manuel PHP', 'slug' => 'ancien-manuel-php', 'description' => 'Ancienne édition retirée de la vente', 'price' => 14.99, 'stock' => 8, 'is_active' => false],
            ['category' => 'mode', 'name' => 'T-shirt en coton', 'slug' => 't-shirt-en-coton', 'description' => 'T-shirt en coton biologique', 'price' => 24.99, 'stock' => 80, 'is_active' => true],
            ['category' => 'mode', 'name' => 'Jean slim', 'slug' => 'jean-slim', 'description' => 'Jean slim bleu foncé', 'price' => 59.99, 'stock' => 45, 'is_active' => true],
            ['category' => 'mode', 'name' => 'Casquette brodée', 'slug' => 'casquette-brodee', 'description' => 'Casquette ajustable brodée', 'price' => 17.99, 'stock' => 70, 'is_active' => true],
        ];

        $categories = Category::pluck('id', 'slug');

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['slug' => $product['slug']],
                [
                    'category_id' => $categories[$product['category']] ?? null,
                    'name' => $product['name'],
                    'description' => $product['description'],
                    'price' => $product['price'],
                    'stock' => $product['stock'],
                    'is_active' => $product['is_active'],
                ]
            );
        }
    }
}
