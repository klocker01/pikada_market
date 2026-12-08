<?php

namespace App\Home\Blocks;

use App\Models\Builders\ProductBuilder;

/** GET /api/home/blocks/bestsellers: the most sold products. */
class BestsellersBlock extends ProductCarouselBlock
{
    protected function apply(ProductBuilder $query, array $params): void
    {
        $query->sortBy('popular');
    }

    protected function viewAllUrl(array $params): string
    {
        return '/store?sort=popular';
    }
}
