<?php

namespace App\Enums;

/**
 * Lifecycle of a license key.
 * A PHP "backed enum": a fixed set of named values stored as strings.
 * Django equivalent: class KeyStatus(models.TextChoices).
 */
enum KeyStatus: string
{
    case Available = 'available';
    case Sold = 'sold';
}
