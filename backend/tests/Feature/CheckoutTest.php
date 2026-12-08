<?php

/*
| POST /api/checkout: payment (simulated) and key delivery.
| The most important rules of the shop are tested here:
|   - buyers get exactly the keys they paid for, and nobody else gets them,
|   - prices come from the database, never from the browser,
|   - any failure leaves the database unchanged (all-or-nothing),
|   - a repeated request never charges or delivers twice.
*/

use App\Enums\KeyStatus;
use App\Models\LicenseKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;
use App\Payments\SimulatedPaymentGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->buyer = User::factory()->create();
    Sanctum::actingAs($this->buyer);   // logged in for every request in this file
});

function soldKeyCount(): int
{
    return LicenseKey::where('status', KeyStatus::Sold)->count();
}

// ---------------------------------------------------------------- success and delivery

it('charges the database price and delivers the keys to the buyer', function () {
    $offer = offerWithKeys(priceCents: 1500, keys: 3);

    $response = $this->postJson('/api/checkout', checkoutPayload([cartLine($offer, quantity: 2)]))
        ->assertCreated()
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.total_cents', 3000)
        ->assertJsonPath('data.items.0.quantity', 2)
        ->assertJsonPath('data.items.0.unit_price_cents', 1500)
        ->assertJsonCount(2, 'data.items.0.keys');

    $deliveredCodes = $response->json('data.items.0.keys');
    $soldKeys = LicenseKey::where('status', KeyStatus::Sold)->get();

    // The codes in the answer are exactly the keys now marked as sold to this order.
    expect($soldKeys)->toHaveCount(2)
        ->and($soldKeys->pluck('code')->sort()->values()->all())->toBe(collect($deliveredCodes)->sort()->values()->all())
        ->and($soldKeys->pluck('order_item_id')->unique()->all())->toBe([OrderItem::sole()->id])
        ->and($soldKeys->whereNull('sold_at'))->toBeEmpty()
        ->and($deliveredCodes[0])->toMatch('/^PIKA-[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/')
        ->and($offer->availableKeys()->count())->toBe(1);   // stock 3 -> 1

    $order = Order::sole();
    expect($order->user_id)->toBe($this->buyer->id)
        ->and($order->payment_reference)->toStartWith('SIM-')
        ->and($order->paid_at)->not->toBeNull();
});

it('buys several items in one order', function () {
    $game = offerWithKeys(priceCents: 1000, keys: 5);
    $card = offerWithKeys(priceCents: 2500, keys: 5);

    $this->postJson('/api/checkout', checkoutPayload([cartLine($game, 3), cartLine($card, 1)]))
        ->assertCreated()
        ->assertJsonPath('data.total_cents', 5500)
        ->assertJsonPath('data.item_count', 4)
        ->assertJsonCount(3, 'data.items.0.keys')
        ->assertJsonCount(1, 'data.items.1.keys');

    expect(soldKeyCount())->toBe(4);
});

it('never gives the same key to two buyers', function () {
    $offer = offerWithKeys(keys: 2);

    $first = $this->postJson('/api/checkout', checkoutPayload([cartLine($offer)]))->json('data.items.0.keys.0');

    Sanctum::actingAs(User::factory()->create());
    $second = $this->postJson('/api/checkout', checkoutPayload([cartLine($offer)]))->json('data.items.0.keys.0');

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/checkout', checkoutPayload([cartLine($offer)]))
        ->assertConflict()
        ->assertJsonPath('code', 'out_of_stock');

    expect($first)->not->toBe($second);
});

it('keeps a snapshot of title, seller and price in the order', function () {
    $offer = offerWithKeys(priceCents: 1500);
    $orderId = $this->postJson('/api/checkout', checkoutPayload([cartLine($offer)]))->json('data.id');
    $originalTitle = $offer->product->title;

    $offer->update(['price_cents' => 9999]);
    $offer->product->update(['title' => 'Renamed later']);

    $this->getJson("/api/orders/{$orderId}")
        ->assertJsonPath('data.items.0.unit_price_cents', 1500)
        ->assertJsonPath('data.items.0.product_title', $originalTitle);
});

it('counts the sale for product popularity and the seller', function () {
    $offer = offerWithKeys(keys: 3);
    $soldBefore = $offer->product->sold_count;
    $salesBefore = $offer->seller->sales_count;

    $this->postJson('/api/checkout', checkoutPayload([cartLine($offer, 2)]))->assertCreated();

    expect($offer->product->fresh()->sold_count)->toBe($soldBefore + 2)
        ->and($offer->seller->fresh()->sales_count)->toBe($salesBefore + 2);
});

// ---------------------------------------------------------------- prices come from the server

it('charges the gateway the total computed from database prices', function () {
    $game = offerWithKeys(priceCents: 1000);
    $card = offerWithKeys(priceCents: 1500);

    $this->mock(PaymentGateway::class)
        ->shouldReceive('charge')
        ->once()
        ->withArgs(fn (int $amount, string $currency) => $amount === 3500 && $currency === 'EUR')
        ->andReturn(PaymentResult::success('TEST-1'));

    $this->postJson('/api/checkout', checkoutPayload([cartLine($game, 2), cartLine($card, 1)]))->assertCreated();
});

