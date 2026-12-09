<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product as shown on a card (store grid, carousels, search suggestions).
 * Expects a product loaded with ->withPricing() and its category/platform/region.
 *
 * @mixin Product
 */
class ProductCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $priceCents = $this->min_price_cents === null ? null : (int) $this->min_price_cents;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'title' => $this->title,
            'cover_url' => $this->coverUrl(),
            'category' => new LookupResource($this->whenLoaded('category')),
            'platform' => new LookupResource($this->whenLoaded('platform')),
            'region' => new LookupResource($this->whenLoaded('region')),
            'price_cents' => $priceCents,              // cheapest in-stock offer, null = sold out
            'cheapest_offer_id' => $this->cheapest_offer_id === null ? null : (int) $this->cheapest_offer_id, // for "add to cart" on cards
            'msrp_cents' => $this->msrp_cents,         // official price, shown crossed out
            'discount_percent' => $this->discountPercent($priceCents),
            'offer_count' => (int) $this->offers_in_stock,
            'in_stock' => $priceCents !== null,
        ];
    }

    /** -45% badge. Null when sold out or not cheaper than the official price. */
    private function discountPercent(?int $priceCents): ?int
    {
        if ($priceCents === null || $this->msrp_cents <= 0) {
            return null;
        }

        $percent = (int) round(($this->msrp_cents - $priceCents) * 100 / $this->msrp_cents);

        return $percent > 0 ? $percent : null;
    }
}
