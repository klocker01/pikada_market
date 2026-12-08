<?php

namespace App\Models;

use App\Enums\KeyStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * "Seller X sells product Y for Z cents". Its stock = its available license keys.
 */
#[Fillable(['product_id', 'seller_id', 'price_cents', 'is_active'])]
class Offer extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Seller, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /**
     * All keys of this offer, sold or not.
     *
     * @return HasMany<LicenseKey, $this>
     */
    public function licenseKeys(): HasMany
    {
        return $this->hasMany(LicenseKey::class);
    }

    /**
     * Only the keys that can still be sold = the stock.
     * Django: offer.license_keys.filter(status=KeyStatus.AVAILABLE)
     *
     * @return HasMany<LicenseKey, $this>
     */
    public function availableKeys(): HasMany
    {
        return $this->licenseKeys()->where('status', KeyStatus::Available);
    }
}
