<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * GET /api/health
 *
 * Reports whether the API is running and can reach the database.
 * Used by the frontend, which calls it first to wake up the sleeping free
 * server and shows "waking up..." until it answers.
 * (Render's health check and the keep-alive job use /api/ping instead, which
 * doesn't touch the database; see PingController.)
 *
 * This is an "invokable" controller: a class with a single __invoke() method,
 * so the route can point at the class itself (like a one-function Django view).
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $databaseOk = $this->databaseIsReachable();

        return response()->json([
            'status' => $databaseOk ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'database' => $databaseOk ? 'ok' : 'unreachable',
            'time' => now()->toIso8601String(),
        ], $databaseOk ? 200 : 503); // 503 = "Service Unavailable"
    }

    /** Run the cheapest possible query to prove the database connection works. */
    private function databaseIsReachable(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
