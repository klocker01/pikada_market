<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Products. One product = one game/card on ONE platform in ONE region,
 * like on Eneba: "Starfall Odyssey Steam Key GLOBAL" and
 * "Starfall Odyssey Xbox Key EUROPE" are two different products.
 * Prices are NOT here: every seller has its own price (see the offers table).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');         // base name, e.g. "Starfall Odyssey" (shown on the cover)
            $table->string('title');        // full listing title, e.g. "Starfall Odyssey Steam Key GLOBAL"
            $table->string('slug')->unique();
            $table->text('description');

            // Foreign keys (Django: models.ForeignKey(..., on_delete=PROTECT)).
            // restrictOnDelete = a category can't be deleted while products use it.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('platform_id')->constrained()->restrictOnDelete();
            $table->foreignId('region_id')->constrained()->restrictOnDelete();

            $table->string('publisher')->nullable();
            $table->string('developer')->nullable();
            $table->date('release_date')->nullable();
            $table->string('cover_url')->nullable();

            // Money is stored as whole cents (5999 = €59.99) to avoid float rounding errors.
            $table->unsignedInteger('msrp_cents');                // official price, used for "-40%" badges
            $table->unsignedInteger('sold_count')->default(0);    // used for "Best sellers"
            $table->timestamps();

            // PostgreSQL does not index foreign keys automatically, so we add
            // indexes for the columns the store filters and sorts by.
            $table->index('category_id');
            $table->index('platform_id');
            $table->index('region_id');
            $table->index('release_date');
            $table->index('sold_count');
        });

        // GIN trigram index: makes typo-tolerant search on titles fast.
        // (Laravel's schema builder has no helper for this, so it's raw SQL.)
        // Django equivalent: GinIndex(fields=["title"], opclasses=["gin_trgm_ops"]).
        DB::statement('CREATE INDEX products_title_trgm_index ON products USING gin (title gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
