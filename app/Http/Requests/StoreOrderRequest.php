<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Le client est requis.',
            'customer_id.exists' => 'Le client sélectionné est invalide.',
            'items.required' => 'La commande doit contenir au moins un produit.',
            'items.array' => 'Les produits de la commande doivent être un tableau.',
            'items.min' => 'La commande doit contenir au moins un produit.',
            'items.*.product_id.required' => 'Le produit est requis pour chaque ligne de commande.',
            'items.*.product_id.exists' => 'Un des produits sélectionnés est invalide.',
            'items.*.quantity.required' => 'La quantité est requise pour chaque ligne de commande.',
            'items.*.quantity.integer' => 'La quantité doit être un nombre entier.',
            'items.*.quantity.min' => 'La quantité doit être au moins égale à 1.',
        ];
    }
}
