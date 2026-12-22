<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(User::ROLE_ADMIN);
    }

    public function test_order_creation_updates_stock_total_and_items(): void
    {
        $customer = Customer::factory()->create();
        $keyboard = Product::factory()->create(['price' => 89.99, 'stock' => 10, 'is_active' => true]);
        $mouse = Product::factory()->create(['price' => 29.99, 'stock' => 5, 'is_active' => true]);

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $keyboard->id, 'quantity' => 1],
                ['product_id' => $mouse->id, 'quantity' => 2],
                ['product_id' => $mouse->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Commande créée avec succès')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.total', 179.96);

        $this->assertSame(9, $keyboard->fresh()->stock);
        $this->assertSame(2, $mouse->fresh()->stock);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $mouse->id,
            'quantity' => 3,
            'price' => 29.99,
        ]);
    }

    public function test_order_with_insufficient_stock_is_rolled_back(): void
    {
        $customer = Customer::factory()->create();
        $available = Product::factory()->create(['stock' => 10, 'is_active' => true]);
        $scarce = Product::factory()->create(['name' => 'Produit rare', 'stock' => 1, 'is_active' => true]);

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $available->id, 'quantity' => 2],
                ['product_id' => $scarce->id, 'quantity' => 3],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->assertSame(10, $available->fresh()->stock);
        $this->assertSame(1, $scarce->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_order_with_inactive_product_is_rejected(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->inactive()->create(['stock' => 10]);

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_order_validation_errors_are_in_french(): void
    {
        $this->postJson('/api/orders', [
            'customer_id' => 999,
            'items' => [
                ['product_id' => 999, 'quantity' => 0],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_id', 'items.0.product_id', 'items.0.quantity'])
            ->assertJsonPath('errors.customer_id.0', 'Le client sélectionné est invalide.')
            ->assertJsonPath('errors', fn ($errors) => ($errors['items.0.quantity'][0] ?? null) === 'La quantité doit être au moins égale à 1.');
    }

    public function test_order_list_show_filters_and_relations(): void
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 50, 'stock' => 10]);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'confirmed',
            'total' => 100,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 50,
        ]);
        Order::factory()->create([
            'customer_id' => $otherCustomer->id,
            'status' => 'pending',
        ]);

        $this->getJson("/api/orders?customer_id={$customer->id}&status=confirmed")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.id', $customer->id)
            ->assertJsonPath('data.0.items.0.product.id', $product->id)
            ->assertJsonPath('data.0.items.0.subtotal', 100);

        $this->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->assertTrue($customer->orders->contains($order));
        $this->assertTrue($order->products->contains($product));
        $this->assertSame(2, $order->products->first()->pivot->quantity);
        $this->assertTrue($product->orders->contains($order));
        $this->getJson('/api/orders/999')->assertNotFound();
    }
}
