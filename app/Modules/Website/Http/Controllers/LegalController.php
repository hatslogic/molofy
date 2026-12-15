<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class LegalController extends Controller
{
    /**
     * Show the terms and conditions page.
     */
    public function terms(): Response
    {
        return Inertia::render('website/legal/Terms');
    }

    /**
     * Show the privacy policy page.
     */
    public function privacy(): Response
    {
        return Inertia::render('website/legal/Privacy');
    }
}
