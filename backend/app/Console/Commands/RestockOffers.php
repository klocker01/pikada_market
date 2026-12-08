<?php

namespace App\Console\Commands;

use App\Enums\KeyStatus;
use App\Models\LicenseKey;
use App\Models\Offer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * php artisan shop:restock
 *
 * Keeps the demo shop from running empty: offers that BUYERS emptied (fewer
 * than MIN_STOCK keys left) get new fake keys up to RESTOCK_TO.
 *
 * Offers that were created sold out on purpose by the seeder (they never had
 * any keys) are left alone, so the "sold out" display can still be seen.
 *
 * Runs on every server start (docker/start.sh). Render's free server sleeps
 * after 15 idle minutes, so in practice this happens several times a day.
 * Django equivalent: a management command (python manage.py restock).
 */
#[Signature('shop:restock')]
#[Description('Refill offers that buyers have (almost) emptied with new demo keys')]
class RestockOffers extends Command
{
    public const MIN_STOCK = 2;

    public const RESTOCK_TO = 10;

    public function handle(): int
    {
        $offers = Offer::query()
            ->where('is_active', true)
            ->has('availableKeys', '<', self::MIN_STOCK)                                  // (almost) empty...
            ->whereHas('licenseKeys', fn ($keys) => $keys->where('status', KeyStatus::Sold))  // ...because of sales
            ->withCount('availableKeys')
            ->get();

        $added = 0;
        foreach ($offers as $offer) {
            $missing = self::RESTOCK_TO - $offer->available_keys_count;

            // createMany goes through the model, so the 'encrypted' cast encrypts each code.
            $offer->licenseKeys()->createMany(
                array_map(fn () => ['code' => LicenseKey::generateCode(), 'status' => KeyStatus::Available], range(1, $missing)),
            );
            $added += $missing;
        }

        $this->info("Restocked {$offers->count()} offer(s) with {$added} new key(s).");

        return self::SUCCESS;
    }
}
