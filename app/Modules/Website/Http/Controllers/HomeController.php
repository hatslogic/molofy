<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Website\Services\WebsiteCatalogService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly WebsiteCatalogService $catalog,
    ) {}

    /**
     * Show the public landing page.
     */
    public function index(): Response
    {
        return Inertia::render('website/Home', [
            'experiences' => $this->catalog->listCards(),
            'depositPercentage' => $this->catalog->publicDepositPercentage(),
            'galleryItems' => $this->catalog->galleryItems(),
        ]);
    }
}
