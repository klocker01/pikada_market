<?php

/*
| php artisan shop:restock: refills offers that buyers emptied.
*/

use App\Console\Commands\RestockOffers;
use App\Enums\KeyStatus;
use App\Models\LicenseKey;
use App\Models\Offer;
use Illuminate\Support\Facades\DB;

/** An offer with $available unsold keys and $sold sold ones. */
function offerWithStock(int $available, int $sold, bool $active = true): Offer
{
    $offer = offerWithKeys(keys: $available, attributes: ['is_active' => $active]);
    LicenseKey::factory()->count($sold)->sold()->for($offer)->create();

    return $offer;
}

it('refills offers that buyers emptied', function () {
    $emptied = offerWithStock(available: 0, sold: 5);
    $almostEmpty = offerWithStock(available: 1, sold: 3);

    $this->artisan('shop:restock')->assertSuccessful();

    expect($emptied->availableKeys()->count())->toBe(RestockOffers::RESTOCK_TO)
        ->and($almostEmpty->availableKeys()->count())->toBe(RestockOffers::RESTOCK_TO);
});

it('leaves offers with enough stock, inactive offers and seeded sold-out offers alone', function () {
    $enoughStock = offerWithStock(available: 2, sold: 4);
    $inactive = offerWithStock(available: 0, sold: 4, active: false);
    $soldOutOnPurpose = offerWithStock(available: 0, sold: 0);   // like the seeder's sold-out offers

    $this->artisan('shop:restock')->assertSuccessful();

    expect($enoughStock->availableKeys()->count())->toBe(2)
        ->and($inactive->availableKeys()->count())->toBe(0)
        ->and($soldOutOnPurpose->availableKeys()->count())->toBe(0);
});

it('creates valid, encrypted keys and does nothing when run again', function () {
    $offer = offerWithStock(available: 0, sold: 1);

    $this->artisan('shop:restock')->assertSuccessful();
    $this->artisan('shop:restock')->expectsOutputToContain('Restocked 0 offer(s)');

    $key = $offer->availableKeys()->first();
    $storedValue = DB::table('license_keys')->where('id', $key->id)->value('code');

    expect($offer->availableKeys()->count())->toBe(RestockOffers::RESTOCK_TO)
        ->and($key->code)->toMatch('/^PIKA-[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/')
        ->and($storedValue)->not->toContain('PIKA-')                // encrypted in the database
        ->and($key->status)->toBe(KeyStatus::Available);
});
