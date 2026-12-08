<?php

namespace App\Home;

use App\Home\Blocks\BannersBlock;
use App\Home\Blocks\BestsellersBlock;
use App\Home\Blocks\CategoriesBlock;
use App\Home\Blocks\CategoryProductsBlock;
use App\Home\Blocks\DealsBlock;
use App\Home\Blocks\NewReleasesBlock;

/**
 * The list of available block sources: URL key => provider class.
 * A home_sections row picks one of these keys in its `source` column.
 *
 * Django equivalent: a dict registry like {"bestsellers": BestsellersBlock, ...}.
 */
class HomeBlockRegistry
{
    public const BLOCKS = [
        'banners' => BannersBlock::class,
        'categories' => CategoriesBlock::class,
        'bestsellers' => BestsellersBlock::class,
        'deals' => DealsBlock::class,
        'new-releases' => NewReleasesBlock::class,
        'category' => CategoryProductsBlock::class,
    ];

    public function has(string $key): bool
    {
        return array_key_exists($key, self::BLOCKS);
    }

    public function find(string $key): ?HomeBlock
    {
        // app(...) builds the class through Laravel's service container.
        return $this->has($key) ? app(self::BLOCKS[$key]) : null;
    }
}
