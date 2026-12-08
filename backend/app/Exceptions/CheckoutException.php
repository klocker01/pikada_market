<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A checkout that can't be completed for a reason the buyer can fix
 * (stock, price, payment). Thrown inside the checkout transaction, so the
 * database rolls back: no order is saved and no key is sold.
 *
 * $reason is a stable machine-readable code for the frontend;
 * $status is the HTTP status of the answer.
 */
class CheckoutException extends RuntimeException
{
    private function __construct(
        public readonly string $reason,
        string $message,
        public readonly int $status,
    ) {
        parent::__construct($message);
    }

    public static function offerUnavailable(): self
    {
        return new self('offer_unavailable', 'An item in your cart is no longer sold. Please remove it.', 409);
    }

    public static function priceChanged(string $productTitle): self
    {
        return new self('price_changed', "The price of \"{$productTitle}\" has changed. Please review your cart.", 409);
    }

    public static function outOfStock(string $productTitle): self
    {
        return new self('out_of_stock', "Not enough keys left for \"{$productTitle}\".", 409);
    }

    /** 402 = "Payment Required": the standard HTTP status for a failed payment. */
    public static function paymentDeclined(string $message): self
    {
        return new self('payment_declined', $message, 402);
    }
}
