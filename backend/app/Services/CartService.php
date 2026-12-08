<?php

namespace App\Services;

use App\Models\Offer;

/**
 * Prices a cart with the CURRENT data from the database.
 *
 * The cart itself lives in the browser (localStorage) and only stores
 * offer ids and quantities. Before showing the cart or paying, the frontend
 * asks this service for fresh prices and stock, because they may have changed.
 */
class CartService
{
    public const CURRENCY = 'EUR';

    /**
     * @param  list<array{offer_id: int, quantity: int}>  $lines
     * @return array{items: list<array<string, mixed>>, total_cents: int, currency: string, can_checkout: bool}
     */
    public function quote(array $lines): array
    {
        // One query for all offers (+ one per relation), not one per cart line.
        $offers = Offer::query()
            ->with(['product.platform', 'product.region', 'seller'])
            ->withCount('availableKeys')
            ->whereIn('id', array_column($lines, 'offer_id'))
            ->get()
            ->keyBy('id');

        $items = [];
        $totalCents = 0;

        foreach ($lines as $line) {
            $offer = $offers->get($line['offer_id']);
            $problem = $this->problemWith($offer, $line['quantity']);
            $lineTotal = $offer ? $offer->price_cents * $line['quantity'] : 0;

            if ($problem === null) {
                $totalCents += $lineTotal;
            }

            $items[] = [
                'offer_id' => $line['offer_id'],
                'quantity' => $line['quantity'],
                'unit_price_cents' => $offer?->price_cents,
                'line_total_cents' => $lineTotal,
                'stock' => $offer?->is_active ? (int) $offer->available_keys_count : 0,
                'problem' => $problem,   // null = OK, else: unavailable | sold_out | not_enough_stock
                'product' => $offer ? [
                    'slug' => $offer->product->slug,
                    'title' => $offer->product->title,
                    'cover_url' => $offer->product->coverUrl(),
                    'platform' => $offer->product->platform->name,
                    'region' => $offer->product->region->name,
                ] : null,
                'seller' => $offer ? ['name' => $offer->seller->name, 'slug' => $offer->seller->slug] : null,
            ];
        }

        return [
            'items' => $items,
            'total_cents' => $totalCents,
            'currency' => self::CURRENCY,
            'can_checkout' => $items !== [] && collect($items)->every(fn (array $item) => $item['problem'] === null),
        ];
    }

    private function problemWith(?Offer $offer, int $quantity): ?string
    {
        return match (true) {
            $offer === null || ! $offer->is_active => 'unavailable',
            $offer->available_keys_count === 0 => 'sold_out',
            $offer->available_keys_count < $quantity => 'not_enough_stock',
            default => null,
        };
    }
}
