<?php

use Illuminate\Support\Facades\DB;

/*
| Tests for GET /api/health, GET /api/ping and the backend root URL.
*/

it('reports that the API and the database are healthy', function () {
    $this->getJson('/api/health')
        ->assertOk()                                  // HTTP 200
        ->assertJson(['status' => 'ok', 'database' => 'ok']);
});

it('answers a ping without touching the database', function () {
    DB::enableQueryLog();

    $this->getJson('/api/ping')
        ->assertOk()
        ->assertExactJson(['status' => 'ok'])
        ->assertHeader('Cache-Control', 'no-store, private');

    // The point of this route: Render and the keep-alive job call it all day,
    // and the Neon database must be able to sleep meanwhile.
    expect(DB::getQueryLog())->toBe([]);
});

it('shows a short JSON note on the root URL instead of a web page', function () {
    $this->getJson('/')
        ->assertOk()
        ->assertJsonStructure(['app', 'health', 'note']);
});
