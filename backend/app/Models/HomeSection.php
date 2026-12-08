<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One block of the homepage (banner, carousel...). The frontend renders
 * whatever sections the backend returns, in their `position` order.
 */
#[Fillable(['type', 'title', 'source', 'settings', 'position', 'is_active'])]
class HomeSection extends Model
{
    protected function casts(): array
    {
        return [
            'settings' => 'array',   // JSON column <-> PHP array (Django: models.JSONField)
            'is_active' => 'boolean',
        ];
    }
}
