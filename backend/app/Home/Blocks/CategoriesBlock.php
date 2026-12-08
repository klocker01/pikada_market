<?php

namespace App\Home\Blocks;

use App\Home\HomeBlock;
use App\Models\Category;

/** GET /api/home/blocks/categories: the category strip (icon + name + link). */
class CategoriesBlock implements HomeBlock
{
    public function rules(): array
    {
        return [];
    }

    public function data(array $params): array
    {
        return Category::orderBy('position')->get()
            ->map(fn (Category $category) => [
                'slug' => $category->slug,
                'name' => $category->name,
                'icon' => $category->icon,   // icon name; the frontend maps it to an SVG
                'link_url' => '/store?'.http_build_query(['category' => $category->slug]),
            ])
            ->all();
    }
}
