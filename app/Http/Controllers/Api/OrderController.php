<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $sortBy = in_array($request->query('sort_by'), ['total', 'ordered_at', 'created_at'], true)
            ? $request->query('sort_by')
            : 'ordered_at';
        $sortOrder = strtolower((string) $request->query('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));

        $orders = Order::query()
            ->with(['customer', 'items.product'])
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->filled('customer_id'), fn ($query) => $query->where('customer_id', $request->query('customer_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderBy($sortBy, $sortOrder)
            ->paginate($perPage)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $quantities = collect($validated['items'])
            ->groupBy('product_id')
            ->map(fn ($items) => collect($items)->sum('quantity'));

        $userId = $request->user()->id;

        $order = DB::transaction(function () use ($validated, $quantities, $userId) {
            $products = Product::query()
                ->whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => ["Le produit « {$product->name} » n'est pas disponible."],
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => ["Stock insuffisant pour le produit « {$product->name} » : {$product->stock} disponible(s), {$quantity} demandé(s)."],
                    ]);
                }
            }

            $order = Order::create([
                'customer_id' => $validated['customer_id'],
                'user_id' => $userId,
                'status' => 'pending',
                'total' => 0,
                'ordered_at' => now(),
            ]);

            $total = 0;

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $price = (float) $product->price;
                $total += $price * $quantity;

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $price,
                ]);

                $product->decrement('stock', $quantity);
            }

            $order->update(['total' => round($total, 2)]);

            return $order;
        });

        $order->load(['customer', 'items.product']);

        return response()->json([
            'message' => 'Commande créée avec succès',
            'data' => new OrderResource($order),
        ], 201);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        if (! $request->user()->isAdmin() && $order->user_id !== $request->user()->id) {
            throw new AuthorizationException;
        }

        return new OrderResource($order->load(['customer', 'items.product']));
    }
}
