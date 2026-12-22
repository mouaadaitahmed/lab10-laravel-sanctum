<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAuthorizationTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_order_creation_sets_owner_and_user_sees_only_own_orders(): void
    {
        $owner = $this->actingAsRole(User::ROLE_USER);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 25, 'stock' => 5, 'is_active' => true]);

        $created = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.total', 50);

        $other = $this->makeUser(User::ROLE_USER);
        Order::factory()->create(['customer_id' => $customer->id, 'user_id' => $other->id]);

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $created->json('data.id'));

        $this->getJson("/api/orders/{$created->json('data.id')}")->assertOk();
    }

    public function test_non_owner_cannot_show_order_but_admin_sees_all(): void
    {
        $owner = $this->makeUser(User::ROLE_USER);
        $customer = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id, 'user_id' => $owner->id]);
        Order::factory()->create(['customer_id' => $customer->id, 'user_id' => null]);

        $this->actingAsRole(User::ROLE_USER);
        $this->getJson("/api/orders/{$order->id}")
            ->assertForbidden()
            ->assertExactJson(['success' => false, 'message' => 'Accès interdit']);
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAsRole(User::ROLE_ADMIN);
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/orders/{$order->id}")->assertOk();
    }

    public function test_missing_order_abilities_are_forbidden(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'is_active' => true]);

        $this->actingAsRole(User::ROLE_USER, ['order:view']);
        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertForbidden();

        $this->actingAsRole(User::ROLE_USER, ['order:create']);
        $this->getJson('/api/orders')->assertForbidden();
    }

    public function test_guest_cannot_access_orders(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->postJson('/api/orders', [])->assertUnauthorized();
    }
}
