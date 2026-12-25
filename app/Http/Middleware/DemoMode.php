<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the public demo harmless (config/demo.php). Registration and every
 * write that is not on the list are refused with a short notice, so no text,
 * file or personal data of a visitor is stored, even for the administrator.
 * The list names what is allowed, so a new form is closed until someone opens
 * it. The writes of one address are counted, and search engines are kept out
 * until DEMO_INDEX is on. Outside the demo it does nothing.
 */
class DemoMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('demo.enabled')) {
            return $next($request);
        }

        $response = $this->refuses($request) ? $this->refusal($request) : $next($request);

        if (! config('demo.index')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function refuses(Request $request): bool
    {
        if ($request->is('register')) {
            return true;
        }
        if ($request->isMethodSafe()) {
            return false;
        }
        if (! $request->routeIs(...config('demo.writes'))) {
            return true;
        }

        $key = 'demo-writes:'.$request->ip();

        return ! RateLimiter::attempt($key, config('demo.writes_per_minute'), fn () => true);
    }

    private function refusal(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => __('demo_refused')], 403);
        }

        $target = $request->is('register') ? redirect()->route($request->user() ? 'home' : 'login') : back();

        return $target->with('demo_refused', true);
    }
}
