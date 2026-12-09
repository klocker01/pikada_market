<?php

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
| Every route in this file automatically gets the "/api" prefix
| (set up in bootstrap/app.php). This file plays the role of Django's urls.py:
| it maps "HTTP method + URL" to the controller that handles it.
*/

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartQuoteController;
use App\Http\Controllers\Api\CatalogFilterController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\CoverController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PingController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SearchSuggestionController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);   // API + database (used by the frontend)
Route::get('/ping', PingController::class);       // API only, no database (Render health check, keep-alive)

// Generated product pictures. {product:slug} = find the Product by its slug column.
Route::get('/covers/{product:slug}.svg', CoverController::class);

// Homepage: the layout, then one data source per block.
Route::get('/home', [HomeController::class, 'layout']);
Route::get('/home/blocks/{key}', [HomeController::class, 'block'])->where('key', '[a-z-]+');

// Store: product list (search, filters, sorting, paging) and product page.
Route::get('/catalog/filters', CatalogFilterController::class);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/search/suggest', SearchSuggestionController::class);

// Accounts. Login and registration are rate-limited (see AppServiceProvider).
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // "auth:sanctum" = only for requests with a valid Bearer token, else 401.
    // Django equivalent: permission_classes = [IsAuthenticated]
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Cart, checkout and orders.
Route::post('/cart/quote', CartQuoteController::class);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/checkout', CheckoutController::class)->middleware('throttle:checkout');
    Route::get('/orders', [OrderController::class, 'index']);
    // whereNumber: "/orders/abc" is a 404, not a database error.
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
});
