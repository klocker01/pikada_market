<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of a category, platform or region: {"slug": "steam", "name": "Steam"}.
 * Categories also include their icon name.
 *
 * API Resources decide exactly which fields leave the server.
 * Django equivalent: a DRF serializer (output side).
 */
class LookupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'icon' => $this->when($this->resource instanceof Category, fn () => $this->icon),
        ];
    }
}
