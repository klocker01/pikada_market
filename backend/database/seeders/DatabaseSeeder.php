<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Entry point for `php artisan db:seed`.
 *
 * The server runs `db:seed` on every start (see docker/start.sh), so this
 * seeder is idempotent: it only fills an EMPTY database and otherwise does
 * nothing. To rebuild local data from scratch: `php artisan migrate:fresh --seed`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists()) {
            $this->command?->info('Demo data already present: skipping seeding.');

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
