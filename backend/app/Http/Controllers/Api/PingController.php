<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/ping
 *
 * "Is the server running?" and nothing else: it never touches the database.
 * Used by:
 *  - Render's health check, which calls it every few seconds while the
 *    server is awake;
 *  - the keep-alive cron job (cron-job.org, every 10 minutes), so the free
 *    Render server doesn't fall asleep.
 *
 * Why not /api/health? It queries the database. Called every few seconds,
 * day and night, it would keep the Neon database awake 24/7 and use up
 * Neon's free compute hours by mid-month. With this route Neon can sleep
 * after 5 idle minutes and wake up for real visitors only.
 */
class PingController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()
            ->json(['status' => 'ok'])
            ->header('Cache-Control', 'no-store'); // every ping must reach the server
    }
}
