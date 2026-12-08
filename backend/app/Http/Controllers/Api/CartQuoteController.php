<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartQuoteRequest;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;

/**
 * POST /api/cart/quote: fresh prices and stock for the cart in the browser.
 * No login needed: guests can fill a cart and log in only to pay.
 * (POST, not GET, because the cart is sent in the request body.)
 */
class CartQuoteController extends Controller
{
    public function __invoke(CartQuoteRequest $request, CartService $cart): JsonResponse
    {
        return response()->json(['data' => $cart->quote($request->lines())]);
    }
}
