<?php

namespace App\Enums;

/**
 * Lifecycle of an order (Django equivalent: models.TextChoices).
 * Pending = created inside the checkout but not paid yet; Paid = keys delivered.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
}
