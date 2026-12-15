<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    /**
     * Show the date and guests step.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('website/booking/Create', [
            'boat' => $this->boatQuery($request),
        ]);
    }

    /**
     * Show the visitor information step.
     */
    public function visitorInformation(Request $request): Response
    {
        return Inertia::render('website/booking/VisitorInformation', [
            'boat' => $this->boatQuery($request),
        ]);
    }

    /**
     * Show the booking summary step.
     */
    public function summary(Request $request): Response
    {
        return Inertia::render('website/booking/Summary', [
            'boat' => $this->boatQuery($request),
        ]);
    }

    /**
     * Optional boat slug from the query string.
     */
    private function boatQuery(Request $request): ?string
    {
        $boat = $request->query('boat');

        return is_string($boat) && $boat !== '' ? $boat : null;
    }

    /**
     * Show the checkout step.
     */
    public function checkout(Request $request): Response
    {
        return Inertia::render('website/booking/Checkout', [
            'boat' => $this->boatQuery($request),
        ]);
    }

    /**
     * Show the booking confirmation page.
     */
    public function confirmation(Request $request): Response
    {
        $ref = $request->query('ref');

        return Inertia::render('website/booking/Confirmation', [
            'boat' => $this->boatQuery($request),
            'reference' => is_string($ref) && $ref !== '' ? $ref : null,
        ]);
    }
}
