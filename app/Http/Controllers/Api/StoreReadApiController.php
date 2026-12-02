<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/** Read-only API for the store owned by the authenticated seller. */
class StoreReadApiController extends Controller
{
    private function seller(Request $request)
    {
        $token = $request->user()?->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken && $token->can('store:read'), 403, 'A store read Bearer token is required.');

        $seller = $request->user()->seller;
        abort_unless($seller, 403, 'Only sellers have store data.');

        return $seller;
    }

    public function show(Request $request): JsonResponse
    {
        $seller = $this->seller($request);

        return response()->json(['data' => [
            'name' => $seller->store_name,
            'slug' => $seller->slug,
            'description' => $seller->description,
            'city' => $seller->city,
            'phone' => $seller->phone,
            'rating' => $seller->rating,
            'is_verified' => (bool) $seller->is_verified,
            'is_active' => (bool) $seller->is_active,
        ]]);
    }

    public function products(Request $request): JsonResponse
    {
        $seller = $this->seller($request);
        $query = Product::where('seller_id', $seller->id);

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->string('q').'%');
        }

        $products = $query->latest()->limit(100)->get()->map(fn (Product $product) => [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => (int) $product->price,
            'discount_price' => $product->discount_price !== null ? (int) $product->discount_price : null,
            'stock' => (int) $product->stock,
            'sold' => (int) $product->sold_count,
            'active' => (bool) $product->is_active,
        ]);

        return response()->json(['data' => $products]);
    }

    public function orders(Request $request): JsonResponse
    {
        $seller = $this->seller($request);
        $query = OrderItem::where('seller_id', $seller->id)->with('order:id,order_number,created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $items = $query->latest()->limit(100)->get()->map(fn (OrderItem $item) => [
            'order_number' => $item->order?->order_number,
            'product' => $item->product_name,
            'quantity' => (int) $item->quantity,
            'subtotal' => (int) $item->subtotal,
            'status' => $item->status,
            'ordered_at' => $item->order?->created_at?->toIso8601String(),
        ]);

        return response()->json(['data' => $items]);
    }
}
