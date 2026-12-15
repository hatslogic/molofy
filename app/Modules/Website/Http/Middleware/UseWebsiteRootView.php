<?php

namespace App\Modules\Website\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serve website pages from the theme-free website root template.
 */
class UseWebsiteRootView
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::setRootView('website');

        try {
            return $next($request);
        } finally {
            Inertia::setRootView('app');
        }
    }
}
