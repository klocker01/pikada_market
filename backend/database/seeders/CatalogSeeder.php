<?php

namespace Database\Seeders;

use App\Enums\KeyStatus;
use App\Models\Category;
use App\Models\LicenseKey;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fills the catalog: categories, platforms, regions, sellers, products,
 * offers and license keys, using the fictional data in data/catalog.php.
 *
 * Django equivalent: a custom management command (`python manage.py seed_demo`)
 * or a fixture file loaded with `loaddata`.
 *
 * The "random" parts (prices, sellers, stock) use a fixed seed, so every
 * machine (local, tests, Render) gets the same catalog.
 */
class CatalogSeeder extends Seeder
{
    /** Same seed = same "random" data every time. */
    private const RANDOM_SEED = 2026;

    /** Keys are inserted in batches of this size (much faster than one by one). */
    private const KEY_BATCH_SIZE = 500;

    private Generator $faker;

    /** @var array<string, int> slug => database id */
    private array $categoryIds = [];

    /** @var array<string, int> */
    private array $platformIds = [];

    /** @var array<string, string> slug => display name, e.g. "ea-app" => "EA app" */
    private array $platformNames = [];

    /** @var array<string, int> */
    private array $regionIds = [];

    /** @var array<string, string> */
    private array $regionNames = [];

    /** @var array<string, int> slug => weight (how often games get this region) */
    private array $regionWeights = [];

    /** @var list<int> */
    private array $sellerIds = [];

    /** @var list<array<string, mixed>> key rows waiting to be inserted */
    private array $pendingKeys = [];

    public function run(): void
    {
        $data = require database_path('seeders/data/catalog.php');

        $this->faker = FakerFactory::create();
        $this->faker->seed(self::RANDOM_SEED);

        $this->seedLookups($data);
        $this->seedSellers($data['sellers']);

        $gamesByName = [];
        foreach ($data['games'] as $game) {
            $gamesByName[$game['name']] = $game;
            $this->seedGame($game);
        }

        foreach ($data['dlcs'] as $dlc) {
            $this->seedDlc($dlc, $gamesByName[$dlc['base']]);
        }

        foreach ($data['gift_cards'] as $platform => $values) {
            foreach ($values as $value) {
                $this->seedGiftCard($platform, $value);
            }
        }

        foreach ($data['currencies'] as $currency) {
            $this->seedCurrency($currency, $gamesByName[$currency['base']]);
        }

        foreach ($data['software'] as $software) {
            $this->seedSoftware($software);
        }

        $this->flushKeys();
    }

    // ---------------------------------------------------------------------
    // Lookup tables and sellers
    // ---------------------------------------------------------------------

    private function seedLookups(array $data): void
    {
        foreach ($data['categories'] as $position => $category) {
            $this->categoryIds[$category['slug']] = Category::create([
                ...$category,
                'position' => $position + 1,
            ])->id;
        }

        foreach ($data['platforms'] as $slug => $name) {
            $this->platformIds[$slug] = Platform::create(['slug' => $slug, 'name' => $name])->id;
            $this->platformNames[$slug] = $name;
        }

        foreach ($data['regions'] as $slug => [$name, $weight]) {
            $this->regionIds[$slug] = Region::create(['slug' => $slug, 'name' => $name])->id;
            $this->regionNames[$slug] = $name;
            $this->regionWeights[$slug] = $weight;
        }
    }

    private function seedSellers(array $sellers): void
    {
        foreach ($sellers as $seller) {
            $this->sellerIds[] = Seller::create([
                ...$seller,
                'slug' => Str::slug($seller['name']),
            ])->id;
        }
    }

    // ---------------------------------------------------------------------
    // One method per kind of product
    // ---------------------------------------------------------------------

