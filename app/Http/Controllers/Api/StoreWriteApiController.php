<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Changes the store assistant may make to a seller's own products: edit them or delete them.
 * It needs a token with the store:write ability, which only sellers' chat receives, and the Hub asks the
 * seller to confirm each change before it is sent here.
 */
class StoreWriteApiController extends Controller
{
    /** Edit one of the seller's products. Only the fields sent change; the slug (its link) stays the same. */
    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        $this->ownProduct($request, $product);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:3', 'max:160'],
            'description' => ['sometimes', 'string', 'max:3000'],
            'price' => ['sometimes', 'integer', 'min:1000', 'max:1000000000'],
            // 0 or null removes the discount.
            'discount_price' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000000'],
            'stock' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'material' => ['sometimes', 'nullable', 'string', 'max:120'],
            'active' => ['sometimes', 'boolean'],
            'featured' => ['sometimes', 'boolean'],
        ]);
        abort_if($data === [], 422, 'Send at least one field to change.');

        $price = $data['price'] ?? $product->price;
        $discount = array_key_exists('discount_price', $data) ? ($data['discount_price'] ?: null) : $product->discount_price;
        if ($discount !== null && $discount >= $price) {
            throw ValidationException::withMessages(['discount_price' => 'The discount price must be lower than the price.']);
        }

        $map = ['name' => 'name', 'description' => 'description', 'price' => 'price', 'stock' => 'stock',
            'material' => 'material', 'active' => 'is_active', 'featured' => 'is_featured'];
        foreach ($map as $field => $column) {
            if (array_key_exists($field, $data)) {
                $product->{$column} = $data[$field];
            }
        }
        $product->discount_price = $discount;
        $product->save();

        return response()->json(['data' => $this->view($product)]);
    }

    /** Delete one of the seller's products. Past orders keep the product's name and price. */
    public function deleteProduct(Request $request, Product $product): JsonResponse
    {
        $this->ownProduct($request, $product);

        $view = $this->view($product);
        if ($product->image && str_starts_with($product->image, 'storage/')) {
            Storage::disk('public')->delete(str_replace('storage/', '', $product->image));
        }
        $product->delete();

        return response()->json(['data' => [...$view, 'deleted' => true]]);
    }

    private function ownProduct(Request $request, Product $product): void
    {
        $token = $request->user()?->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken && $token->can('store:write'), 403, 'A store write Bearer token is required.');

        $seller = $request->user()->seller;
        abort_unless($seller && $product->seller_id === $seller->id, 404, 'Product not found in your store.');
    }

    private function view(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (int) $product->price,
            'discount_price' => $product->discount_price !== null ? (int) $product->discount_price : null,
            'stock' => (int) $product->stock,
            'material' => $product->material,
            'active' => (bool) $product->is_active,
            'featured' => (bool) $product->is_featured,
        ];
    }
}
