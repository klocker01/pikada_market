<?php

namespace App\Home\Blocks;

use App\Home\HomeBlock;
use App\Http\Resources\ProductCardResource;
use App\Models\Builders\ProductBuilder;
use App\Models\Product;

/**
 * Shared base for the product rows ("Best sellers", "Top deals"...).
 * Each subclass only says how to filter/sort and where "View all" leads.
 *
 * Answer: {"items": [product cards], "view_all_url": "/store?sort=..."}
 * Only products that can be bought right now (in stock) are shown.
 */
abstract class ProductCarouselBlock implements HomeBlock
{
    public const DEFAULT_LIMIT = 12;

    public const MAX_LIMIT = 24;

    /** Narrow and sort the product query for this block. */
    abstract protected function apply(ProductBuilder $query, array $params): void;

    /** Store page with the same products, for the "View all" link. */
    abstract protected function viewAllUrl(array $params): string;

    public function rules(): array
    {
        return ['limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_LIMIT]];
    }

    public function data(array $params): array
    {
        $query = Product::query()
            ->withPricing()
            ->with(['category', 'platform', 'region'])
            ->onlyInStock();

        $this->apply($query, $params);

        return [
            'items' => ProductCardResource::collection($query->limit($params['limit'] ?? self::DEFAULT_LIMIT)->get()),
            'view_all_url' => $this->viewAllUrl($params),
        ];
    }
}
