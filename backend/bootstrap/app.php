<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // On Render, HTTPS ends at Render's load balancer, which forwards the
        // request to us over plain HTTP. Trusting the proxy makes Laravel read
        // the X-Forwarded-* headers, so it knows the original request was HTTPS
        // and builds correct https:// URLs.
        $middleware->trustProxies(at: '*');

        // API-only app: a guest calling a protected route gets a JSON 401,
        // never a redirect to a (non-existent) web login page. Without this,
        // requests without an "Accept: application/json" header crashed with
        // "Route [login] not defined".
        $middleware->redirectGuestsTo(fn () => null);

        // Security headers on every response, errors included
        // (see app/Http/Middleware/SecurityHeaders.php).
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
