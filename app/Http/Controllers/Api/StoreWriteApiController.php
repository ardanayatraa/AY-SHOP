<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * The one change the store assistant may make: a seller's own product stock and visibility.
 * It needs a token with the store:write ability, which only the seller's admin assistant receives.
 */
class StoreWriteApiController extends Controller
{
    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken && $token->can('store:write'), 403, 'A store write Bearer token is required.');

        $seller = $request->user()->seller;
        abort_unless($seller && $product->seller_id === $seller->id, 404, 'Product not found in your store.');

        $data = $request->validate([
            'stock' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'active' => ['sometimes', 'boolean'],
        ]);
        abort_if($data === [], 422, 'Send stock or active.');

        if (array_key_exists('stock', $data)) {
            $product->stock = $data['stock'];
        }
        if (array_key_exists('active', $data)) {
            $product->is_active = $data['active'];
        }
        $product->save();

        return response()->json(['data' => [
            'id' => $product->id,
            'name' => $product->name,
            'stock' => (int) $product->stock,
            'active' => (bool) $product->is_active,
        ]]);
    }
}
