<?php

namespace App\Models;

use App\Models\Builders\ProductBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A product = one game/card on one platform in one region.
 * The table structure is in the migration create_products_table.
 *
 * Store queries (search, filters, sorting, prices) live in ProductBuilder:
 * Product::query()->withPricing()->search('star')->...
 */
#[UseEloquentBuilder(ProductBuilder::class)]
#[Fillable([
    'name', 'title', 'slug', 'description', 'category_id', 'platform_id', 'region_id',
    'publisher', 'developer', 'release_date', 'cover_url', 'msrp_cents', 'sold_count',
])]
class Product extends Model
{
    use HasFactory;

    /**
     * "Casts" convert database values to PHP types when reading, and back when saving.
     * Django equivalent: choosing DateField / IntegerField on the model.
     */
    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'msrp_cents' => 'integer',
            'sold_count' => 'integer',
        ];
    }

    /**
     * Full URL of the cover picture. Generated covers are stored as a path
     * ("/api/covers/x.svg"), so the API's own address is added in front.
     */
    public function coverUrl(): string
    {
        $path = $this->cover_url ?? "/api/covers/{$this->slug}.svg";

        return str_starts_with($path, '/') ? url($path) : $path;
    }

    /**
     * Django: category = models.ForeignKey(Category, ...).
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Platform, $this> */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * All sellers' offers for this product (Django: product.offers.all()).
     *
     * @return HasMany<Offer, $this>
     */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }
}
