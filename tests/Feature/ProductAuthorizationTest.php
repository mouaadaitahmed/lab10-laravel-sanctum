<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ProductAuthorizationTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_product_and_category_reads_are_public(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->getJson('/api/products')->assertOk();
        $this->getJson("/api/products/{$product->id}")->assertOk();
        $this->getJson('/api/categories')->assertOk();
        $this->getJson("/api/categories/{$category->id}")->assertOk();
    }

    public function test_guest_cannot_create_product_category_or_read_customers(): void
    {
        $this->postJson('/api/products', ['name' => 'Produit', 'price' => 10, 'stock' => 1])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Non authentifié');

        $this->postJson('/api/categories', ['name' => 'Catégorie'])
            ->assertUnauthorized();

        $this->getJson('/api/customers')->assertUnauthorized();
    }

    public function test_user_can_create_but_cannot_update_or_delete_product_and_category(): void
    {
        $this->actingAsRole(User::ROLE_USER);
        $category = Category::factory()->create();

        $created = $this->postJson('/api/products', [
            'name' => 'Produit utilisateur',
            'price' => 49.99,
            'stock' => 3,
            'category_id' => $category->id,
        ])->assertCreated();

        $productId = $created->json('data.id');

        $this->putJson("/api/products/{$productId}", ['name' => 'Modifié'])
            ->assertForbidden()
            ->assertExactJson(['success' => false, 'message' => 'Accès interdit']);
        $this->deleteJson("/api/products/{$productId}")->assertForbidden();

        $newCategory = $this->postJson('/api/categories', ['name' => 'Nouvelle catégorie'])
            ->assertCreated();
        $categoryId = $newCategory->json('data.id');

        $this->patchJson("/api/categories/{$categoryId}", ['name' => 'Autre nom'])
            ->assertForbidden();
        $this->deleteJson("/api/categories/{$categoryId}")->assertForbidden();
    }

    public function test_admin_can_update_and_delete_product_and_category(): void
    {
        $this->actingAsRole(User::ROLE_ADMIN);
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->putJson("/api/products/{$product->id}", ['name' => 'Produit admin'])
            ->assertOk()->assertJsonPath('data.name', 'Produit admin');
        $this->deleteJson("/api/products/{$product->id}")->assertOk();

        $this->patchJson("/api/categories/{$category->id}", ['name' => 'Catégorie admin'])
            ->assertOk()->assertJsonPath('data.name', 'Catégorie admin');
        $this->deleteJson("/api/categories/{$category->id}")->assertOk();
    }

    public function test_customer_update_and_delete_require_admin(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAsRole(User::ROLE_USER);
        $this->getJson('/api/customers')->assertOk();
        $this->patchJson("/api/customers/{$customer->id}", ['phone' => '0600000000'])
            ->assertForbidden();
        $this->deleteJson("/api/customers/{$customer->id}")->assertForbidden();

        $this->actingAsRole(User::ROLE_ADMIN);
        $this->patchJson("/api/customers/{$customer->id}", ['phone' => '0600000000'])
            ->assertOk()->assertJsonPath('data.phone', '0600000000');
        $this->deleteJson("/api/customers/{$customer->id}")->assertOk();
    }

    public function test_missing_product_create_ability_is_forbidden(): void
    {
        $this->actingAsRole(User::ROLE_USER, ['order:view']);

        $this->postJson('/api/products', ['name' => 'Produit', 'price' => 10, 'stock' => 1])
            ->assertForbidden()
            ->assertJsonPath('message', 'Accès interdit');
    }

    public function test_gates_and_product_policy(): void
    {
        $user = $this->makeUser(User::ROLE_USER);
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $product = Product::factory()->create();

        $this->assertFalse(Gate::forUser($user)->allows('manage-products'));
        $this->assertFalse(Gate::forUser($user)->allows('manage-users'));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-products'));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-users'));

        $this->assertTrue($user->can('viewAny', Product::class));
        $this->assertTrue($user->can('create', Product::class));
        $this->assertFalse($user->can('update', $product));
        $this->assertFalse($user->can('delete', $product));
        $this->assertTrue($admin->can('update', $product));
        $this->assertTrue($admin->can('delete', $product));
    }
}