    /** A game gets one product per platform, e.g. "Starfall Odyssey Steam Key GLOBAL". */
    private function seedGame(array $game): void
    {
        foreach ($game['platforms'] as $index => $platform) {
            $region = $this->pickRegion();
            $this->createGameProduct($game, $platform, $region);

            // Sometimes the same game is also sold as a region-locked Europe key.
            if ($index === 0 && $region === 'global' && $this->faker->boolean(25)) {
                $this->createGameProduct($game, $platform, 'europe');
            }
        }
    }

    private function createGameProduct(array $game, string $platform, string $region): void
    {
        $this->createProduct(
            attributes: [
                'name' => $game['name'],
                'title' => $this->listingTitle($game['name'], $platform, $region),
                'description' => $this->describe($game['description'], $platform, $region),
                'publisher' => $game['publisher'],
                'developer' => $game['developer'],
                'release_date' => $game['released'],
                'msrp_cents' => $this->toCents($game['msrp']),
            ],
            category: 'games',
            platform: $platform,
            region: $region,
            priceShare: [0.30, 0.85], // sellers ask 30-85% of the official price
        );
    }

    private function seedDlc(array $dlc, array $baseGame): void
    {
        foreach ($dlc['platforms'] as $platform) {
            $this->createProduct(
                attributes: [
                    'name' => $dlc['name'],
                    'title' => $this->listingTitle($dlc['name'].' (DLC)', $platform, 'global'),
                    'description' => $this->describe("An expansion for {$baseGame['name']}. Requires the base game.", $platform, 'global'),
                    'publisher' => $baseGame['publisher'],
                    'developer' => $baseGame['developer'],
                    'release_date' => $this->faker->dateTimeBetween($baseGame['released'], '2026-11-30')->format('Y-m-d'),
                    'msrp_cents' => $this->toCents($dlc['msrp']),
                ],
                category: 'dlc',
                platform: $platform,
                region: 'global',
                priceShare: [0.40, 0.90],
            );
        }
    }

    private function seedGiftCard(string $platform, int $value): void
    {
        $name = "{$this->platformNames[$platform]} Gift Card €{$value}";

        $this->createProduct(
            attributes: [
                'name' => $name,
                'title' => "{$name} Key EUROPE",
                'description' => $this->describe("Adds €{$value} to your {$this->platformNames[$platform]} wallet balance.", $platform, 'europe'),
                'publisher' => null,
                'developer' => null,
                'release_date' => null,
                'msrp_cents' => $value * 100,
            ],
            category: 'gift-cards',
            platform: $platform,
            region: 'europe',
            priceShare: [0.92, 1.00], // gift cards sell close to their face value
        );
    }

    private function seedCurrency(array $currency, array $baseGame): void
    {
        $this->createProduct(
            attributes: [
                'name' => $currency['name'],
                'title' => $this->listingTitle($currency['name'], $currency['platform'], 'global'),
                'description' => $this->describe("In-game currency for {$baseGame['name']}.", $currency['platform'], 'global'),
                'publisher' => $baseGame['publisher'],
                'developer' => $baseGame['developer'],
                'release_date' => null,
                'msrp_cents' => $this->toCents($currency['msrp']),
            ],
            category: 'in-game-currency',
            platform: $currency['platform'],
            region: 'global',
            priceShare: [0.60, 0.95],
        );
    }

    private function seedSoftware(array $software): void
    {
        $this->createProduct(
            attributes: [
                'name' => $software['name'],
                'title' => "{$software['name']} Key GLOBAL",
                'description' => $this->describe($software['description'], 'windows', 'global'),
                'publisher' => $software['publisher'],
                'developer' => $software['publisher'],
                'release_date' => null,
                'msrp_cents' => $this->toCents($software['msrp']),
            ],
            category: 'software',
            platform: 'windows',
            region: 'global',
            priceShare: [0.20, 0.60],
        );
    }

    // ---------------------------------------------------------------------
    // Shared building blocks
    // ---------------------------------------------------------------------

