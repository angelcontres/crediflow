<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Measures request execution time and exposes it via X-Response-Time-Ms header.
 */
class MeasureLatency
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $request->attributes->set('request_started_at', $startedAt);
        View::share('requestStartedAt', $startedAt);

        $response = $next($request);

        $elapsedMs = round((microtime(true) - $startedAt) * 1000, 2);
        $response->headers->set('X-Response-Time-Ms', (string) $elapsedMs);

        return $response;
    }
}
