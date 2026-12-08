<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Turns on PostgreSQL's "pg_trgm" extension (trigram matching).
 * It powers typo-tolerant search: it compares texts by their 3-letter pieces,
 * so "strfall" still finds "Starfall". Used by the products title index below.
 *
 * Django equivalent: a migration with `TrigramExtension()` from
 * django.contrib.postgres.operations.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
    }

    public function down(): void
    {
        DB::statement('DROP EXTENSION IF EXISTS pg_trgm');
    }
};