    /**
     * Creates a product plus 2-5 seller offers, each with its own stock of keys.
     *
     * @param  array{0: float, 1: float}  $priceShare  cheapest price as a share of the MSRP
     */
    private function createProduct(array $attributes, string $category, string $platform, string $region, array $priceShare): void
    {
        $slug = Str::slug($attributes['title']);

        $product = Product::create([
            ...$attributes,
            'slug' => $slug,
            'category_id' => $this->categoryIds[$category],
            'platform_id' => $this->platformIds[$platform],
            'region_id' => $this->regionIds[$region],
            'cover_url' => "/api/covers/{$slug}.svg",  // generated picture, see CoverController
            'sold_count' => $this->faker->numberBetween(15, 4000),
        ]);

        $cheapestPrice = $attributes['msrp_cents'] * $this->faker->randomFloat(2, $priceShare[0], $priceShare[1]);
        $sellerIds = $this->faker->randomElements($this->sellerIds, $this->faker->numberBetween(2, 5));

        foreach ($sellerIds as $sellerId) {
            $offer = Offer::create([
                'product_id' => $product->id,
                'seller_id' => $sellerId,
                // Each seller asks 0-25% more than the cheapest price.
                'price_cents' => $this->roundPrice($cheapestPrice * $this->faker->randomFloat(2, 1.00, 1.25)),
                'is_active' => true,
            ]);

            // About 10% of offers are sold out; the rest have 2-12 keys in stock.
            $keyCount = $this->faker->boolean(10) ? 0 : $this->faker->numberBetween(2, 12);
            $this->queueKeys($offer->id, $keyCount);
        }
    }

    /**
     * Collects key rows and inserts them in batches.
     *
     * Batch inserts skip the model, so the 'encrypted' cast doesn't run:
     * we encrypt by hand with Crypt::encryptString(), which is exactly what
     * the cast does, so the LicenseKey model can decrypt these rows normally.
     */
    private function queueKeys(int $offerId, int $count): void
    {
        $now = now();

        for ($i = 0; $i < $count; $i++) {
            $this->pendingKeys[] = [
                'offer_id' => $offerId,
                'code' => Crypt::encryptString(LicenseKey::generateCode()),
                'status' => KeyStatus::Available->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (count($this->pendingKeys) >= self::KEY_BATCH_SIZE) {
            $this->flushKeys();
        }
    }

    private function flushKeys(): void
    {
        if ($this->pendingKeys !== []) {
            DB::table('license_keys')->insert($this->pendingKeys);
            $this->pendingKeys = [];
        }
    }

    /** Picks a region using the weights from data/catalog.php (Global is most common). */
    private function pickRegion(): string
    {
        $roll = $this->faker->numberBetween(1, array_sum($this->regionWeights));

        foreach ($this->regionWeights as $slug => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $slug;
            }
        }

        return 'global';
    }

    /** "Starfall Odyssey" + steam + europe => "Starfall Odyssey Steam Key EUROPE" (Eneba-style title). */
    private function listingTitle(string $name, string $platform, string $region): string
    {
        return "{$name} {$this->platformNames[$platform]} Key ".Str::upper($this->regionNames[$region]);
    }

    private function describe(string $intro, string $platform, string $region): string
    {
        $platformName = $this->platformNames[$platform];
        $regionText = $region === 'global'
            ? 'Global: works worldwide'
            : "{$this->regionNames[$region]}: works only in this region";

        return $intro."\n\n"
            ."Platform: {$platformName}. Region: {$regionText}. "
            ."Activation: redeem the key in your {$platformName} account.\n\n"
            .'This is a fictional product in a demo store: the key is fake and activates nothing.';
    }

    private function toCents(float $euros): int
    {
        return (int) round($euros * 100);
    }

    /** Makes prices look like shop prices, ending in 9: 1234 cents => 1229 (€12.29). */
    private function roundPrice(float $cents): int
    {
        return max(99, (int) round($cents / 10) * 10 - 1);
    }
}
