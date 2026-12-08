<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders and order items (filled by the checkout in a later phase).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);                         // see App\Enums\OrderStatus
            $table->unsignedInteger('total_cents');
            $table->char('currency', 3)->default('EUR');
            $table->string('idempotency_key', 100);               // unique id sent by the browser per checkout
            $table->string('payment_reference')->nullable();      // id from the (simulated) payment provider
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // The same checkout request (same key) can never create two orders,
            // e.g. when "Pay" is double-clicked. Also indexes user_id lookups.
            $table->unique(['user_id', 'idempotency_key']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // nullOnDelete: if an offer/product is deleted later, the order history stays.
            $table->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            // Snapshot of what was bought, copied at checkout time, so the
            // order history never changes when prices or names change later.
            $table->string('product_title');
            $table->string('seller_name');
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
