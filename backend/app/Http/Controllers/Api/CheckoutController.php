<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;

/**
 * POST /api/checkout (login required): pay and receive the keys.
 *
 * Answers:
 *  201 the new paid order, with its keys
 *  200 the same order again (repeated request with the same idempotency key)
 *  409 out_of_stock | price_changed | offer_unavailable, plus the fresh cart
 *  402 payment_declined
 *  422 invalid input, 401 not logged in, 429 too many checkouts
 */
class CheckoutController extends Controller
{
    public function __invoke(CheckoutRequest $request, CheckoutService $checkout, CartService $cart): JsonResponse
    {
        try {
            $result = $checkout->checkout(
                $request->user(),
                $request->lines(),
                $request->validated('payment_method'),
                $request->validated('idempotency_key'),
            );
        } catch (CheckoutException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => $e->reason,
                // Current prices and stock, so the frontend can show what changed.
                'cart' => $cart->quote($request->lines()),
            ], $e->status);
        }

        $order = $result->order->load(['items.product', 'items.licenseKeys']);

        return (new OrderResource($order))
            ->response()
            ->setStatusCode($result->replayed ? 200 : 201);
    }
}
