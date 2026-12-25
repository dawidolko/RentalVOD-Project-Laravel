<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The security headers of every page the application answers with, wherever
 * it runs. The views carry inline scripts and styles, hence 'unsafe-inline';
 * the only outside frame is the film player. In the demo container the same
 * headers cover the static files (deploy/nginx-headers.conf). Pages of a
 * signed-in person stay out of every cache.
 */
class SecurityHeaders
{
    public const POLICY = "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
        ."img-src 'self' data:; font-src 'self'; frame-src https://www.youtube-nocookie.com; object-src 'none'; "
        ."base-uri 'self'; form-action 'self'; frame-ancestors 'self'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        /* The debug page of Laravel, on a developer's machine only, needs more than this. */
        if (! config('app.debug') || $response->getStatusCode() < 500) {
            $headers->set('Content-Security-Policy', self::POLICY);
        }
        if ($request->hasSession() && Auth::check()) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
