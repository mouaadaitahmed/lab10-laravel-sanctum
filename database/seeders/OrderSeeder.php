<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::exists()) {
            return;
        }

        $orders = [
            [
                'customer' => 'sara.benali@example.com',
                'status' => 'confirmed',
                'days_ago' => 4,
                'items' => [
                    ['slug' => 'souris-sans-fil', 'quantity' => 2],
                    ['slug' => 'clavier-mecanique', 'quantity' => 1],
                ],
            ],
            [
                'customer' => 'youssef.elamrani@example.com',
                'status' => 'shipped',
                'days_ago' => 3,
                'items' => [
                    ['slug' => 'chaise-ergonomique', 'quantity' => 1],
                    ['slug' => 'lampe-de-bureau', 'quantity' => 1],
                ],
            ],
            [
                'customer' => 'lina.haddad@example.com',
                'status' => 'delivered',
                'days_ago' => 7,
                'items' => [
                    ['slug' => 'laravel-en-pratique', 'quantity' => 1],
                    ['slug' => 'bases-de-donnees-relationnelles', 'quantity' => 1],
                ],
            ],
            [
                'customer' => 'omar.chraibi@example.com',
                'status' => 'pending',
                'days_ago' => 1,
                'items' => [
                    ['slug' => 'ballon-de-football', 'quantity' => 3],
                ],
            ],
            [
                'customer' => 'nadia.berrada@example.com',
                'status' => 'confirmed',
                'days_ago' => 2,
                'items' => [
                    ['slug' => 't-shirt-en-coton', 'quantity' => 2],
                    ['slug' => 'casquette-brodee', 'quantity' => 1],
                ],
            ],
        ];

        $owners = [
            User::where('email', 'user@example.com')->first(),
            User::where('email', 'admin@example.com')->first(),
        ];

        DB::transaction(function () use ($orders, $owners) {
            foreach ($orders as $index => $orderData) {
                $customer = Customer::where('email', $orderData['customer'])->firstOrFail();

                $order = Order::create([
                    'customer_id' => $customer->id,
                    'user_id' => $owners[$index % 2]?->id,
                    'status' => $orderData['status'],
                    'total' => 0,
                    'ordered_at' => now()->subDays($orderData['days_ago']),
                ]);

                $total = 0;

                foreach ($orderData['items'] as $item) {
                    $product = Product::where('slug', $item['slug'])->lockForUpdate()->firstOrFail();
                    $price = (float) $product->price;
                    $total += $price * $item['quantity'];

                    $order->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'price' => $price,
                    ]);

                    $product->decrement('stock', $item['quantity']);
                }

                $order->update(['total' => round($total, 2)]);
            }
        });
    }
}
