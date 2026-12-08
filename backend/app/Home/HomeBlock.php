<?php

namespace App\Home;

/**
 * One data source for a homepage block, served at GET /api/home/blocks/{key}.
 *
 * Each block reads its own data, so blocks can be added, removed or
 * reordered in the home_sections table without frontend changes.
 */
interface HomeBlock
{
    /** Validation rules for the query parameters this block accepts (e.g. ?limit=12). */
    public function rules(): array;

    /**
     * The block's data (becomes the "data" of the JSON answer).
     *
     * @param  array<string, mixed>  $params  already validated
     */
    public function data(array $params): mixed;
}
