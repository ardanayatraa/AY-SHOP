<?php

use App\Http\Controllers\Api\AccountApiController;
use App\Http\Controllers\Api\StoreReadApiController;
use App\Http\Controllers\Api\StoreWriteApiController;
use Illuminate\Support\Facades\Route;

// Read-only API for signed-in users (the MCP Hub embedded chat signs in here).
Route::post('/login', [AccountApiController::class, 'login'])->middleware('throttle:20,1');

Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('/me', [AccountApiController::class, 'me']);
    Route::get('/my/orders', [AccountApiController::class, 'myOrders']);
    Route::get('/seller/products', [AccountApiController::class, 'sellerProducts']);
    Route::get('/seller/orders', [AccountApiController::class, 'sellerOrders']);
    Route::get('/products/search', [AccountApiController::class, 'searchProducts']);
});

// Seller store data is available only to a dedicated read-scoped Bearer token.
Route::middleware(['auth:sanctum', 'throttle:120,1'])->prefix('store')->group(function () {
    Route::get('/', [StoreReadApiController::class, 'show']);
    Route::get('/products', [StoreReadApiController::class, 'products']);
    Route::get('/orders', [StoreReadApiController::class, 'orders']);
    // Only sellers' chat holds a store:write token, and the Hub asks the seller to confirm each change first.
    Route::patch('/products/{product}', [StoreWriteApiController::class, 'updateProduct'])->middleware('throttle:30,1');
    Route::delete('/products/{product}', [StoreWriteApiController::class, 'deleteProduct'])->middleware('throttle:30,1');
});
