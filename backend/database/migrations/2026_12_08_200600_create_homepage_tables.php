<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables that describe the homepage, so nothing about it is hardcoded in the frontend.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Which blocks the homepage shows, in which order.
        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50);           // frontend component: hero_banner, category_strip, product_carousel
            $table->string('title')->nullable();  // e.g. "Best sellers"
            $table->string('source', 50);         // backend provider that fills it: banners, bestsellers, deals...
            $table->json('settings')->nullable(); // provider options, e.g. {"limit": 12}
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Promo banners for the hero block.
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 20);                 // "main" = big banner, "side" = small tile next to it
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('cta_text')->nullable();     // button text ("call to action")
            $table->string('link_url');                 // where a click leads (a frontend route)
            $table->string('background_color', 7);      // hex color, e.g. "#1b0b54"
            // Optional product whose cover art is shown on the banner.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('home_sections');
    }
};
