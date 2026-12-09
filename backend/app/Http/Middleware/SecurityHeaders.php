<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds security headers to every API response (registered in bootstrap/app.php).
 *
 * The API only returns JSON and SVG covers, never web pages, so these headers
 * stop a browser from misusing a response:
 *  - X-Content-Type-Options: nosniff  the browser must believe our Content-Type
 *    and never "guess" that a JSON response is a web page or a script;
 *  - X-Frame-Options: DENY and CSP frame-ancestors 'none'  no site may show
 *    an API response inside a frame (clickjacking);
 *  - CSP default-src 'none'  a response opened directly may load nothing;
 *  - Referrer-Policy: no-referrer  links never send our URLs to other sites.
 *
 * A header a controller already set is kept: the SVG covers send their own
 * Content-Security-Policy (see CoverController).
 * The website's own headers are set by Vercel, in frontend/vercel.json.
 *
 * Django: SecurityMiddleware and XFrameOptionsMiddleware
 * (SECURE_CONTENT_TYPE_NOSNIFF = True, X_FRAME_OPTIONS = "DENY").
 */
class SecurityHeaders
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
        'Referrer-Policy' => 'no-referrer',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
