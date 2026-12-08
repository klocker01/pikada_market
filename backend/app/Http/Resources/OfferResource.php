<?php

namespace App\Http\Resources;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One seller's offer on the product page. Never contains key codes:
 * those are only revealed to the buyer after payment.
 *
 * @mixin Offer
 */
class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price_cents' => $this->price_cents,
            'stock' => (int) $this->available_keys_count,   // from ->withCount('availableKeys')
            'seller' => [
                'name' => $this->seller->name,
                'slug' => $this->seller->slug,
                'rating' => $this->seller->rating,
                'sales_count' => $this->seller->sales_count,
            ],
        ];
    }
}
