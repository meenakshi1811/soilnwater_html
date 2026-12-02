<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers on every response (a header already set by a controller or
 * the web server is left alone).
 *
 * The Content-Security-Policy only enforces directives that the site cannot break:
 * no plugins (<object>/<embed>), no <base> hijacking, and framing only by our own pages
 * (admin previews use same-site iframes). A script/style policy would first need the
 * inline scripts in the views moved to files.
 */
class SecurityHeaders
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Content-Security-Policy' => "object-src 'none'; base-uri 'self'; frame-ancestors 'self'",
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Only over HTTPS (browsers ignore it on plain HTTP; local XAMPP stays unaffected)
        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
