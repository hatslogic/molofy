<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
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
        return Inertia::render('website/Gallery');
    }

    /**
     * Show the contact page.
     */
    public function contact(): Response
    {
        return Inertia::render('website/Contact');
    }
}
