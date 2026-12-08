<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LookupResource;
use App\Models\Builders\ProductBuilder;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Region;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/catalog/filters
 * Everything the store's filter panel needs. It comes from the backend, so
 * adding a platform or region in the database shows up without frontend changes.
 */
class CatalogFilterController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $priceRange = Offer::query()
            ->where('is_active', true)
            ->whereHas('availableKeys')
            ->selectRaw('MIN(price_cents) AS min_cents, MAX(price_cents) AS max_cents')
            ->toBase()   // plain result row, not an Offer model
            ->first();

        return response()->json([
            'data' => [
                'categories' => LookupResource::collection(Category::orderBy('position')->get()),
                'platforms' => LookupResource::collection(Platform::orderBy('id')->get()),
                'regions' => LookupResource::collection(Region::orderBy('id')->get()),
                'price' => [
                    'min_cents' => (int) $priceRange->min_cents,
                    'max_cents' => (int) $priceRange->max_cents,
                ],
                'sorts' => collect(ProductBuilder::SORTS)
                    ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                    ->values(),
            ],
        ]);
    }
}
