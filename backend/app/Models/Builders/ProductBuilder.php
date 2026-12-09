<?php

namespace App\Models\Builders;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Custom query builder for products: all store queries (search, filters,
 * sorting, prices) in one place.
 *
 * Django equivalent: a custom QuerySet, used as
 *     Product.objects.with_pricing().search("star").on_platforms(["steam"])
 * Here:
 *     Product::query()->withPricing()->search('star')->onPlatforms(['steam'])
 *
 * Every method returns the builder, so calls can be chained.
 *
 * @extends Builder<Product>
 */
class ProductBuilder extends Builder
{
    /**
     * Minimum pg_trgm "strict word similarity" (0..1) for a typo match.
     * It compares a typed word with WHOLE words of the title. Measured per word:
     *  - real typos: "ded"->Dead 0.29, "crwn"->Crown 0.38, "hollw"->Hollow 0.44
     *  - false matches: "star"->Steam 0.22, "stars"->Steam 0.20, "pixel"->Pirate 0.18
     * 0.25 sits between the two groups. (The non-strict word_similarity gave
     * 0.40 for BOTH "star"->Steam and "crwn"->Crown, so it could not tell them apart.)
     */
    public const SIMILARITY_THRESHOLD = 0.25;

    /** Allowed values of the "sort" parameter, with labels for the frontend. */
    public const SORTS = [
        'relevance' => 'Best match',
        'popular' => 'Most popular',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'newest' => 'Newest first',
        'discount' => 'Biggest discount',
    ];

    /**
     * Adds three computed columns to each product:
     *  - min_price_cents: cheapest active offer that still has keys (null = sold out)
     *  - cheapest_offer_id: that offer's id, so a card can add it to the cart
     *    (same price -> lower id, the same order as the product page)
     *  - offers_in_stock: how many sellers can deliver right now
     *
     * SQL idea: LEFT JOIN (SELECT product_id, MIN(price), COUNT(*) FROM offers
     *           WHERE active AND has available keys GROUP BY product_id) AS pricing
     * Django idea: .annotate(min_price=Min("offers__price_cents", filter=Q(...)))
     */
    public function withPricing(): static
    {
        $pricing = Offer::query()
            ->select('product_id')
            ->selectRaw('MIN(price_cents) AS min_price_cents')
            // PostgreSQL: sort the group's offer ids by price, take the first.
            ->selectRaw('(ARRAY_AGG(id ORDER BY price_cents, id))[1] AS cheapest_offer_id')
            ->selectRaw('COUNT(*) AS offers_in_stock')
            ->where('is_active', true)
            ->whereHas('availableKeys')
            ->groupBy('product_id');

        return $this->leftJoinSub($pricing, 'pricing', 'pricing.product_id', '=', 'products.id')
            ->addSelect('products.*', 'pricing.min_price_cents', 'pricing.cheapest_offer_id')
            ->addSelect(DB::raw('COALESCE(pricing.offers_in_stock, 0) AS offers_in_stock'));
    }

    /**
     * Typo-tolerant search by title. The term is split into words, and EVERY
     * word must match the title in one of two ways:
     *  - it appears inside the title (partial names: "star" -> "Starfall"), or
     *  - it is similar to a word of the title (typos: "strfall" -> "Starfall"),
     *    using pg_trgm's "<<%" (strict word similarity) operator.
     * Matching word by word (instead of the whole phrase) stops one common
     * word like "steam" from matching every Steam product.
     * Both conditions can use the GIN trigram index on products.title.
     */
    public function search(string $term): static
    {
        $words = self::words($term);
        if ($words === []) {
            return $this;
        }

        // The "<<%" operator reads its threshold from this Postgres setting.
        // It is set per database session; PHP opens one connection per request.
        $this->getConnection()->statement(
            "SELECT set_config('pg_trgm.strict_word_similarity_threshold', ?, false)",
            [(string) self::SIMILARITY_THRESHOLD],
        );

        foreach ($words as $word) {
            $this->where(function (Builder $query) use ($word) {
                $query->where('products.title', 'ilike', '%'.self::escapeLike($word).'%')
                    ->orWhereRaw('? <<% products.title', [$word]);
            });
        }

        return $this;
    }

