<?php

namespace App\Payments;

/**
 * Anything that can charge a buyer. The checkout only talks to this interface,
 * so the simulated gateway could be replaced by Stripe without changing
 * the checkout code: only the binding in AppServiceProvider would change.
 *
 * Django equivalent: a pluggable backend chosen in settings,
 * like EMAIL_BACKEND = "django.core.mail.backends.smtp.EmailBackend".
 */
interface PaymentGateway
{
    /**
     * Charge the buyer. A normal decline is not an error: it returns
     * PaymentResult::declined(...) instead of throwing.
     */
    public function charge(int $amountCents, string $currency, string $paymentMethod, string $description): PaymentResult;
}
