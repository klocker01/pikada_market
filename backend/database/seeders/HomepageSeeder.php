<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\HomeSection;
use App\Models\Platform;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Describes the homepage: which blocks it has (home_sections) and the promo
 * banners. The frontend just renders what the backend returns, so changing
 * these rows changes the homepage without touching frontend code.
 */
class HomepageSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSections();
        $this->seedBanners();
    }

    private function seedSections(): void
    {
        // type   = which React component draws the block
        // source = which backend provider supplies its data
        $sections = [
            ['type' => 'hero_banner', 'title' => null, 'source' => 'banners', 'settings' => null],
            ['type' => 'category_strip', 'title' => null, 'source' => 'categories', 'settings' => null],
            ['type' => 'product_carousel', 'title' => 'Best sellers', 'source' => 'bestsellers', 'settings' => ['limit' => 12]],
            ['type' => 'product_carousel', 'title' => 'Top deals', 'source' => 'deals', 'settings' => ['limit' => 12]],
            ['type' => 'product_carousel', 'title' => 'Popular gift cards', 'source' => 'category', 'settings' => ['category' => 'gift-cards', 'limit' => 8]],
            ['type' => 'product_carousel', 'title' => 'New releases', 'source' => 'new-releases', 'settings' => ['limit' => 12]],
        ];

        foreach ($sections as $index => $section) {
            HomeSection::create([...$section, 'position' => $index + 1, 'is_active' => true]);
        }
    }

    private function seedBanners(): void
    {
        $steamId = Platform::where('slug', 'steam')->value('id');
        $featured = fn (string $name) => Product::where('name', $name)->where('platform_id', $steamId)->first();

        $starfall = $featured('Starfall Odyssey');
        $hollowCrown = $featured('Hollow Crown');

        $banners = [
            // Big rotating banners. They link to a product page.
            ['slot' => 'main', 'title' => 'Starfall Odyssey', 'subtitle' => 'Explore a living galaxy. Now with up to -60% from trusted sellers.',
                'cta_text' => 'Buy now', 'link_url' => "/product/{$starfall->slug}", 'background_color' => '#1b0b54', 'product_id' => $starfall->id],
            ['slot' => 'main', 'title' => 'Hollow Crown', 'subtitle' => 'Face the forgotten kings. The dark-fantasy hit of the year.',
                'cta_text' => 'See offers', 'link_url' => "/product/{$hollowCrown->slug}", 'background_color' => '#2a0a1f', 'product_id' => $hollowCrown->id],
            // Small tiles next to the big banner. They link to filtered store pages.
            ['slot' => 'side', 'title' => 'Deals of the week', 'subtitle' => 'Biggest discounts right now',
                'cta_text' => null, 'link_url' => '/store?sort=discount', 'background_color' => '#ff3d7f', 'product_id' => null],
            ['slot' => 'side', 'title' => 'New releases', 'subtitle' => 'The latest games, cheaper',
                'cta_text' => null, 'link_url' => '/store?sort=newest', 'background_color' => '#00a99d', 'product_id' => null],
            ['slot' => 'side', 'title' => 'Gift cards', 'subtitle' => 'Top up any wallet',
                'cta_text' => null, 'link_url' => '/store?category=gift-cards', 'background_color' => '#f5a300', 'product_id' => null],
        ];

        foreach ($banners as $index => $banner) {
            Banner::create([...$banner, 'position' => $index + 1, 'is_active' => true]);
        }
    }
}
