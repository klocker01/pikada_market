<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductCardResource;
use App\Http\Resources\ProductDetailResource;
use App\Models\Product;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The store: product list (with search, filters, sorting, paging) and
 * the product page. Query logic lives in App\Models\Builders\ProductBuilder.
 */
class ProductController extends Controller
{
    /**
     * GET /api/products
     * Answer: {"data": [cards...], "links": {...}, "meta": {"current_page", "last_page", "total", ...}}
     */
    public function index(ProductIndexRequest $request): AnonymousResourceCollection
    {
        $term = $request->searchTerm();

        $products = Product::query()
            ->withPricing()
            ->with(['category', 'platform', 'region'])   // eager loading = Django prefetch_related
            ->search($term)
            ->inCategory($request->input('category'))
            ->onPlatforms($request->slugList('platform'))
            ->inRegions($request->slugList('region'))
            ->priceBetween($request->centsOrNull('min_price_cents'), $request->centsOrNull('max_price_cents'))
            ->when($request->boolean('in_stock'), fn ($query) => $query->onlyInStock())
            ->sortBy($request->sort(), $term)
            ->paginate($request->integer('per_page', ProductIndexRequest::DEFAULT_PER_PAGE))
            ->withQueryString();   // page links keep the current filters

        return ProductCardResource::collection($products);
    }

    /**
     * GET /api/products/{slug}
     * Django equivalent: get_object_or_404(Product.objects.with_pricing(), slug=slug)
     */
    public function show(string $slug): ProductDetailResource
    {
        $product = Product::query()
            ->withPricing()
            ->with([
                'category', 'platform', 'region',
                // Only offers a buyer can choose: active and with keys in stock,
                // cheapest first, each with its seller and stock count.
                'offers' => fn ($query) => $query
                    ->where('is_active', true)
                    ->whereHas('availableKeys')
                    ->withCount('availableKeys')
                    ->with('seller')
                    ->orderBy('price_cents')
                    ->orderBy('id'),   // same price: a fixed order, matching cheapest_offer_id on cards
            ])
            ->where('products.slug', $slug)
            ->firstOrFail();   // no product -> 404

        return new ProductDetailResource($product);
    }
}
