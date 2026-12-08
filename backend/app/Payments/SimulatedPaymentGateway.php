<?php

namespace App\Payments;

use Illuminate\Support\Str;

/**
 * Fake payments for the demo. No card data, no money.
 *
 * The buyer picks the outcome with a button ("Pay successfully" / "Simulate a
 * decline"), which sends one of the two payment methods below. This mirrors
 * Stripe's test mode, where special test cards always succeed or always fail.
 */
class SimulatedPaymentGateway implements PaymentGateway
{
    public const SUCCESS = 'simulated_success';

    public const DECLINE = 'simulated_decline';

    public const PAYMENT_METHODS = [self::SUCCESS, self::DECLINE];

    public function charge(int $amountCents, string $currency, string $paymentMethod, string $description): PaymentResult
    {
        if ($paymentMethod === self::DECLINE) {
            return PaymentResult::declined('Payment declined (simulated). No money was charged.');
        }

        // A reference number like a real provider would return, e.g. "SIM-4K9QX2M7B1ZD".
        return PaymentResult::success('SIM-'.Str::upper(Str::random(12)));
    }
}
