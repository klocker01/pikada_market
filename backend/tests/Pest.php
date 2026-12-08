<?php

/*
|--------------------------------------------------------------------------
| Pest configuration
|--------------------------------------------------------------------------
| Pest is a PHP testing tool with a pytest/Jest-like style:
|     it('does something', function () { ... });
|
| Every test in tests/Feature:
|  - runs inside Laravel's TestCase, so it can make fake HTTP requests
|    like $this->getJson('/api/health') without a real web server;
|  - uses RefreshDatabase: the test database (pikada_market_test, see
|    phpunit.xml) is migrated once, and each test runs inside a transaction
|    that is rolled back afterwards, so tests never affect each other.
*/

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
