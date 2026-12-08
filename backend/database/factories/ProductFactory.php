<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Example: Product::factory()->create(['name' => 'Test Game']).
 * Related rows (category, platform, region) are created automatically,
 * like factory_boy's SubFactory.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));
        $title = $name.' Steam Key GLOBAL';

        return [
            'name' => $name,
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'platform_id' => Platform::factory(),
            'region_id' => Region::factory(),
            'publisher' => fake()->company(),
            'developer' => fake()->company(),
            'release_date' => fake()->dateTimeBetween('-5 years'),
            'cover_url' => null,
            'msrp_cents' => fake()->numberBetween(999, 6999),
            'sold_count' => fake()->numberBetween(0, 1000),
        ];
    }
}
