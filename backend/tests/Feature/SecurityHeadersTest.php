<?php

/*
| Security headers on API responses (app/Http/Middleware/SecurityHeaders.php).
*/

use App\Models\Product;

it('adds security headers to API responses', function () {
    $this->getJson('/api/ping')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
        ->assertHeader('Referrer-Policy', 'no-referrer');
});

it('adds them to error responses too', function () {
    $this->getJson('/api/does-not-exist')
        ->assertNotFound()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->getJson('/api/orders')
        ->assertUnauthorized()
        ->assertHeader('X-Frame-Options', 'DENY');
});

it("keeps the cover picture's own stricter rules", function () {
    $product = Product::factory()->create();

    $this->get("/api/covers/{$product->slug}.svg")
        ->assertOk()
        ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'")
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
