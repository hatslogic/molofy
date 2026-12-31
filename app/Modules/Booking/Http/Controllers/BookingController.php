<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Modules\Booking\Exports\BookingsExport;
use App\Modules\Booking\Http\Requests\ListBookingsRequest;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Core\Concerns\LogsAudit;
use App\Modules\Core\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookingController extends Controller
{
    use LogsAudit;

    /**
     * Create a new controller instance.
     */
    public function __construct(private readonly BookingService $bookingService) {}

    /**
     * Display the bookings page; the list itself is loaded by filter().
     */
    public function index(): Response
    {
        return Inertia::render('bookings/Index', [
            'filterOptions' => $this->bookingService->filterOptions(),
        ]);
    }

    /**
     * Return the filtered, paginated bookings and their stats.
     */
    public function filter(ListBookingsRequest $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('bookings/Index', [
            'bookings' => $this->bookingService->paginate($filters),
            'stats' => $this->bookingService->stats($filters),
        ]);
    }

    /**
     * Download every booking matching the filters as a CSV file and log the export.
     */
    public function export(ListBookingsRequest $request): BinaryFileResponse
    {
        $filters = $this->filters($request);
        $csv = (new BookingsExport($this->bookingService->exportQuery($filters)))->downloadCsv('bookings');
        $usedFilters = array_filter(Arr::except($filters, ['sort_by', 'sort_order', 'per_page']), filled(...));

        $this->logAction('bookings.exported', null, array_keys($usedFilters));

        return $csv;
    }

    /**
     * Display the booking details page.
     */
    public function show(Request $request, BoatBooking $booking): Response
    {
        $canEdit = (bool) $request->user()?->can('Bookings Edit');

        return Inertia::render('booking/Show', [
            'booking' => $this->bookingService->detail($booking, $canEdit),
        ]);
    }

    /**
     * Read the list filters from the request, using an empty string for any that are missing.
     *
     * @return array{
     *     search: string,
     *     experience: string,
     *     departure_from: string,
     *     departure_to: string,
     *     provider: string,
     *     booking_status: string,
     *     payment_status: string,
     *     entry_status: string,
     *     unresolved_payment: string,
     *     sort_by: string,
     *     sort_order: string,
     *     per_page: int
     * }
     */
    private function filters(ListBookingsRequest $request): array
    {
        return [
            'search' => $request->string('search')->trim()->toString(),
            'experience' => implode(',', $request->input('experience', [])),
            'departure_from' => $request->string('departure_from')->toString(),
            'departure_to' => $request->string('departure_to')->toString(),
            'provider' => implode(',', $request->input('provider', [])),
            'booking_status' => implode(',', $request->input('booking_status', [])),
            'payment_status' => implode(',', $request->input('payment_status', [])),
            'entry_status' => implode(',', $request->input('entry_status', [])),
            'unresolved_payment' => $request->boolean('unresolved_payment') ? '1' : '',
            'sort_by' => $request->string('sort_by')->toString(),
            'sort_order' => $request->string('sort_order')->toString(),
            'per_page' => $request->integer('per_page', 10),
        ];
    }
}
