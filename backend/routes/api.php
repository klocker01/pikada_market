<?php

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
| Every route in this file automatically gets the "/api" prefix
| (set up in bootstrap/app.php). This file plays the role of Django's urls.py:
| it maps "HTTP method + URL" to the controller that handles it.
*/

use App\Http\Controllers\Api\CatalogFilterController;
use App\Http\Controllers\Api\CoverController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SearchSuggestionController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

// Generated product pictures. {product:slug} = find the Product by its slug column.
Route::get('/covers/{product:slug}.svg', CoverController::class);

// Store: product list (search, filters, sorting, paging) and product page.
Route::get('/catalog/filters', CatalogFilterController::class);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/search/suggest', SearchSuggestionController::class);
