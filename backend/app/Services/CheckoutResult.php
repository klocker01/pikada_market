<?php

namespace App\Services;

use App\Models\Order;

/**
 * What CheckoutService returns: the order, and whether it already existed
 * (the same request was sent twice, e.g. a double click).
 */
final readonly class CheckoutResult
{
    public function __construct(
        public Order $order,
        public bool $replayed,
    ) {}
}
