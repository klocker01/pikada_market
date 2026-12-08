<?php

namespace App\Http\Requests;

use App\Models\Builders\ProductBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the query string of GET /api/products, e.g.
 *   /api/products?q=star&platform=steam,xbox&min_price_cents=500&sort=price_asc&page=2
 *
 * Laravel runs these rules BEFORE the controller. If they fail it answers
 * 422 with the error messages, so the controller only sees valid input.
 * Django equivalent: a Form / DRF serializer with is_valid().
 */
class ProductIndexRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 24;

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
            'platform' => ['nullable', 'string', 'max:300'],     // comma-separated slugs
            'region' => ['nullable', 'string', 'max:300'],       // comma-separated slugs
            'min_price_cents' => ['nullable', 'integer', 'min:0'],
            'max_price_cents' => ['nullable', 'integer', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(array_keys(ProductBuilder::SORTS))],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ];
    }

    public function searchTerm(): string
    {
        return trim((string) $this->input('q', ''));
    }

    /** Default order: best match when searching, otherwise most popular. */
    public function sort(): string
    {
        return $this->input('sort') ?? ($this->searchTerm() !== '' ? 'relevance' : 'popular');
    }

    /**
     * "steam, xbox,,steam" -> ["steam", "xbox"]
     *
     * @return list<string>
     */
    public function slugList(string $key): array
    {
        $parts = array_map('trim', explode(',', (string) $this->input($key, '')));

        return array_values(array_unique(array_filter($parts)));
    }

    public function centsOrNull(string $key): ?int
    {
        return $this->filled($key) ? $this->integer($key) : null;
    }
}
