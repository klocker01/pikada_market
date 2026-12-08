<?php

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
| Every route in this file automatically gets the "/api" prefix
| (set up in bootstrap/app.php). This file plays the role of Django's urls.py:
| it maps "HTTP method + URL" to the controller that handles it.
*/

use App\Http\Controllers\Api\CoverController;
use App\Http\Controllers\Api\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

// Generated product pictures. {product:slug} = find the Product by its slug column.
Route::get('/covers/{product:slug}.svg', CoverController::class);
