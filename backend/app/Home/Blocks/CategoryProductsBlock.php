<?php

namespace App\Home\Blocks;

use App\Models\Builders\ProductBuilder;
use Illuminate\Validation\Rule;

/**
 * GET /api/home/blocks/category?category=gift-cards: the most popular
 * products of one category. The same source can feed several rows
 * ("Popular gift cards", "Popular software"...) with different settings.
 */
class CategoryProductsBlock extends ProductCarouselBlock
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category' => ['required', 'string', Rule::exists('categories', 'slug')],
        ];
    }

    protected function apply(ProductBuilder $query, array $params): void
    {
        $query->inCategory($params['category'])->sortBy('popular');
    }

    protected function viewAllUrl(array $params): string
    {
        return '/store?'.http_build_query(['category' => $params['category']]);
    }
}
