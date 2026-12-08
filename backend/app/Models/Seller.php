<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A (fictional) seller on the marketplace.
 */
#[Fillable(['name', 'slug', 'rating', 'sales_count'])]
class Seller extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rating' => 'float',          // positive feedback in %, e.g. 98.7
            'sales_count' => 'integer',
        ];
    }

    /** @return HasMany<Offer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }
}
