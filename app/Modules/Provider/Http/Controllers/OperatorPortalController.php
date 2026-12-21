<?php

namespace App\Modules\Provider\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Provider\Http\Requests\OperatorBookingReferenceRequest;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Services\OperatorCheckInService;
use App\Modules\Provider\Services\OperatorDepartureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Operator portal QR check-in and experiences list.
 */
class OperatorPortalController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly OperatorCheckInService $checkIn,
        private readonly OperatorDepartureService $departure,
    ) {}

    /**
     * Show the QR scanner page.
     */
    public function scanner(Request $request, string $scanKey): Response
    {
        $lookupError = session('error');

        return Inertia::render('operator/QrScan', [
            'scanKey' => $scanKey,
            'companyName' => $this->provider($request)->company_name,
            'lookupError' => is_string($lookupError) ? $lookupError : null,
        ]);
    }

    /**
     * Show verified booking details after a successful scan.
     */
    public function show(Request $request, string $scanKey, string $bookingReference): Response|RedirectResponse
    {
        try {
            $booking = $this->checkIn->show($this->provider($request), $bookingReference);
        } catch (ValidationException $exception) {
            return to_route('operator.qr', ['scanKey' => $scanKey])
                ->with('error', $exception->validator->errors()->first('booking_reference'));
        }

        return Inertia::render('operator/Booking', [
            'scanKey' => $scanKey,
            'companyName' => $this->provider($request)->company_name,
            'booking' => $booking,
        ]);
    }

    /**
     * Find a booking from a scanned or typed reference.
     */
    public function find(OperatorBookingReferenceRequest $request): JsonResponse
    {
        return response()->json([
            'booking' => $this->checkIn->find(
                $this->provider($request),
                (string) $request->validated('booking_reference'),
            ),
        ]);
    }

    /**
     * Allow the booking's guests into the departure.
     */
    public function allowIn(OperatorBookingReferenceRequest $request): JsonResponse
    {
        return response()->json([
            'message' => __('Guests allowed in successfully.'),
            'booking' => $this->checkIn->allowIn(
                $this->provider($request),
                (string) $request->validated('booking_reference'),
                $request->validated('items'),
            ),
        ]);
    }

    /**
     * List departures for the operator on the selected date.
     */
    public function list(Request $request, string $scanKey): Response
    {
        $provider = $this->provider($request);
        $date = $request->string('date')->toString() ?: null;

        if ($date !== null) {
            $request->validate([
                'date' => ['required', 'date_format:Y-m-d'],
            ]);
        }

        return Inertia::render('operator/Experiences', [
            'scanKey' => $scanKey,
            'companyName' => $provider->company_name,
            'date' => $date ?? now()->toDateString(),
            'departures' => $this->departure->list($provider, $date),
        ]);
    }

    /**
     * Provider attached by the operator authentication middleware.
     */
    private function provider(Request $request): Provider
    {
        /** @var Provider $provider */
        $provider = $request->attributes->get('operator_provider');

        return $provider;
    }
}
