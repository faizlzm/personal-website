<?php

declare(strict_types=1);
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Public HTML/discovery only; existing private media and Filament policies remain intact. */
final class PortfolioPublicHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        if (!app()->environment('production') || $response->getStatusCode() >= 400) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }
        return $response;
    }
}
