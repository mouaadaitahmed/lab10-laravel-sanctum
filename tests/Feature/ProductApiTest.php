<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(User::ROLE_ADMIN);
    }

    public function test_product_list_is_paginated_with_category(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(3)->create(['category_id' => $category->id]);

        $this->getJson('/api/products?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.category.id', $category->id);
    }

    public function test_product_filters_search_sort_and_scopes(): void
    {
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Laptop Pro',
            'slug' => 'laptop-pro',
            'price' => 1200,
            'stock' => 5,
            'is_active' => true,
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Laptop Basic',
            'slug' => 'laptop-basic',
            'price' => 500,
            'stock' => 0,
            'is_active' => true,
        ]);
        Product::factory()->create([
            'category_id' => $otherCategory->id,
            'name' => 'Laptop Archive',
            'slug' => 'laptop-archive',
            'price' => 700,
            'stock' => 4,
            'is_active' => false,
        ]);

        $this->getJson("/api/products?search=laptop&category_id={$category->id}&min_price=1000&max_price=1500&in_stock=1&active=1&sort_by=price&sort_order=asc")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'laptop-pro');

        $this->assertSame(1, Product::active(false)->search('archive')->count());
        $this->assertSame(0, Product::active()->inCategory($otherCategory->id)->count());
        $this->assertSame(1, Product::priceBetween(1000, 1500)->inStock()->count());
        $this->assertSame(1, Product::inStock(false)->count());
    }

    public function test_product_can_be_created_with_automatic_slug(): void
    {
        $category = Category::factory()->create();

        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'Écran 27 pouces',
            'description' => 'Écran QHD',
            'price' => 349.99,
            'stock' => 12,
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Produit créé avec succès')
            ->assertJsonPath('data.slug', 'ecran-27-pouces')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('products', ['slug' => 'ecran-27-pouces']);
    }

    public function test_product_creation_validation_errors_are_in_french(): void
    {
        $this->postJson('/api/products', [
            'slug' => 'Slug Invalide',
            'price' => -10,
            'stock' => -1,
            'category_id' => 999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'slug', 'price', 'stock', 'category_id'])
            ->assertJsonPath('errors.name.0', 'Le nom du produit est requis.')
            ->assertJsonPath('errors.price.0', 'Le prix ne peut pas être négatif.');
    }

    public function test_product_show_update_delete_and_not_found(): void
    {
        $product = Product::factory()->create(['slug' => 'produit-test']);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);

        $this->putJson("/api/products/{$product->id}", [
            'name' => 'Produit modifié',
            'slug' => 'produit-test',
            'price' => 99.99,
            'stock' => 7,
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Produit mis à jour avec succès')
            ->assertJsonPath('data.name', 'Produit modifié')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Produit supprimé avec succès');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->getJson('/api/products/999')->assertNotFound();
    }

    public function test_deleting_category_cascades_to_products(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->deleteJson("/api/categories/{$category->id}")->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
