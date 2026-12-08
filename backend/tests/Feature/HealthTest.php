<?php

/*
| Tests for GET /api/health and the backend root URL.
*/

it('reports that the API and the database are healthy', function () {
    $this->getJson('/api/health')
        ->assertOk()                                  // HTTP 200
        ->assertJson(['status' => 'ok', 'database' => 'ok']);
});

it('shows a short JSON note on the root URL instead of a web page', function () {
    $this->getJson('/')
        ->assertOk()
        ->assertJsonStructure(['app', 'health', 'note']);
});
