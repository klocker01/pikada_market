<?php

/*
| GET /api/products (store list) and GET /api/catalog/filters
*/

use App\Models\Category;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Region;

/** Titles from a /api/products response, in order. */
function titles($response): array
{
    return collect($response->json('data'))->pluck('title')->all();
}

it('lists products with their cheapest in-stock price and discount', function () {
    productWithOffers(['name' => 'Starfall Odyssey', 'msrp_cents' => 6000], prices: [3000, 4500]);

    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.price_cents', 3000)     // the cheapest offer
        ->assertJsonPath('data.0.discount_percent', 50)  // 3000 vs 6000
        ->assertJsonPath('data.0.offer_count', 2)
        ->assertJsonPath('data.0.in_stock', true);
});

it('gives each card the id of its cheapest in-stock offer, for add to cart', function () {
    $product = productWithOffers(['name' => 'Starfall Odyssey'], prices: [4500, 3000]);
    Offer::factory()->for($product)->create(['price_cents' => 100]);   // cheaper but no keys
    $cheapest = $product->offers()->where('price_cents', 3000)->sole();

    $this->getJson('/api/products')->assertJsonPath('data.0.cheapest_offer_id', $cheapest->id);
});

it('picks the same offer as the product page when two offers have the same price', function () {
    $product = productWithOffers(['name' => 'Tie Game'], prices: [2000, 2000]);

    $cardOfferId = $this->getJson('/api/products')->json('data.0.cheapest_offer_id');
    $pageFirstOfferId = $this->getJson("/api/products/{$product->slug}")->json('data.offers.0.id');

    expect($cardOfferId)->toBe($pageFirstOfferId)
        ->and($cardOfferId)->toBe($product->offers()->min('id'));
});

it('has no cheapest offer id when the product is sold out', function () {
    productWithOffers(['name' => 'Sold Out Game'], prices: [999], keysPerOffer: 0);

    $this->getJson('/api/products')->assertJsonPath('data.0.cheapest_offer_id', null);
});

it('ignores offers without keys when computing the price', function () {
    $product = productWithOffers(['name' => 'Frostbound'], prices: [2500]);
    // A cheaper offer that is sold out (0 keys) must not count.
    Offer::factory()->for($product)->create(['price_cents' => 100]);

    $this->getJson('/api/products')->assertJsonPath('data.0.price_cents', 2500);
});

it('shows sold-out products without a price, and hides them with in_stock=1', function () {
    productWithOffers(['name' => 'Sold Out Game'], prices: [999], keysPerOffer: 0);
    productWithOffers(['name' => 'Available Game'], prices: [999]);

    $this->getJson('/api/products?sort=price_asc')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.1.title', 'Sold Out Game Steam Key GLOBAL') // sold out goes last
        ->assertJsonPath('data.1.price_cents', null)
        ->assertJsonPath('data.1.in_stock', false);

    expect(titles($this->getJson('/api/products?in_stock=1')))
        ->toBe(['Available Game Steam Key GLOBAL']);
});

it('filters by category, platforms, regions and price', function () {
    $games = Category::factory()->create(['slug' => 'games']);
    $cards = Category::factory()->create(['slug' => 'gift-cards']);
    $steam = Platform::factory()->create(['slug' => 'steam']);
    $xbox = Platform::factory()->create(['slug' => 'xbox']);
    $nintendo = Platform::factory()->create(['slug' => 'nintendo']);
    $global = Region::factory()->create(['slug' => 'global']);
    $europe = Region::factory()->create(['slug' => 'europe']);

    productWithOffers(['name' => 'Steam Game', 'category_id' => $games->id, 'platform_id' => $steam->id, 'region_id' => $global->id], [1000]);
    productWithOffers(['name' => 'Xbox Game', 'category_id' => $games->id, 'platform_id' => $xbox->id, 'region_id' => $europe->id], [3000]);
    productWithOffers(['name' => 'Nintendo Card', 'category_id' => $cards->id, 'platform_id' => $nintendo->id, 'region_id' => $europe->id], [5000]);

    expect(titles($this->getJson('/api/products?category=gift-cards')))->toBe(['Nintendo Card Steam Key GLOBAL'])
        ->and(titles($this->getJson('/api/products?platform=steam,xbox&sort=price_asc')))->toBe(['Steam Game Steam Key GLOBAL', 'Xbox Game Steam Key GLOBAL'])
        ->and(titles($this->getJson('/api/products?region=europe&sort=price_asc')))->toBe(['Xbox Game Steam Key GLOBAL', 'Nintendo Card Steam Key GLOBAL'])
        ->and(titles($this->getJson('/api/products?min_price_cents=2000&max_price_cents=4000')))->toBe(['Xbox Game Steam Key GLOBAL']);
});

it('sorts by price, popularity, release date and discount', function () {
    productWithOffers(['name' => 'Cheap Old', 'sold_count' => 5, 'release_date' => '2020-01-01', 'msrp_cents' => 1000], [900]);    // -10%
    productWithOffers(['name' => 'Pricey New', 'sold_count' => 50, 'release_date' => '2026-01-01', 'msrp_cents' => 9000], [4500]); // -50%

    expect(titles($this->getJson('/api/products?sort=price_asc')))->toBe(['Cheap Old Steam Key GLOBAL', 'Pricey New Steam Key GLOBAL'])
        ->and(titles($this->getJson('/api/products?sort=price_desc')))->toBe(['Pricey New Steam Key GLOBAL', 'Cheap Old Steam Key GLOBAL'])
        ->and(titles($this->getJson('/api/products?sort=popular')))->toBe(['Pricey New Steam Key GLOBAL', 'Cheap Old Steam Key GLOBAL'])
        ->and(titles($this->getJson('/api/products?sort=newest')))->toBe(['Pricey New Steam Key GLOBAL', 'Cheap Old Steam Key GLOBAL'])
        ->and(titles($this->getJson('/api/products?sort=discount')))->toBe(['Pricey New Steam Key GLOBAL', 'Cheap Old Steam Key GLOBAL']);
});

it('paginates results', function () {
    foreach (range(1, 5) as $i) {
        productWithOffers(['name' => "Game {$i}"]);
    }

    $this->getJson('/api/products?per_page=2&page=3')
        ->assertOk()
        ->assertJsonPath('meta.total', 5)
        ->assertJsonPath('meta.last_page', 3)
        ->assertJsonCount(1, 'data');
});

it('rejects invalid parameters with 422', function (string $query) {
    $this->getJson("/api/products?{$query}")->assertUnprocessable();
})->with([
    'unknown sort' => 'sort=hack',
    'negative price' => 'min_price_cents=-5',
    'too many per page' => 'per_page=1000',
    'page zero' => 'page=0',
]);

it('returns the filter options for the store', function () {
    Category::factory()->create(['slug' => 'games', 'icon' => 'gamepad']);
    Platform::factory()->create(['slug' => 'steam']);
    productWithOffers([], prices: [500, 2500]);

    $this->getJson('/api/catalog/filters')
        ->assertOk()
        ->assertJsonPath('data.categories.0.slug', 'games')
        ->assertJsonPath('data.categories.0.icon', 'gamepad')
        ->assertJsonPath('data.price.min_cents', 500)
        ->assertJsonPath('data.price.max_cents', 2500)
        ->assertJsonFragment(['value' => 'price_asc', 'label' => 'Price: low to high']);
});
