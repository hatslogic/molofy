<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Website\Services\WebsiteCatalogService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    /**
     * Create a booking controller backed by the public website catalog.
     */
    public function __construct(
        private readonly WebsiteCatalogService $catalog,
    ) {}

    /**
     * Show the date and guests step.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('website/booking/Create', $this->bookingProps($request));
    }

    /**
     * Show the visitor information step.
     */
    public function visitorInformation(Request $request): Response
    {
        return Inertia::render('website/booking/VisitorInformation', $this->bookingProps($request));
    }

    /**
     * Show the booking summary step.
     */
    public function summary(Request $request): Response
    {
        return Inertia::render('website/booking/Summary', $this->bookingProps($request));
    }

    /**
     * Show the checkout step.
     */
    public function checkout(Request $request): Response
    {
        return Inertia::render('website/booking/Checkout', $this->bookingProps($request));
    }

    /**
     * Show the booking confirmation page.
     */
    public function confirmation(Request $request): Response
    {
        $ref = $request->query('ref');

        return Inertia::render('website/booking/Confirmation', [
            ...$this->bookingProps($request),
            'reference' => is_string($ref) && $ref !== '' ? $ref : null,
        ]);
    }

    /**
     * Shared booking-page props: catalog data plus selected draft from the query string.
     *
     * @return array{boat: string|null, experience: array<string, mixed>|null, experiences: list<array<string, mixed>>, availability: array<string, array{free: int, status: string}>, date: string|null, adults: int|null, children: int|null}
     */
    private function bookingProps(Request $request): array
    {
        $slug = $request->string('boat')->toString() ?: null;
        $experience = null;
        $availability = [];

        if ($slug !== null) {
            $experience = $this->catalog->findDetailBySlug($slug);
            abort_if($experience === null, 404);
            $availability = $this->catalog->availabilityBySlug($slug);
        }

        $date = $request->string('date')->toString();
        $adults = $request->integer('adults');
        $children = $request->query('children');

        return [
            'boat' => $slug,
            'experience' => $experience,
            // Chooser grid is only needed before a boat is selected.
            'experiences' => $slug === null ? $this->catalog->listCards() : [],
            'availability' => $availability,
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null,
            'adults' => $adults >= 1 ? $adults : null,
            'children' => is_numeric($children) && (int) $children >= 0 ? (int) $children : null,
        ];
    }
}
