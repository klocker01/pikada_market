<?php

/*
| Typo-tolerant search: GET /api/products?q=... and GET /api/search/suggest?q=...
*/

beforeEach(function () {
    productWithOffers(['name' => 'Starfall Odyssey']);
    productWithOffers(['name' => 'Starlight Racers']);
    productWithOffers(['name' => 'Hollow Crown']);
    productWithOffers(['name' => 'Pixel Pirates']);
    productWithOffers(['name' => 'Dead Signal']);
});

function searchTitles(string $query): array
{
    return collect(test()->getJson('/api/products?q='.urlencode($query))->json('data'))->pluck('name')->all();
}

it('finds products despite typos', function (string $typo, string $expected) {
    expect(searchTitles($typo))->toContain($expected);
})->with([
    ['strfall odysey', 'Starfall Odyssey'],
    ['hollw crwn', 'Hollow Crown'],
    ['pixl pirats', 'Pixel Pirates'],
    ['ded signal', 'Dead Signal'],
]);

it('finds products by partial names and in any word order', function () {
    expect(searchTitles('star'))->toEqualCanonicalizing(['Starfall Odyssey', 'Starlight Racers'])
        ->and(searchTitles('crown hollow'))->toBe(['Hollow Crown']);
});

it('does not return unrelated products', function () {
    expect(searchTitles('zelda'))->toBe([])
        ->and(searchTitles('starfall crown'))->toBe([]);  // every word must match
});

it('ranks the best match first', function () {
    expect(searchTitles('starfall')[0])->toBe('Starfall Odyssey');
});

it('treats % and _ as normal characters, not wildcards', function (string $wildcard) {
    expect(searchTitles($wildcard))->toBe([]);
})->with(['%', '_', '%%']);

it('suggests up to 6 products while typing', function () {
    foreach (range(1, 8) as $i) {
        productWithOffers(['name' => "Star Pack {$i}"]);
    }

    $this->getJson('/api/search/suggest?q=star')
        ->assertOk()
        ->assertJsonCount(6, 'data')
        ->assertJsonStructure(['data' => [['slug', 'title', 'cover_url', 'price_cents', 'platform']]]);

    $this->getJson('/api/search/suggest?q=hollw')
        ->assertJsonPath('data.0.name', 'Hollow Crown');
});

it('requires at least 2 characters for suggestions', function () {
    $this->getJson('/api/search/suggest?q=a')->assertUnprocessable();
    $this->getJson('/api/search/suggest')->assertUnprocessable();
});
