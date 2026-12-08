<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;

/**
 * The product page: everything from the card plus details and the list of
 * seller offers (cheapest first) so buyers can compare.
 *
 * @mixin Product
 */
class ProductDetailResource extends ProductCardResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'publisher' => $this->publisher,
            'developer' => $this->developer,
            'release_date' => $this->release_date?->toDateString(),
            'offers' => OfferResource::collection($this->whenLoaded('offers')),
        ];
    }
}
