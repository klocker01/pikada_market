<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One order line. Title, seller and price come from the snapshot saved at
 * checkout, so they never change. Expects 'product' to be loaded (it is null
 * if the product was deleted later).
 *
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_slug' => $this->product?->slug,
            'product_title' => $this->product_title,
            'cover_url' => $this->product?->coverUrl(),
            'seller_name' => $this->seller_name,
            'unit_price_cents' => $this->unit_price_cents,
            'quantity' => $this->quantity,
            'line_total_cents' => $this->unit_price_cents * $this->quantity,
            // The delivered keys, decrypted by the model's 'encrypted' cast.
            'keys' => $this->whenLoaded('licenseKeys', fn () => $this->licenseKeys->sortBy('id')->pluck('code')->values()),
        ];
    }
}
