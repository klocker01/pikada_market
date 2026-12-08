<?php

/*
| Homepage: GET /api/home (layout) and GET /api/home/blocks/{key} (block data).
*/

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomeSection;

function section(array $attributes): HomeSection
{
    return HomeSection::create(['type' => 'product_carousel', 'title' => null, 'settings' => null, 'is_active' => true, ...$attributes]);
}

/** Names of the products in a carousel block answer. */
function blockNames($response): array
{
    return collect($response->json('data.items'))->pluck('name')->all();
}

// ---------------------------------------------------------------- layout

it('returns the active sections in order, each with its data URL', function () {
    section(['title' => 'Second', 'source' => 'deals', 'position' => 2, 'settings' => ['limit' => 6]]);
    section(['title' => 'First', 'source' => 'bestsellers', 'position' => 1]);
    section(['title' => 'Hidden', 'source' => 'deals', 'position' => 3, 'is_active' => false]);
    section(['title' => 'Unknown', 'source' => 'does-not-exist', 'position' => 4]);

    $this->getJson('/api/home')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.title', 'First')
        ->assertJsonPath('data.0.source', '/api/home/blocks/bestsellers')
        ->assertJsonPath('data.1.title', 'Second')
        ->assertJsonPath('data.1.source', '/api/home/blocks/deals?limit=6')
        ->assertJsonPath('data.1.type', 'product_carousel');
});

it('loads every block of the seeded homepage from its source URL', function () {
    $this->seed();

    $sections = $this->getJson('/api/home')->assertOk()->json('data');
    expect($sections)->toHaveCount(6);

    foreach ($sections as $section) {
        $data = $this->getJson($section['source'])->assertOk()->json('data');
        expect($data)->not->toBeEmpty("Block {$section['source']} returned no data");
    }
});

// ---------------------------------------------------------------- product carousels

it('shows best sellers by sales, only in stock, limited', function () {
    productWithOffers(['name' => 'Medium', 'sold_count' => 50]);
    productWithOffers(['name' => 'Top', 'sold_count' => 900]);
    productWithOffers(['name' => 'Low', 'sold_count' => 5]);
    productWithOffers(['name' => 'Sold out hit', 'sold_count' => 5000], keysPerOffer: 0);

    expect(blockNames($this->getJson('/api/home/blocks/bestsellers')))->toBe(['Top', 'Medium', 'Low'])
        ->and(blockNames($this->getJson('/api/home/blocks/bestsellers?limit=2')))->toBe(['Top', 'Medium']);

    $this->getJson('/api/home/blocks/bestsellers')->assertJsonPath('data.view_all_url', '/store?sort=popular');
});

it('shows top deals by discount', function () {
    productWithOffers(['name' => 'Small deal', 'msrp_cents' => 1000], prices: [900]);   // -10%
    productWithOffers(['name' => 'Big deal', 'msrp_cents' => 1000], prices: [300]);     // -70%

    expect(blockNames($this->getJson('/api/home/blocks/deals')))->toBe(['Big deal', 'Small deal']);
});

it('shows new releases newest first, without undated products', function () {
    productWithOffers(['name' => 'Old', 'release_date' => '2019-05-01']);
    productWithOffers(['name' => 'New', 'release_date' => '2026-06-01']);
    productWithOffers(['name' => 'Gift card', 'release_date' => null]);
    productWithOffers(['name' => 'Not out yet', 'release_date' => now()->addMonth()->toDateString()]);

    expect(blockNames($this->getJson('/api/home/blocks/new-releases')))->toBe(['New', 'Old']);
});

it('shows the popular products of one category', function () {
    $cards = Category::factory()->create(['slug' => 'gift-cards']);
    productWithOffers(['name' => 'Steam card', 'category_id' => $cards->id]);
    productWithOffers(['name' => 'A game']);

    $this->getJson('/api/home/blocks/category?category=gift-cards')
        ->assertOk()
        ->assertJsonPath('data.items.0.name', 'Steam card')
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.view_all_url', '/store?category=gift-cards');
});

it('rejects bad block parameters and unknown blocks', function () {
    $this->getJson('/api/home/blocks/category')->assertUnprocessable();                   // category missing
    $this->getJson('/api/home/blocks/category?category=nope')->assertUnprocessable();     // unknown category
    $this->getJson('/api/home/blocks/bestsellers?limit=100')->assertUnprocessable();      // above 24
    $this->getJson('/api/home/blocks/does-not-exist')->assertNotFound();
});

// ---------------------------------------------------------------- banners and categories

it('returns active banners split into main and side', function () {
    $product = productWithOffers(['name' => 'Starfall Odyssey']);
    Banner::create(['slot' => 'main', 'title' => 'Big', 'link_url' => "/product/{$product->slug}", 'background_color' => '#111111', 'product_id' => $product->id, 'position' => 1, 'is_active' => true]);
    Banner::create(['slot' => 'side', 'title' => 'Tile', 'link_url' => '/store?sort=discount', 'background_color' => '#222222', 'position' => 2, 'is_active' => true]);
    Banner::create(['slot' => 'side', 'title' => 'Hidden', 'link_url' => '/store', 'background_color' => '#333333', 'position' => 3, 'is_active' => false]);

    $this->getJson('/api/home/blocks/banners')
        ->assertOk()
        ->assertJsonCount(1, 'data.main')
        ->assertJsonCount(1, 'data.side')
        ->assertJsonPath('data.main.0.title', 'Big')
        ->assertJsonPath('data.main.0.image_url', $product->coverUrl())
        ->assertJsonPath('data.side.0.image_url', null);
});

it('returns the categories with icons and store links', function () {
    Category::factory()->create(['slug' => 'software', 'icon' => 'monitor', 'position' => 2]);
    Category::factory()->create(['slug' => 'games', 'icon' => 'gamepad', 'position' => 1]);

    $this->getJson('/api/home/blocks/categories')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'games')
        ->assertJsonPath('data.0.icon', 'gamepad')
        ->assertJsonPath('data.0.link_url', '/store?category=games')
        ->assertJsonPath('data.1.slug', 'software');
});
