<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\WebsiteBookingService;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Website\Http\Requests\QuoteWebsiteBookingRequest;
use App\Modules\Website\Http\Requests\StartWebsiteBookingRequest;
use App\Modules\Website\Http\Requests\StoreWebsiteBookingRequest;
use App\Modules\Website\Http\Requests\StoreWebsiteBookingVisitorRequest;
use App\Modules\Website\Services\WebsiteCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    /** Session key for the pending booking created at the visitor step. */
    public const BOOKING_SESSION_KEY = 'website.booking.id';

    /** Session key for boat / date / guests chosen before the visitor step. */
    public const DRAFT_SESSION_KEY = 'website.booking.draft';

    /**
     * Create a booking controller backed by the public website catalog.
     */
    public function __construct(
        private readonly WebsiteCatalogService $catalog,
        private readonly WebsiteBookingService $bookings,
    ) {}

    /**
     * Show the date and guests step.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('website/booking/Create', $this->bookingProps($request));
    }

    /**
     * Return a live booking quote without creating a seat hold.
     */
    public function quote(QuoteWebsiteBookingRequest $request): JsonResponse
    {
        $data = $request->quoteData();

        return response()->json(
            $this->bookings->quote($data['boat'], $data['adults'], $data['children'], $data['date']),
        );
    }

    /**
     * Store the selected boat (and optional date/guests) in session, then open the wizard.
     */
    public function start(StartWebsiteBookingRequest $request): RedirectResponse
    {
        $draft = $request->draftData();
        abort_if($this->catalog->findDetailBySlug($draft['boat']) === null, 404);

        if (is_string($draft['date'])) {
            $free = (int) ($this->catalog->availabilityBySlug($draft['boat'])[$draft['date']]['free'] ?? 0);

            if ($free < ($draft['adults'] + $draft['children'])) {
                throw ValidationException::withMessages([
                    'date' => $free < 1
                        ? __('This departure is fully booked. Please choose another date.')
                        : __('There are not enough seats available.'),
                ]);
            }
        }

        $request->session()->put(self::DRAFT_SESSION_KEY, $draft);
        $request->session()->forget(self::BOOKING_SESSION_KEY);

        return redirect()->route('booking.create');
    }

    /**
     * Reserve seats for the draft selection, then continue to visitor details.
     */
    public function storeDraft(StoreWebsiteBookingRequest $request): RedirectResponse
    {
        $draft = $request->draftData();
        $booking = $this->bookings->reserveDraft($draft, $this->sessionBookingId($request));
        $this->catalog->forgetAvailabilityBySlug($draft['boat']);

        $request->session()->put(self::DRAFT_SESSION_KEY, $draft);
        $request->session()->put(self::BOOKING_SESSION_KEY, $booking->id);

        return redirect()->route('booking.visitor-information');
    }

    /**
     * Show the visitor information step.
     */
    public function visitorInformation(Request $request): Response
    {
        $pending = $this->sessionPendingBooking($request);

        return Inertia::render('website/booking/VisitorInformation', [
            ...$this->bookingProps($request),
            'visitor' => $pending === null ? null : $this->visitorFromBooking($pending),
            'quote' => $pending === null ? null : $this->bookings->quoteFromBooking($pending),
        ]);
    }

    /**
     * Store visitor details on a pending booking and continue to summary.
     */
    public function storeVisitor(StoreWebsiteBookingVisitorRequest $request): RedirectResponse
    {
        $draft = $request->draftData();
        $booking = $this->bookings->savePendingBooking([
            ...$draft,
            ...$request->visitorData(),
        ], $this->sessionBookingId($request));
        $this->catalog->forgetAvailabilityBySlug($draft['boat']);

        $request->session()->put(self::DRAFT_SESSION_KEY, $draft);
        $request->session()->put(self::BOOKING_SESSION_KEY, $booking->id);

        return redirect()
            ->route('booking.summary')
            ->with('success', __('Your details were saved.'));
    }

    /**
     * Show the booking summary step for the pending booking.
     */
    public function summary(Request $request): Response|RedirectResponse
    {
        $pending = $this->sessionPendingBooking($request);

        if ($pending === null || $pending->contactDetail === null) {
            if ($pending === null) {
                $request->session()->forget(self::BOOKING_SESSION_KEY);
            }

            return redirect()->route('booking.visitor-information');
        }

        return Inertia::render('website/booking/Summary', [
            ...$this->bookingProps($request),
            'visitor' => $this->visitorFromBooking($pending),
            'quote' => $this->bookings->quoteFromBooking($pending),
        ]);
    }

    /**
     * Confirm the pending booking and redirect to the confirmation page.
     */
    public function store(StoreWebsiteBookingRequest $request): RedirectResponse
    {
        $pending = $this->sessionPendingBooking($request);

        if ($pending === null || $pending->contactDetail === null) {
            if ($pending === null) {
                $request->session()->forget(self::BOOKING_SESSION_KEY);
            }

            throw ValidationException::withMessages([
                'visitor' => __('Please enter your contact details before confirming.'),
            ]);
        }

        $booking = $this->bookings->confirmPendingBooking($pending);

        $request->session()->forget(self::BOOKING_SESSION_KEY);

        return redirect()->route('booking.confirmation', [
            'ref' => $booking->booking_reference,
        ]);
    }

    /**
     * Show the checkout step.
     */
    public function checkout(Request $request): Response
    {
        return Inertia::render('website/booking/Checkout', $this->bookingProps($request));
    }

    /**
     * Show the booking confirmation page for a persisted booking reference.
     */
    public function confirmation(Request $request): Response
    {
        $ref = $request->query('ref');
        $reference = is_string($ref) && $ref !== '' ? $ref : null;
        $booking = $reference === null ? null : $this->bookings->findConfirmedByReference($reference);

        abort_if($reference !== null && $booking === null, 404);

        return Inertia::render('website/booking/Confirmation', [
            ...$this->bookingProps($request),
            'reference' => $booking?->booking_reference,
            'booking' => $booking === null ? null : $this->confirmationBooking($booking),
            'quote' => $booking === null ? null : $this->bookings->quoteFromBooking($booking),
        ]);
    }

    /**
     * Shared booking-page props: catalog data plus selected draft from session.
     *
     * @return array{boat: string|null, experience: array<string, mixed>|null, experiences: list<array<string, mixed>>, availability: array<string, array{free: int, status: string}>, date: string|null, adults: int|null, children: int|null}
     */
    private function bookingProps(Request $request): array
    {
        $draft = $this->resolveDraft($request);
        $slug = $draft['boat'];
        $experience = null;
        $availability = [];

        if ($slug !== null) {
            $experience = $this->catalog->findDetailBySlug($slug);
            abort_if($experience === null, 404);
            $availability = $this->catalog->availabilityBySlug($slug);
        }

        return [
            'boat' => $slug,
            'experience' => $experience,
            // Chooser grid is only needed before a boat is selected.
            'experiences' => $slug === null ? $this->catalog->listCards() : [],
            'availability' => $availability,
            'date' => $draft['date'],
            'adults' => $draft['adults'],
            'children' => $draft['children'],
        ];
    }

    /**
     * Resolve the booking draft from the wizard session only.
     *
     * @return array{boat: string|null, date: string|null, adults: int|null, children: int|null}
     */
    private function resolveDraft(Request $request): array
    {
        /** @var array{boat?: mixed, date?: mixed, adults?: mixed, children?: mixed} $session */
        $session = $request->session()->get(self::DRAFT_SESSION_KEY, []);

        $slug = is_string($session['boat'] ?? null) ? $session['boat'] : null;
        $date = is_string($session['date'] ?? null) ? $session['date'] : '';
        $adults = is_numeric($session['adults'] ?? null) ? (int) $session['adults'] : 0;
        $children = is_numeric($session['children'] ?? null) ? (int) $session['children'] : -1;

        return [
            'boat' => $slug,
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null,
            'adults' => $adults >= 1 ? $adults : null,
            'children' => $children >= 0 ? $children : null,
        ];
    }

    /**
     * Pending booking id stored for the current wizard session.
     */
    private function sessionBookingId(Request $request): ?int
    {
        $bookingId = $request->session()->get(self::BOOKING_SESSION_KEY);

        return is_numeric($bookingId) ? (int) $bookingId : null;
    }

    /**
     * Load the pending booking for the current website wizard session.
     */
    private function sessionPendingBooking(Request $request): ?BoatBooking
    {
        $bookingId = $this->sessionBookingId($request);

        return $bookingId === null ? null : $this->bookings->findPendingBooking($bookingId);
    }

    /**
     * Map a booking's contact details into the visitor form/summary shape.
     *
     * @return array{
     *     firstName: string,
     *     lastName: string,
     *     email: string,
     *     phone: string,
     *     street: string,
     *     postalCity: string,
     *     country: string,
     *     referral: string,
     *     requests: string|null,
     *     newsletter: bool
     * }
     */
    private function visitorFromBooking(BoatBooking $booking): array
    {
        $booking->loadMissing(['contactDetail', 'consents']);
        $contact = $booking->contactDetail;
        $newsletter = $booking->consents->contains(
            fn ($consent): bool => $consent->consent_type === 'newsletter' && $consent->accepted,
        );

        if ($contact === null) {
            return [
                'firstName' => '',
                'lastName' => '',
                'email' => '',
                'phone' => '',
                'street' => '',
                'postalCity' => '',
                'country' => '',
                'referral' => (string) ($booking->referral_source ?? ''),
                'requests' => $booking->special_requests,
                'newsletter' => $newsletter,
            ];
        }

        return [
            'firstName' => (string) $contact->first_name,
            'lastName' => (string) $contact->last_name,
            'email' => (string) $contact->email,
            'phone' => (string) $contact->mobile_number,
            'street' => (string) ($contact->address_line_1 ?? ''),
            'postalCity' => trim(implode(' ', array_filter([
                $contact->postal_code,
                $contact->city,
            ], fn (?string $part): bool => filled($part)))),
            'country' => WebsiteBookingService::countryLabel($contact->country_code),
            'referral' => (string) ($booking->referral_source ?? ''),
            'requests' => $booking->special_requests,
            'newsletter' => $newsletter,
        ];
    }

    /**
     * Build the confirmation-page payload from a persisted booking.
     *
     * @return array{
     *     reference: string,
     *     status: string,
     *     date: string|null,
     *     adults: int,
     *     children: int,
     *     total: float,
     *     deposit: float,
     *     balance: float,
     *     lines: list<array{label: string, detail: string, amount: float}>,
     *     quote: array<string, mixed>,
     *     experience: array<string, mixed>|null,
     *     visitor: array{
     *         firstName: string,
     *         lastName: string,
     *         email: string,
     *         phone: string,
     *         street: string,
     *         postalCity: string,
     *         country: string,
     *         referral: string,
     *         requests: string|null,
     *         newsletter: bool
     *     }
     * }
     */
    private function confirmationBooking(BoatBooking $booking): array
    {
        $booking->loadMissing([
            'contactDetail',
            'items.experienceCategory',
            'consents',
            'departure.experience',
            'departure.boat',
        ]);

        $departure = $booking->departure;
        $slug = (string) $departure->experience->slug;
        $experience = $slug !== '' ? $this->catalog->findDetailBySlug($slug) : null;
        $experience ??= $this->fallbackExperience($booking, $slug);

        $timezone = (string) ($departure->boat->timezone ?: config('app.timezone'));
        $adults = 0;
        $children = 0;
        $lines = [];

        foreach ($booking->items as $item) {
            /** @var BoatBookingItem $item */
            $category = $item->experienceCategory;
            $code = $category === null ? '' : (string) $category->code;

            if ($code === 'child') {
                $children += (int) $item->quantity;
            } else {
                $adults += (int) $item->quantity;
            }

            $unit = number_format((float) $item->unit_price, 2, '.', '');
            $lines[] = [
                'label' => sprintf('%d %s', (int) $item->quantity, (string) $item->category_name_snapshot),
                'detail' => sprintf('%d × €%s', (int) $item->quantity, $unit),
                'amount' => (float) $item->line_total,
            ];
        }

        return [
            'reference' => (string) $booking->booking_reference,
            'status' => (string) $booking->booking_status,
            'date' => $departure->departure_at->copy()->setTimezone($timezone)->toDateString(),
            'adults' => $adults,
            'children' => $children,
            'total' => (float) $booking->total_amount,
            'deposit' => (float) $booking->deposit_amount,
            'balance' => (float) $booking->balance_amount,
            'lines' => $lines,
            'quote' => $this->bookings->quoteFromBooking($booking),
            'experience' => $experience,
            'visitor' => $this->visitorFromBooking($booking),
        ];
    }

    /**
     * Build a minimal experience payload for confirmation when catalog lookup fails.
     *
     * @return array<string, mixed>
     */
    private function fallbackExperience(BoatBooking $booking, string $slug): array
    {
        $departure = $booking->departure;
        $experience = $departure->experience;
        $boat = $departure->boat;
        $timezone = (string) ($boat->timezone ?: config('app.timezone'));
        $start = $departure->departure_at->copy()->setTimezone($timezone)->format('H:i');
        $end = $departure->return_at->copy()->setTimezone($timezone)->format('H:i');

        return [
            'id' => (int) $experience->id,
            'slug' => $slug !== '' ? $slug : (string) $experience->slug,
            'name' => (string) $experience->title,
            'headline' => (string) ($experience->short_description ?? ''),
            'typeLabel' => '',
            'vessel' => (string) $boat->name,
            'location' => (string) ($boat->home_port ?? ''),
            'departure' => (string) ($boat->general_departure_area ?? $boat->home_port ?? ''),
            'capacity' => (int) ($boat->max_capacity ?? 0),
            'priceAdult' => '',
            'priceChild' => '',
            'adultLabel' => 'Adults',
            'childLabel' => 'Children',
            'adultAgeRange' => null,
            'childAgeRange' => null,
            'languages' => [],
            'included' => [],
            'bring' => [],
            'itinerary' => [],
            'requirements' => [],
            'gallery' => [],
            'intro' => (string) ($experience->short_description ?? ''),
            'description' => [],
            'specs' => [],
            'amenities' => [],
            'time' => "{$start} – {$end}",
            'duration' => '',
            'guidelines' => [],
            'policy' => [],
            'deposit' => [
                'rule_type' => (string) $booking->deposit_rule_type,
                'percentage' => $booking->deposit_percentage !== null ? (float) $booking->deposit_percentage : null,
                'fixed_amount' => $booking->deposit_fixed_amount !== null ? (float) $booking->deposit_fixed_amount : null,
            ],
        ];
    }
}
