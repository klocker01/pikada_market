<?php

/*
|--------------------------------------------------------------------------
| Pest configuration
|--------------------------------------------------------------------------
| Pest is a PHP testing tool with a pytest/Jest-like style:
|     it('does something', function () { ... });
|
| Every test in tests/Feature:
|  - runs inside Laravel's TestCase, so it can make fake HTTP requests
|    like $this->getJson('/api/health') without a real web server;
|  - uses RefreshDatabase: the test database (pikada_market_test, see
|    phpunit.xml) is migrated once, and each test runs inside a transaction
|    that is rolled back afterwards, so tests never affect each other.
*/

use App\Models\LicenseKey;
use App\Models\Offer;
use App\Models\Product;
use App\Payments\SimulatedPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Test helpers
|--------------------------------------------------------------------------
*/

/**
 * Creates a product with one offer (from a new seller) per price in $prices,
 * each offer having $keysPerOffer available keys.
 *
 * Example: productWithOffers(['name' => 'Starfall Odyssey'], [1999, 2499]);
 */
function productWithOffers(array $attributes = [], array $prices = [1999], int $keysPerOffer = 3): Product
{
    $product = Product::factory()->create($attributes);

    foreach ($prices as $priceCents) {
        Offer::factory()
            ->for($product)
            ->has(LicenseKey::factory()->count($keysPerOffer), 'licenseKeys')
            ->create(['price_cents' => $priceCents]);
    }

    return $product;
}

/**
 * Creates an offer (with a new product and seller) that has $keys available keys.
 */
function offerWithKeys(int $priceCents = 1999, int $keys = 3, array $attributes = []): Offer
{
    return Offer::factory()
        ->has(LicenseKey::factory()->count($keys), 'licenseKeys')
        ->create(['price_cents' => $priceCents, ...$attributes]);
}

/** One cart line for /api/checkout. $price defaults to the offer's real price. */
function cartLine(Offer $offer, int $quantity = 1, ?int $price = null): array
{
    return ['offer_id' => $offer->id, 'quantity' => $quantity, 'unit_price_cents' => $price ?? $offer->price_cents];
}

/** A complete /api/checkout body with a fresh idempotency key. */
function checkoutPayload(array $lines, array $overrides = []): array
{
    return [
        'items' => $lines,
        'payment_method' => SimulatedPaymentGateway::SUCCESS,
        'idempotency_key' => (string) Str::uuid(),
        ...$overrides,
    ];
}
