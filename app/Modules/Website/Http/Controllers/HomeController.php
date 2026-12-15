<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the public landing page.
     */
    public function index(): Response
    {
        return Inertia::render('website/Home');
    }
}
