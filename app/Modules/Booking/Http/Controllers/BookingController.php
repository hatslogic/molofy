<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Modules\Booking\Http\Requests\BookingListValidationRequest;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Core\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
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
    public function filter(BookingListValidationRequest $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('bookings/Index', [
            'bookings' => $this->bookingService->paginate($filters),
            'stats' => $this->bookingService->stats($filters),
        ]);
    }

    /**
     * Download every booking matching the filters as a CSV file.
     */
    public function export(BookingListValidationRequest $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $filename = 'bookings-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $output = new SplFileObject('php://output', 'w');

            // Byte order mark, so Excel opens the file as UTF-8.
            $output->fwrite("\xEF\xBB\xBF");

            foreach ($this->bookingService->exportCsvRows($filters) as $row) {
                $output->fputcsv($row, ',', '"', '');
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
    private function filters(BookingListValidationRequest $request): array
    {
        return [
            'search' => $request->string('search')->trim()->toString(),
            'experience' => $request->string('experience')->toString(),
            'departure_from' => $request->string('departure_from')->toString(),
            'departure_to' => $request->string('departure_to')->toString(),
            'provider' => $request->string('provider')->toString(),
            'booking_status' => $request->string('booking_status')->toString(),
            'payment_status' => $request->string('payment_status')->toString(),
            'entry_status' => $request->string('entry_status')->toString(),
            'unresolved_payment' => $request->boolean('unresolved_payment') ? '1' : '',
            'sort_by' => $request->string('sort_by')->toString(),
            'sort_order' => $request->string('sort_order')->toString(),
            'per_page' => $request->integer('per_page', 10),
        ];
    }
}
