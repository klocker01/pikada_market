<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The buyer's order history (login required).
 */
class OrderController extends Controller
{
    /** GET /api/orders: own orders, newest first, 10 per page, WITHOUT key codes. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()
            ->orders()
            ->with('items.product')
            ->orderByDesc('id')
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    /**
     * GET /api/orders/{id}: one order WITH its key codes.
     *
     * The query only searches the logged-in user's own orders, so someone
     * else's order id gives 404, as if it didn't exist (not 403, which would
     * confirm that it does). This blocks IDOR: reading other people's keys by
     * changing the number in the URL.
     * Django: get_object_or_404(Order, pk=id, user=request.user)
     */
    public function show(Request $request, int $id): OrderResource
    {
        $order = $request->user()
            ->orders()
            ->with(['items.product', 'items.licenseKeys'])
            ->findOrFail($id);

        return new OrderResource($order);
    }
}
