<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CachePublicApiResponse
{
    /**
     * Add cache headers to public (unauthenticated) GET API responses
     * so CDN/browser can cache them.
     */
    public function handle(Request $request, Closure $next, int $maxAge = 60): Response
    {
        $response = $next($request);

        // Only cache successful GET requests for unauthenticated users
        if (
            $request->isMethod('GET') &&
            !$request->user() &&
            $response->isSuccessful()
        ) {
            $response->headers->set('Cache-Control', "public, max-age={$maxAge}, s-maxage=" . ($maxAge * 2));
            $response->headers->set('Vary', 'Accept, Accept-Encoding');
        }

        return $response;
    }
}