it('refuses a tampered or outdated price without charging anything', function () {
    $offer = offerWithKeys(priceCents: 1500);
    $this->mock(PaymentGateway::class)->shouldNotReceive('charge');

    $this->postJson('/api/checkout', checkoutPayload([cartLine($offer, price: 1)]))
        ->assertConflict()
        ->assertJsonPath('code', 'price_changed')
        ->assertJsonPath('cart.items.0.unit_price_cents', 1500);   // the real price, for the frontend

    expect(Order::count())->toBe(0)->and(soldKeyCount())->toBe(0);
});

// ---------------------------------------------------------------- all-or-nothing

it('sells nothing when there are not enough keys', function () {
    $offer = offerWithKeys(keys: 2);

    $this->postJson('/api/checkout', checkoutPayload([cartLine($offer, quantity: 3)]))
        ->assertConflict()
        ->assertJsonPath('code', 'out_of_stock')
        ->assertJsonPath('cart.items.0.problem', 'not_enough_stock');

    expect(Order::count())->toBe(0)
        ->and($offer->availableKeys()->count())->toBe(2);
});

it('sells nothing when only one of several items fails', function () {
    $available = offerWithKeys(keys: 5);
    $soldOut = offerWithKeys(keys: 0);

    $this->postJson('/api/checkout', checkoutPayload([cartLine($available, 2), cartLine($soldOut, 1)]))
        ->assertConflict();

    expect(Order::count())->toBe(0)
        ->and(OrderItem::count())->toBe(0)
        ->and(soldKeyCount())->toBe(0);
});

it('refuses offers that are no longer sold', function () {
    $inactive = offerWithKeys(attributes: ['is_active' => false]);

    $this->postJson('/api/checkout', checkoutPayload([cartLine($inactive)]))
        ->assertConflict()
        ->assertJsonPath('code', 'offer_unavailable');

    $this->postJson('/api/checkout', checkoutPayload([['offer_id' => 999999, 'quantity' => 1, 'unit_price_cents' => 100]]))
        ->assertConflict()
        ->assertJsonPath('code', 'offer_unavailable');
});

it('saves nothing when the payment is declined', function () {
    $offer = offerWithKeys(keys: 3);

    $this->postJson('/api/checkout', checkoutPayload([cartLine($offer)], ['payment_method' => SimulatedPaymentGateway::DECLINE]))
        ->assertStatus(402)
        ->assertJsonPath('code', 'payment_declined');

    expect(Order::count())->toBe(0)
        ->and($offer->availableKeys()->count())->toBe(3);
});

// ---------------------------------------------------------------- double submit (idempotency)

it('does not charge twice when the same checkout is sent again', function () {
    $offer = offerWithKeys(keys: 5);
    $payload = checkoutPayload([cartLine($offer, 2)]);

    $first = $this->postJson('/api/checkout', $payload)->assertCreated();
    $again = $this->postJson('/api/checkout', $payload)->assertOk();   // 200: nothing new created

    expect($again->json('data.id'))->toBe($first->json('data.id'))
        ->and($again->json('data.items.0.keys'))->toBe($first->json('data.items.0.keys'))
        ->and(Order::count())->toBe(1)
        ->and(soldKeyCount())->toBe(2);
});

it('scopes idempotency keys per user', function () {
    $offer = offerWithKeys(keys: 5);
    $payload = checkoutPayload([cartLine($offer)]);

    $this->postJson('/api/checkout', $payload)->assertCreated();
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/checkout', $payload)->assertCreated();

    expect(Order::count())->toBe(2);
});

it('has a database constraint against two orders with the same idempotency key', function () {
    $order = ['status' => 'paid', 'total_cents' => 100, 'idempotency_key' => 'same-key'];
    $this->buyer->orders()->create($order);

    expect(fn () => $this->buyer->orders()->create($order))
        ->toThrow(UniqueConstraintViolationException::class);
});

// ---------------------------------------------------------------- access and input

it('requires login', function () {
    app('auth')->forgetGuards();   // undo the actingAs from beforeEach

    $this->postJson('/api/checkout', checkoutPayload([cartLine(offerWithKeys())]))->assertUnauthorized();
});

it('rejects invalid checkouts with 422', function (Closure $changes) {
    $offer = offerWithKeys();
    $payload = $changes(checkoutPayload([cartLine($offer)]));

    $this->postJson('/api/checkout', $payload)->assertUnprocessable();
    expect(Order::count())->toBe(0);
})->with([
    'empty cart' => fn (array $p) => [...$p, 'items' => []],
    'quantity above 5' => fn (array $p) => [...$p, 'items' => [[...$p['items'][0], 'quantity' => 6]]],
    'missing price' => fn (array $p) => [...$p, 'items' => [['offer_id' => $p['items'][0]['offer_id'], 'quantity' => 1]]],
    'unknown payment method' => fn (array $p) => [...$p, 'payment_method' => 'credit_card'],
    'missing idempotency key' => fn (array $p) => array_diff_key($p, ['idempotency_key' => true]),
    'idempotency key not a UUID' => fn (array $p) => [...$p, 'idempotency_key' => 'abc'],
]);

it('limits checkouts to 10 per minute per user', function () {
    $offer = offerWithKeys();
    $declined = fn () => checkoutPayload([cartLine($offer)], ['payment_method' => SimulatedPaymentGateway::DECLINE]);

    foreach (range(1, 10) as $attempt) {
        $this->postJson('/api/checkout', $declined())->assertStatus(402);
    }

    $this->postJson('/api/checkout', $declined())->assertTooManyRequests();
});
