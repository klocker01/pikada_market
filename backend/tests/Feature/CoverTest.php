<?php

/*
| GET /api/covers/{slug}.svg
*/

use App\Models\Product;

it('serves a generated SVG cover for a product', function () {
    $product = Product::factory()->create(['name' => 'Test Game']);

    $this->get("/api/covers/{$product->slug}.svg")
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'")
        ->assertSee('TEST GAME', escape: false);
});

it('returns 404 for an unknown product', function () {
    $this->get('/api/covers/does-not-exist.svg')->assertNotFound();
});
