<?php

/*
| The demo data seeder (database/seeders). It runs on every server start,
| so it must create a complete catalog once and never duplicate it.
*/

use App\Enums\KeyStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\HomeSection;
use App\Models\LicenseKey;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('creates a complete fictional catalog', function () {
    $this->seed(); // runs DatabaseSeeder

    expect(Category::count())->toBe(5)
        ->and(Product::count())->toBeGreaterThan(100)
        ->and(HomeSection::count())->toBe(6)
        ->and(Banner::count())->toBe(5);

    // Every product can be compared between at least 2 sellers.
    expect(Product::has('offers', '<', 2)->count())->toBe(0);

    // Most offers have stock; prices are positive whole cents.
    expect(Offer::has('availableKeys')->count())->toBeGreaterThan(Offer::count() / 2)
        ->and(Offer::where('price_cents', '<=', 0)->count())->toBe(0);

    // All keys start as available.
    expect(LicenseKey::where('status', '!=', KeyStatus::Available)->count())->toBe(0);
});

it('stores license keys encrypted and decrypts them through the model', function () {
    $this->seed();

    $key = LicenseKey::first();
    $rawValueInDatabase = DB::table('license_keys')->where('id', $key->id)->value('code');

    expect($key->code)->toMatch('/^PIKA-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/')
        ->and($rawValueInDatabase)->not->toContain('PIKA-')   // unreadable in the database
        ->and($key->toArray())->not->toHaveKey('code');      // hidden from JSON output
});

it('does not duplicate data when it runs again', function () {
    $this->seed();
    $productCount = Product::count();

    $this->seed();

    expect(Product::count())->toBe($productCount);
});

it('creates the public demo account once, with a hashed password', function () {
    $this->seed();
    $this->seed();

    $users = User::where('email', DemoUserSeeder::EMAIL)->get();

    expect($users)->toHaveCount(1)
        ->and($users[0]->password)->not->toBe(DemoUserSeeder::PASSWORD)       // stored hashed
        ->and(Hash::check(DemoUserSeeder::PASSWORD, $users[0]->password))->toBeTrue();
});
