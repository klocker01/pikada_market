<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sellers and their offers. An offer = "this seller sells this product at this price".
 * One product has offers from several sellers, so buyers can compare prices.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('rating', 4, 1);                      // positive feedback in %, e.g. 98.7
            $table->unsignedInteger('sales_count')->default(0);
            $table->timestamps();
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            // cascadeOnDelete = deleting a product also deletes its offers (Django: on_delete=CASCADE)
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price_cents');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // A seller has at most one offer per product. The unique index also
            // makes "all offers of product X" lookups fast (product_id is first).
            $table->unique(['product_id', 'seller_id']);
            $table->index('seller_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
        Schema::dropIfExists('sellers');
    }
};
