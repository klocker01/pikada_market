<?php

/*
| Registration, login, "who am I", logout (Laravel Sanctum Bearer tokens).
*/

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/** Valid registration data; override single fields per test. */
function registration(array $overrides = []): array
{
    return [
        'name' => 'Jane Buyer',
        'email' => 'jane@example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        ...$overrides,
    ];
}

/**
 * In tests every request runs in the same app, and Laravel remembers the
 * logged-in user between them. Forgetting it makes the next request check
 * its token again, exactly like a new HTTP request in production.
 */
function forgetLoggedInUser(): void
{
    app('auth')->forgetGuards();
}

// ---------------------------------------------------------------- register

it('registers a user and returns a working token', function () {
    $response = $this->postJson('/api/auth/register', registration())
        ->assertCreated()
        ->assertJsonPath('data.user.email', 'jane@example.com')
        ->assertJsonPath('data.user.name', 'Jane Buyer');

    $user = User::sole();
    expect($user->password)->not->toBe('secret123')                // stored hashed
        ->and(Hash::check('secret123', $user->password))->toBeTrue()
        ->and($response->getContent())->not->toContain($user->password);

    $this->withToken($response->json('data.token'))
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'jane@example.com');
});

it('stores emails in lowercase and blocks duplicates in any letter case', function () {
    $this->postJson('/api/auth/register', registration(['email' => '  Jane@Example.COM ']))
        ->assertCreated()
        ->assertJsonPath('data.user.email', 'jane@example.com');

    $this->postJson('/api/auth/register', registration(['email' => 'JANE@example.com']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(User::count())->toBe(1);
});

it('rejects invalid registrations', function (array $data, string $field) {
    $this->postJson('/api/auth/register', registration($data))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(User::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'invalid email' => [['email' => 'not-an-email'], 'email'],
    'short password' => [['password' => 'abc12', 'password_confirmation' => 'abc12'], 'password'],
    'password without numbers' => [['password' => 'onlyletters', 'password_confirmation' => 'onlyletters'], 'password'],
    'confirmation mismatch' => [['password_confirmation' => 'different123'], 'password'],
]);

// ---------------------------------------------------------------- login

it('logs in with the right password, ignoring email letter case', function () {
    User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret123']);

    $token = $this->postJson('/api/auth/login', ['email' => 'Jane@Example.com', 'password' => 'secret123'])
        ->assertOk()
        ->assertJsonPath('data.user.email', 'jane@example.com')
        ->json('data.token');

    $this->withToken($token)->getJson('/api/auth/me')->assertOk();
});

it('gives the same error for a wrong password and an unknown email', function () {
    User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret123']);

    $wrongPassword = $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => 'wrong123'])
        ->assertUnprocessable()
        ->json('errors');
    $unknownEmail = $this->postJson('/api/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong123'])
        ->assertUnprocessable()
        ->json('errors');

    // Identical answers: the login form can't reveal who has an account.
    expect($wrongPassword)->toBe($unknownEmail);
});

it('blocks password guessing after 5 failed attempts per minute', function () {
    User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret123']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => "guess{$attempt}"])
            ->assertUnprocessable();
    }

    // 6th try is refused even with the right password...
    $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => 'secret123'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    // ...and works again after the minute has passed.
    $this->travel(61)->seconds();
    $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => 'secret123'])
        ->assertOk();
});

it('lets the demo account log in', function () {
    $this->seed(DemoUserSeeder::class);

    $this->postJson('/api/auth/login', [
        'email' => DemoUserSeeder::EMAIL,
        'password' => DemoUserSeeder::PASSWORD,
    ])->assertOk();
});

// ---------------------------------------------------------------- protected routes, logout, expiry

it('refuses protected routes without a valid token, always as JSON 401', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();
    $this->withToken('1|fake-token')->getJson('/api/auth/me')->assertUnauthorized();

    // Even without "Accept: application/json" (e.g. a plain browser or curl
    // request) the API answers 401 JSON, not a redirect or a 500 error.
    $this->get('/api/auth/me')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
});

it('logs out only the current device', function () {
    $user = User::factory()->create();
    $laptop = $user->createToken('web')->plainTextToken;
    $phone = $user->createToken('web')->plainTextToken;

    $this->withToken($laptop)->postJson('/api/auth/logout')->assertNoContent();
    forgetLoggedInUser();

    $this->withToken($laptop)->getJson('/api/auth/me')->assertUnauthorized();
    forgetLoggedInUser();
    $this->withToken($phone)->getJson('/api/auth/me')->assertOk();
});

it('expires tokens after 7 days', function () {
    $token = User::factory()->create()->createToken('web')->plainTextToken;

    $this->travel(6)->days();
    $this->withToken($token)->getJson('/api/auth/me')->assertOk();
    forgetLoggedInUser();

    $this->travel(2)->days();
    $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
});

it('stores only a hash of the token in the database', function () {
    $token = User::factory()->create()->createToken('web')->plainTextToken;   // "id|secret"
    [, $secret] = explode('|', $token, 2);

    $stored = PersonalAccessToken::sole()->token;

    expect($stored)->not->toBe($secret)
        ->and($stored)->toBe(hash('sha256', $secret));
});
