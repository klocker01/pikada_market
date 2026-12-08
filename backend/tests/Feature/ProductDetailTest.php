<?php

/*
| GET /api/products/{slug}: the product page.
*/

use App\Models\LicenseKey;
use App\Models\Offer;

it('shows product details with in-stock offers sorted by price', function () {
    $product = productWithOffers(['name' => 'Starfall Odyssey', 'description' => 'Space RPG'], prices: [2999, 1999, 2499]);

    $this->getJson("/api/products/{$product->slug}")
        ->assertOk()
        ->assertJsonPath('data.name', 'Starfall Odyssey')
        ->assertJsonPath('data.description', 'Space RPG')
        ->assertJsonPath('data.price_cents', 1999)
        ->assertJsonPath('data.offers.0.price_cents', 1999)
        ->assertJsonPath('data.offers.1.price_cents', 2499)
        ->assertJsonPath('data.offers.2.price_cents', 2999)
        ->assertJsonPath('data.offers.0.stock', 3)
        ->assertJsonStructure(['data' => ['offers' => [['id', 'price_cents', 'stock', 'seller' => ['name', 'rating', 'sales_count']]]]]);
});

it('hides sold-out and inactive offers', function () {
    $product = productWithOffers(prices: [2000]);
    Offer::factory()->for($product)->create(['price_cents' => 500]);                       // no keys
    Offer::factory()->for($product)->has(LicenseKey::factory(), 'licenseKeys')
        ->create(['price_cents' => 600, 'is_active' => false]);                          // inactive

    $this->getJson("/api/products/{$product->slug}")
        ->assertJsonCount(1, 'data.offers')
        ->assertJsonPath('data.offers.0.price_cents', 2000);
});

it('never exposes license key codes', function () {
    $product = productWithOffers();
    $code = LicenseKey::first()->code;

    $response = $this->getJson("/api/products/{$product->slug}");

    expect($response->getContent())->not->toContain($code)->not->toContain('PIKA-');
});

it('returns 404 for an unknown product', function () {
    $this->getJson('/api/products/does-not-exist')->assertNotFound();
});
