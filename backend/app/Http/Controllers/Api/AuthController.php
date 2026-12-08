<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Registration and login with API tokens (Laravel Sanctum).
 *
 * How it works:
 *  1. register/login returns a token like "12|Xk9f...". The browser keeps it.
 *  2. Every later request sends it: "Authorization: Bearer 12|Xk9f...".
 *  3. The "auth:sanctum" middleware looks it up and sets $request->user().
 * The database stores only a SHA-256 hash of the token (like a password), so a
 * database leak doesn't expose working tokens.
 *
 * Django equivalent: DRF TokenAuthentication + permission_classes=[IsAuthenticated].
 */
class AuthController extends Controller
{
    /** POST /api/auth/register: create an account and log in right away. */
    public function register(RegisterRequest $request): JsonResponse
    {
        // The User model's 'hashed' cast hashes the password (bcrypt) on save.
        $user = User::create($request->validated());

        return $this->respondWithToken($user, 201); // 201 = Created
    }

    /** POST /api/auth/login */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            // Same message for "no such email" and "wrong password", so the
            // login form can't be used to find out who has an account.
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        return $this->respondWithToken($user);
    }

    /** GET /api/auth/me: who am I? (the frontend calls this on page load) */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** POST /api/auth/logout: revoke only the token used for this request (this device). */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent(); // 204
    }

    private function respondWithToken(User $user, int $status = 200): JsonResponse
    {
        // plainTextToken is shown ONCE; only its hash is stored.
        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
            ],
        ], $status);
    }
}
