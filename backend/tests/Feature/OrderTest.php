<?php

/*
| GET /api/orders and GET /api/orders/{id}: order history and key access.
*/

use App\Models\Offer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/** Buys $quantity keys of $offer as $user through the real checkout; returns the order id. */
function buy(User $user, Offer $offer, int $quantity = 1): int
{
    Sanctum::actingAs($user);

    return test()->postJson('/api/checkout', checkoutPayload([cartLine($offer, $quantity)]))
        ->assertCreated()
        ->json('data.id');
}

it('lists only my own orders, newest first, without key codes', function () {
    $me = User::factory()->create();
    $someoneElse = User::factory()->create();
    $offer = offerWithKeys(keys: 10);

    $older = buy($me, $offer);
    buy($someoneElse, $offer);
    $newer = buy($me, $offer, quantity: 2);

    Sanctum::actingAs($me);
    $response = $this->getJson('/api/orders')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.id', $newer)
        ->assertJsonPath('data.0.item_count', 2)
        ->assertJsonPath('data.1.id', $older)
        ->assertJsonMissingPath('data.0.items.0.keys');

    expect($response->getContent())->not->toContain('PIKA-');
});

it('shows my order with its keys', function () {
    $me = User::factory()->create();
    $orderId = buy($me, offerWithKeys(keys: 3), quantity: 2);

    $this->getJson("/api/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('data.id', $orderId)
        ->assertJsonCount(2, 'data.items.0.keys');
});

it("hides other users' orders with 404 (no IDOR)", function () {
    $victim = User::factory()->create();
    $orderId = buy($victim, offerWithKeys());

    Sanctum::actingAs(User::factory()->create());   // the attacker, guessing order ids

    $response = $this->getJson("/api/orders/{$orderId}")->assertNotFound();
    expect($response->getContent())->not->toContain('PIKA-');
});

it('requires login for orders', function () {
    $this->getJson('/api/orders')->assertUnauthorized();
    $this->getJson('/api/orders/1')->assertUnauthorized();
});

it('answers 404 for unknown or non-numeric order ids', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/orders/999999')->assertNotFound();
    $this->getJson('/api/orders/abc')->assertNotFound();
});
