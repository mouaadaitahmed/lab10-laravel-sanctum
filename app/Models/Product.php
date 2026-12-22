<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items')
            ->withPivot('quantity', 'price')
            ->withTimestamps();
    }

    public function scopeActive(Builder $query, bool $active = true): Builder
    {
        return $query->where('is_active', $active);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    public function scopePriceBetween(Builder $query, $minPrice = null, $maxPrice = null): Builder
    {
        return $query
            ->when($minPrice !== null && $minPrice !== '', fn (Builder $query) => $query->where('price', '>=', $minPrice))
            ->when($maxPrice !== null && $maxPrice !== '', fn (Builder $query) => $query->where('price', '<=', $maxPrice));
    }

    public function scopeInCategory(Builder $query, $categoryId = null): Builder
    {
        return $query->when(
            $categoryId !== null && $categoryId !== '',
            fn (Builder $query) => $query->where('category_id', $categoryId)
        );
    }

    public function scopeInStock(Builder $query, bool $inStock = true): Builder
    {
        return $inStock
            ? $query->where('stock', '>', 0)
            : $query->where('stock', 0);
    }
}
