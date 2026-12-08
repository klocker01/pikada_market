<?php

namespace App\Http\Requests;

use App\Payments\SimulatedPaymentGateway;
use Illuminate\Validation\Rule;

/**
 * Validates POST /api/checkout:
 *   {
 *     "items": [{"offer_id": 12, "quantity": 2, "unit_price_cents": 1999}],
 *     "payment_method": "simulated_success",            (or "simulated_decline")
 *     "idempotency_key": "6f1c...-uuid"                  (new UUID per checkout attempt)
 *   }
 * unit_price_cents is the price the buyer SAW. It is only compared, never charged.
 */
class CheckoutRequest extends CartQuoteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINES],   // can't pay for an empty cart
            'items.*.unit_price_cents' => ['required', 'integer', 'min:0'],
            'payment_method' => ['required', 'string', Rule::in(SimulatedPaymentGateway::PAYMENT_METHODS)],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }

    /** @return list<array{offer_id: int, quantity: int, unit_price_cents: int}> */
    public function lines(): array
    {
        return array_map(fn (array $item) => [
            'offer_id' => (int) $item['offer_id'],
            'quantity' => (int) $item['quantity'],
            'unit_price_cents' => (int) $item['unit_price_cents'],
        ], $this->validated('items'));
    }
}
