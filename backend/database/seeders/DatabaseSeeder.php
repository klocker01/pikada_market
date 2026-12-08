<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Entry point for `php artisan db:seed`.
 *
 * The server runs `db:seed` on every start (see docker/start.sh), so every
 * step here is idempotent (safe to repeat):
 *  - the catalog is only created when the database has no products yet;
 *  - the demo account is "get or create".
 *
 * To rebuild local data from scratch: `php artisan migrate:fresh --seed`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCatalogOnce();
        $this->call(DemoUserSeeder::class);
    }

    private function seedCatalogOnce(): void
    {
        if (Product::query()->exists()) {
            $this->command?->info('Catalog already present: skipping catalog seeding.');

            return;
        }

        // All or nothing: if any step fails, the transaction is rolled back,
        // so a half-filled catalog is never left behind.
        DB::transaction(function () {
            $this->call([
                CatalogSeeder::class,
                HomepageSeeder::class,
            ]);
        });
    }
}
