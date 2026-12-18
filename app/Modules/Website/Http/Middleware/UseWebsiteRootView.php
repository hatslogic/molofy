<?php

namespace App\Modules\Website\Http\Middleware;

use App\Modules\Website\Services\WebsiteCatalogService;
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
     * Create middleware that also shares website-wide catalog props.
     */
    public function __construct(
        private readonly WebsiteCatalogService $catalog,
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::setRootView('website');
        Inertia::share([
            'footerExperiences' => fn (): array => $this->catalog->listFooterLinks(),
        ]);

        try {
            return $next($request);
        } finally {
            Inertia::setRootView('app');
        }
    }
}
