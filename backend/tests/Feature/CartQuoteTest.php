<?php

/*
| POST /api/cart/quote: fresh prices and stock for the browser's cart.
*/

it('prices the cart with current database prices', function () {
    $game = offerWithKeys(priceCents: 1500, keys: 4);
    $card = offerWithKeys(priceCents: 2000, keys: 2);

    $this->postJson('/api/cart/quote', ['items' => [
        ['offer_id' => $game->id, 'quantity' => 2],
        ['offer_id' => $card->id, 'quantity' => 1],
    ]])
        ->assertOk()
        ->assertJsonPath('data.items.0.unit_price_cents', 1500)
        ->assertJsonPath('data.items.0.line_total_cents', 3000)
        ->assertJsonPath('data.items.0.stock', 4)
        ->assertJsonPath('data.items.0.problem', null)
        ->assertJsonPath('data.items.0.product.title', $game->product->title)
        ->assertJsonPath('data.items.0.seller.name', $game->seller->name)
        ->assertJsonPath('data.total_cents', 5000)
        ->assertJsonPath('data.currency', 'EUR')
        ->assertJsonPath('data.can_checkout', true);
});

it('flags lines that can not be bought, and leaves them out of the total', function () {
    $ok = offerWithKeys(priceCents: 1000, keys: 3);
    $inactive = offerWithKeys(keys: 3, attributes: ['is_active' => false]);
    $soldOut = offerWithKeys(keys: 0);
    $lowStock = offerWithKeys(keys: 1);

    $this->postJson('/api/cart/quote', ['items' => [
        ['offer_id' => $ok->id, 'quantity' => 1],
        ['offer_id' => $inactive->id, 'quantity' => 1],
        ['offer_id' => $soldOut->id, 'quantity' => 1],
        ['offer_id' => $lowStock->id, 'quantity' => 2],
        ['offer_id' => 999999, 'quantity' => 1],
    ]])
        ->assertOk()
        ->assertJsonPath('data.items.0.problem', null)
        ->assertJsonPath('data.items.1.problem', 'unavailable')
        ->assertJsonPath('data.items.1.stock', 0)
        ->assertJsonPath('data.items.2.problem', 'sold_out')
        ->assertJsonPath('data.items.3.problem', 'not_enough_stock')
        ->assertJsonPath('data.items.4.problem', 'unavailable')
        ->assertJsonPath('data.items.4.product', null)
        ->assertJsonPath('data.total_cents', 1000)
        ->assertJsonPath('data.can_checkout', false);
});

it('accepts an empty cart', function () {
    $this->postJson('/api/cart/quote', ['items' => []])
        ->assertOk()
        ->assertJsonPath('data.total_cents', 0)
        ->assertJsonPath('data.can_checkout', false);
});

it('rejects invalid carts with 422', function (Closure $items) {
    $this->postJson('/api/cart/quote', ['items' => $items()])->assertUnprocessable();
})->with([
    'quantity 0' => fn () => [['offer_id' => 1, 'quantity' => 0]],
    'quantity above 5' => fn () => [['offer_id' => 1, 'quantity' => 6]],
    'same offer twice' => fn () => [['offer_id' => 1, 'quantity' => 1], ['offer_id' => 1, 'quantity' => 1]],
    'more than 20 lines' => fn () => array_map(fn ($id) => ['offer_id' => $id, 'quantity' => 1], range(1, 21)),
    'missing offer id' => fn () => [['quantity' => 1]],
]);
