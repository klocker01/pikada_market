<?php

namespace App\Home\Blocks;

use App\Models\Builders\ProductBuilder;

/** GET /api/home/blocks/deals: the biggest discounts compared to the official price. */
class DealsBlock extends ProductCarouselBlock
{
    protected function apply(ProductBuilder $query, array $params): void
    {
        $query->sortBy('discount');
    }

    protected function viewAllUrl(array $params): string
    {
        return '/store?sort=discount';
    }
}
