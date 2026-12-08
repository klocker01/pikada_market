<?php

namespace App\Services;

use App\Enums\KeyStatus;
use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Models\LicenseKey;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Payments\PaymentGateway;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Turns a cart into a paid order with delivered keys: the most important
 * code of the shop. Everything happens in ONE database transaction, so it is
 * all-or-nothing: either the order is paid AND every key is delivered, or
 * nothing changes at all.
 *
 * Steps:
 *  1. Same idempotency key as an earlier request -> return that order.
 *  2. Create the order (pending). This claims the idempotency key.
 *  3. Per cart line: load the price FROM THE DATABASE (never trust the browser),
 *     check it matches what the buyer saw, and lock enough free keys.
 *  4. Charge the total through the PaymentGateway.
 *  5. Save order items, mark the keys as sold to them, mark the order paid.
 *  Any problem in 3-4 throws a CheckoutException -> rollback.
 *
 * Django equivalent: a service function wrapped in transaction.atomic(),
 * using select_for_update(skip_locked=True) for the keys.
 */
class CheckoutService
{
    public function __construct(
        // Laravel's service container passes the gateway bound in AppServiceProvider.
        private readonly PaymentGateway $payments,
    ) {}

    /**
     * @param  list<array{offer_id: int, quantity: int, unit_price_cents: int}>  $lines
     *
     * @throws CheckoutException
     */
    public function checkout(User $user, array $lines, string $paymentMethod, string $idempotencyKey): CheckoutResult
    {
        // 1. Repeated request (double click, network retry): don't charge twice.
        $existing = $user->orders()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return new CheckoutResult($existing, replayed: true);
        }

        try {
            $order = DB::transaction(fn () => $this->placeOrder($user, $lines, $paymentMethod, $idempotencyKey));
        } catch (UniqueConstraintViolationException) {
            // Two identical requests arrived at the same moment. Both passed
            // step 1, but the unique index on (user_id, idempotency_key) let
            // only the first INSERT through; this one waited and then failed.
            // Answer with the order the first request created.
            $order = $user->orders()->where('idempotency_key', $idempotencyKey)->firstOrFail();

            return new CheckoutResult($order, replayed: true);
        }

        $this->updateSalesCounters($order);

        return new CheckoutResult($order, replayed: false);
    }

    /** Steps 2-5. Runs inside the transaction; any exception rolls it all back. */
    private function placeOrder(User $user, array $lines, string $paymentMethod, string $idempotencyKey): Order
    {
        // 2. Create the order first, so a parallel duplicate request is stopped
        //    by the unique index before it touches any keys.
        $order = $user->orders()->create([
            'status' => OrderStatus::Pending,
            'total_cents' => 0,   // set in step 5
            'currency' => CartService::CURRENCY,
            'idempotency_key' => $idempotencyKey,
        ]);

        // 3. Check every line and reserve its keys.
        $offers = Offer::query()
            ->with(['product', 'seller'])
            ->whereIn('id', array_column($lines, 'offer_id'))
            ->get()
            ->keyBy('id');

        $reservedKeys = [];   // offer id => the locked keys for that line
        $totalCents = 0;

        foreach ($lines as $line) {
            $offer = $offers->get($line['offer_id']);

            if (! $offer || ! $offer->is_active) {
                throw CheckoutException::offerUnavailable();
            }
            // The browser sends the price it showed. If it differs, the buyer
            // must see the new price first. (We never charge the browser's
            // number: the total below uses only database prices.)
            if ($offer->price_cents !== $line['unit_price_cents']) {
                throw CheckoutException::priceChanged($offer->product->title);
            }

            $keys = $this->lockAvailableKeys($offer, $line['quantity']);
            if ($keys->count() < $line['quantity']) {
                throw CheckoutException::outOfStock($offer->product->title);
            }

            $reservedKeys[$offer->id] = $keys;
            $totalCents += $offer->price_cents * $line['quantity'];
        }

        // 4. Charge. A decline throws -> rollback -> the keys stay available.
        $payment = $this->payments->charge($totalCents, $order->currency, $paymentMethod, "Pikada Market order #{$order->id}");
        if (! $payment->successful) {
            throw CheckoutException::paymentDeclined($payment->message);
        }

        // 5. Deliver: one order item per line (with a snapshot of title,
        //    seller and price), and its keys marked as sold to that item.
        foreach ($lines as $line) {
            $offer = $offers->get($line['offer_id']);

            $item = $order->items()->create([
                'offer_id' => $offer->id,
                'product_id' => $offer->product_id,
                'product_title' => $offer->product->title,
                'seller_name' => $offer->seller->name,
                'unit_price_cents' => $offer->price_cents,
                'quantity' => $line['quantity'],
            ]);

            LicenseKey::whereKey($reservedKeys[$offer->id]->modelKeys())->update([
                'status' => KeyStatus::Sold->value,
                'order_item_id' => $item->id,
                'sold_at' => now(),
            ]);
        }

        $order->update([
            'status' => OrderStatus::Paid,
            'total_cents' => $totalCents,
            'payment_reference' => $payment->reference,
            'paid_at' => now(),
        ]);

        return $order;
    }

    /**
     * Locks free keys of an offer until the transaction ends:
     *   SELECT id FROM license_keys WHERE offer_id = ? AND status = 'available'
     *   ORDER BY id LIMIT ? FOR UPDATE SKIP LOCKED
     *
     * - FOR UPDATE: no other checkout can take these rows until we finish.
     * - SKIP LOCKED: rows another checkout locked right now are skipped, not
     *   waited for. Two buyers at the same moment get DIFFERENT keys, and
     *   nobody waits in a queue.
     *
     * @return Collection<int, LicenseKey>
     */
    private function lockAvailableKeys(Offer $offer, int $quantity): Collection
    {
        return LicenseKey::query()
            ->where('offer_id', $offer->id)
            ->where('status', KeyStatus::Available)
            ->orderBy('id')
            ->limit($quantity)
            ->lock('for update skip locked')
            ->get(['id']);   // only ids: the codes are not needed (or decrypted) here
    }

    /**
     * "Sold" counters used for sorting by popularity. Done AFTER the
     * transaction on purpose: they are statistics, not money, and updating
     * shared product rows inside the transaction would make parallel
     * checkouts wait for each other.
     */
    private function updateSalesCounters(Order $order): void
    {
        foreach ($order->items()->with('offer')->get() as $item) {
            Product::whereKey($item->product_id)->increment('sold_count', $item->quantity);
            Seller::whereKey($item->offer->seller_id)->increment('sales_count', $item->quantity);
        }
    }
}
