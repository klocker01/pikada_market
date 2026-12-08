<?php

namespace App\Home\Blocks;

use App\Models\Builders\ProductBuilder;

/**
 * GET /api/home/blocks/new-releases: the most recently released products.
 * Products without a release date (gift cards, software) are left out.
 */
class NewReleasesBlock extends ProductCarouselBlock
{
    protected function apply(ProductBuilder $query, array $params): void
    {
        $query->whereNotNull('products.release_date')
            ->where('products.release_date', '<=', today())
            ->sortBy('newest');
    }

    protected function viewAllUrl(array $params): string
    {
        return '/store?sort=newest';
    }
}
