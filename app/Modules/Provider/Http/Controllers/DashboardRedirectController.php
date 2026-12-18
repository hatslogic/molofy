<?php

namespace App\Modules\Provider\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Render the shared dashboard page for authenticated users.
 */
class DashboardRedirectController extends Controller
{
    /**
     * Show the dashboard (operator vs admin UI is decided in Vue).
     */
    public function __invoke(): Response
    {
        return Inertia::render('Dashboard');
    }
}
