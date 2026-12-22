<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryCustomerApiTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(User::ROLE_ADMIN);
    }

    public function test_category_crud_with_products_count(): void
    {
        $response = $this->postJson('/api/categories', [
            'name' => 'Informatique',
            'description' => 'Matériel informatique',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Catégorie créée avec succès')
            ->assertJsonPath('data.slug', 'informatique')
            ->assertJsonPath('data.products_count', 0);

        $categoryId = $response->json('data.id');
        Product::factory()->count(2)->create(['category_id' => $categoryId]);

        $this->getJson('/api/categories?search=informatique')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.products_count', 2);

        $this->getJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('data.products_count', 2);

        $this->putJson("/api/categories/{$categoryId}", [
            'name' => 'Informatique et réseaux',
            'slug' => 'informatique',
            'description' => 'Matériel et réseaux',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Catégorie mise à jour avec succès')
            ->assertJsonPath('data.name', 'Informatique et réseaux');

        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('message', 'Catégorie supprimée avec succès');

        $this->getJson("/api/categories/{$categoryId}")->assertNotFound();
    }

    public function test_category_validation_and_unique_slug(): void
    {
        Category::factory()->create(['slug' => 'sport']);

        $this->postJson('/api/categories', ['name' => 'Sport', 'slug' => 'sport'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug'])
            ->assertJsonPath('errors.slug.0', 'Ce slug est déjà utilisé par une autre catégorie.');

        $this->postJson('/api/categories', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Le nom de la catégorie est requis.');
    }

    public function test_customer_crud_with_orders_count(): void
    {
        $response = $this->postJson('/api/customers', [
            'name' => 'Sara Benali',
            'email' => 'sara.benali@example.com',
            'phone' => '0600000001',
            'address' => 'Marrakech',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Client créé avec succès')
            ->assertJsonPath('data.orders_count', 0);

        $customerId = $response->json('data.id');
        Order::factory()->create(['customer_id' => $customerId]);

        $this->getJson('/api/customers?search=sara')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.orders_count', 1);

        $this->getJson("/api/customers/{$customerId}")
            ->assertOk()
            ->assertJsonPath('data.email', 'sara.benali@example.com')
            ->assertJsonPath('data.orders_count', 1);

        $this->patchJson("/api/customers/{$customerId}", [
            'email' => 'sara.benali@example.com',
            'phone' => '0600000099',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Client mis à jour avec succès')
            ->assertJsonPath('data.phone', '0600000099');

        $this->deleteJson("/api/customers/{$customerId}")
            ->assertOk()
            ->assertJsonPath('message', 'Client supprimé avec succès');

        $this->assertDatabaseMissing('orders', ['customer_id' => $customerId]);
        $this->getJson("/api/customers/{$customerId}")->assertNotFound();
    }

    public function test_customer_validation_and_unique_email(): void
    {
        Customer::factory()->create(['email' => 'client@example.com']);

        $this->postJson('/api/customers', [
            'name' => 'Autre Client',
            'email' => 'client@example.com',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Cette adresse e-mail est déjà utilisée par un autre client.');

        $this->postJson('/api/customers', ['name' => 'Client', 'email' => 'email-invalide'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', "L'adresse e-mail doit être valide.");
    }
}
