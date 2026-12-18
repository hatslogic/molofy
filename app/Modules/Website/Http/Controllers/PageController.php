<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Website\Services\WebsiteCatalogService;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    /**
     * Create a page controller backed by the public website catalog.
     */
    public function __construct(
        private readonly WebsiteCatalogService $catalog,
    ) {}

    /**
     * Show the about us page.
     */
    public function about(): Response
    {
        return Inertia::render('website/About');
    }

    /**
     * Show the gallery page.
     */
    public function gallery(): Response
    {
        return Inertia::render('website/Gallery', [
            'galleryItems' => $this->catalog->galleryItems(),
        ]);
    }

    /**
     * Show the contact page.
     */
    public function contact(): Response
    {
        return Inertia::render('website/Contact');
    }
}