    /** Django: .filter(category__slug=slug) */
    public function inCategory(?string $slug): static
    {
        return $slug ? $this->whereRelation('category', 'slug', $slug) : $this;
    }

    /** @param list<string> $slugs  Django: .filter(platform__slug__in=slugs) */
    public function onPlatforms(array $slugs): static
    {
        return $slugs ? $this->whereHas('platform', fn ($query) => $query->whereIn('slug', $slugs)) : $this;
    }

    /** @param list<string> $slugs */
    public function inRegions(array $slugs): static
    {
        return $slugs ? $this->whereHas('region', fn ($query) => $query->whereIn('slug', $slugs)) : $this;
    }

    /** Filters by the cheapest in-stock price. Needs withPricing(). Sold-out products drop out. */
    public function priceBetween(?int $minCents, ?int $maxCents): static
    {
        return $this
            ->when($minCents !== null, fn ($query) => $query->where('pricing.min_price_cents', '>=', $minCents))
            ->when($maxCents !== null, fn ($query) => $query->where('pricing.min_price_cents', '<=', $maxCents));
    }

    /** Only products that at least one seller can deliver now. Needs withPricing(). */
    public function onlyInStock(): static
    {
        return $this->whereNotNull('pricing.min_price_cents');
    }

    /**
     * Applies one of the SORTS. Price/discount sorts need withPricing().
     * "NULLS LAST" keeps sold-out products (no price) at the end.
     * products.id is always the last tie-breaker, so pages never overlap.
     */
    public function sortBy(string $sort, string $searchTerm = ''): static
    {
        match ($sort) {
            'relevance' => $searchTerm !== '' ? $this->orderByRelevance($searchTerm) : $this->orderByDesc('products.sold_count'),
            'price_asc' => $this->orderByRaw('pricing.min_price_cents ASC NULLS LAST'),
            'price_desc' => $this->orderByRaw('pricing.min_price_cents DESC NULLS LAST'),
            'newest' => $this->orderByRaw('products.release_date DESC NULLS LAST'),
            'discount' => $this->orderByRaw(
                '(products.msrp_cents - pricing.min_price_cents)::float / NULLIF(products.msrp_cents, 0) DESC NULLS LAST'
            ),
            default => $this->orderByDesc('products.sold_count'), // "popular"
        };

        return $this->orderBy('products.id');
    }

    /**
     * Best matches first:
     *  1. titles that START with the whole term,
     *  2. titles that contain more of the typed words exactly (not just similar),
     *  3. the highest trigram similarity of the WHOLE title to the term
     *     (extra words lower it, so "Starfall Odyssey Steam Key" beats
     *     "Starfall Odyssey 5,000 Star Crystals Steam Key" for "starfall steam"),
     *  4. the most sold.
     */
    private function orderByRelevance(string $term): static
    {
        $words = self::words($term);
        $exactWordHits = implode(' + ', array_fill(0, count($words), '(products.title ILIKE ?)::int'));
        $exactWordPatterns = array_map(fn (string $word) => '%'.self::escapeLike($word).'%', $words);

        return $this
            ->orderByRaw('(products.title ILIKE ?) DESC', [self::escapeLike(trim($term)).'%'])
            ->orderByRaw("({$exactWordHits}) DESC", $exactWordPatterns)
            ->orderByRaw('similarity(?, products.title) DESC', [trim($term)])
            ->orderByDesc('products.sold_count');
    }

    /**
     * "  Starfall   steam " -> ["Starfall", "steam"] (max 8 words, to keep the query small).
     *
     * @return list<string>
     */
    private static function words(string $term): array
    {
        $words = preg_split('/\s+/', trim($term), -1, PREG_SPLIT_NO_EMPTY);

        return array_slice($words, 0, 8);
    }

    /**
     * In LIKE patterns, "%" and "_" are wildcards. A user searching "100%"
     * must not get "match anything", so they are escaped with a backslash.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
