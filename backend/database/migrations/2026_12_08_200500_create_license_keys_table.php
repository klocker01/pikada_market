<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * License keys = the digital codes buyers receive. Each key belongs to an
 * offer (the seller's stock). Stock of an offer = number of "available" keys,
 * so there is no separate stock number that could get out of sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('license_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->text('code');                                 // ENCRYPTED (see LicenseKey model)
            $table->string('status', 20)->default('available');   // see App\Enums\KeyStatus
            // Which order item received this key (empty while unsold).
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();

            // Makes "available keys of offer X" fast: used for stock and checkout.
            $table->index(['offer_id', 'status']);
            $table->index('order_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_keys');
    }
};
