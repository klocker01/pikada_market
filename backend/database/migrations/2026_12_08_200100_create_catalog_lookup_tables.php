<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Small "lookup" tables used to group and filter products:
 * categories (Games, Gift Cards...), platforms (Steam, Xbox...), regions (Global, Europe...).
 *
 * Laravel vs Django: in Django you describe fields on the model class and
 * `makemigrations` writes the migration for you. In Laravel you write the
 * migration (the table schema) yourself, and the model class only adds behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();                                         // bigint primary key, auto-increment
            $table->string('name');
            $table->string('slug')->unique();                     // URL-friendly name, e.g. "gift-cards"
            $table->string('icon')->nullable();                   // icon name the frontend maps to a picture
            $table->unsignedSmallInteger('position')->default(0); // display order
            $table->timestamps();                                 // created_at + updated_at
        });

        Schema::create('platforms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
        Schema::dropIfExists('platforms');
        Schema::dropIfExists('categories');
    }
};
