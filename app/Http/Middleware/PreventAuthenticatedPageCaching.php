<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventAuthenticatedPageCaching
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $isAuthenticatedRoute = $route && $this->hasAuthenticationMiddleware($route->gatherMiddleware());

        $response = $next($request);

        if ($isAuthenticatedRoute) {
            $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }

    /**
     * @param  array<int, mixed>  $middleware
     */
    private function hasAuthenticationMiddleware(array $middleware): bool
    {
        foreach ($middleware as $item) {
            if (! is_string($item)) {
                continue;
            }

            if ($item === 'auth' || str_starts_with($item, 'auth:') || $item === Authenticate::class) {
                return true;
            }
        }

        return false;
    }
}
