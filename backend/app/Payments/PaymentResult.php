<?php

namespace App\Payments;

/**
 * The answer of a payment gateway: approved (with the provider's reference
 * number) or declined (with a message for the buyer).
 * "readonly" = the values can't be changed after creation (like a frozen dataclass).
 */
final readonly class PaymentResult
{
    private function __construct(
        public bool $successful,
        public ?string $reference,
        public ?string $message,
    ) {}

    public static function success(string $reference): self
    {
        return new self(true, $reference, null);
    }

    public static function declined(string $message): self
    {
        return new self(false, null, $message);
    }
}
