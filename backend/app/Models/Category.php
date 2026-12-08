<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Product category, e.g. "Games" or "Gift Cards".
 *
 * #[Fillable] lists the columns that may be set in bulk, e.g. Category::create([...]).
 * Anything not listed is ignored, which protects against users sending extra
 * fields (Django equivalent: the `fields = [...]` list of a ModelForm).
 */
#[Fillable(['name', 'slug', 'icon', 'position'])]
class Category extends Model
{
    use HasFactory;

    /**
     * Django: the reverse side of Product.category = ForeignKey(..., related_name="products").
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
