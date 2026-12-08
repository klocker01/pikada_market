<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /api/search/suggest?q=star
 * The dropdown under the search bar: up to 6 best matches while typing.
 * Uses the same typo-tolerant search as the store.
 */
class SearchSuggestionController extends Controller
{
    public const LIMIT = 6;

    public function __invoke(Request $request): AnonymousResourceCollection
    {
        // Inline validation (Django: form.is_valid() or raise 400). Fails with 422.
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $term = trim($validated['q']);

        $products = Product::query()
            ->withPricing()
            ->with(['category', 'platform', 'region'])
            ->search($term)
            ->sortBy('relevance', $term)
            ->limit(self::LIMIT)
            ->get();

        return ProductCardResource::collection($products);
    }
}
