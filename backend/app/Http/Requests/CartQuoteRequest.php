<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates POST /api/cart/quote:
 *   {"items": [{"offer_id": 12, "quantity": 2}, ...]}
 */
class CartQuoteRequest extends FormRequest
{
    /** Limits per cart. They also cap how many keys one order can take. */
    public const MAX_LINES = 20;

    public const MAX_QUANTITY = 5;

    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:'.self::MAX_LINES],   // an empty cart is allowed here
            'items.*.offer_id' => ['required', 'integer', 'min:1', 'distinct'],   // each offer once
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /** @return list<array{offer_id: int, quantity: int}> */
    public function lines(): array
    {
        return array_map(fn (array $item) => [
            'offer_id' => (int) $item['offer_id'],
            'quantity' => (int) $item['quantity'],
        ], $this->validated('items'));
    }
}
