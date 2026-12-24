<?php

namespace App\Modules\Experience\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Experience\Http\Requests\CloseDepartureRequest;
use App\Modules\Experience\Http\Requests\ListDepartureBookingsRequest;
use App\Modules\Experience\Http\Requests\ListDeparturesRequest;
use App\Modules\Experience\Http\Requests\UpdateDepartureSeatLimitRequest;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Services\DepartureAvailabilityService;
use App\Modules\Experience\Services\DepartureClosureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DepartureController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @param  DepartureAvailabilityService  $availabilityService  Service building departure availability data.
     * @param  DepartureClosureService  $closureService  Service closing departures and cancelling their bookings.
     */
    public function __construct(
        private readonly DepartureAvailabilityService $availabilityService,
        private readonly DepartureClosureService $closureService,
    ) {}

    /**
     * Show the departures page shell; calendar and list data are loaded by filter().
     *
     * @return Response Inertia response with boats and default filters only.
     */
    public function index(): Response
    {
        $boats = $this->availabilityService->boats();
        $boat = $this->resolveBoat(isset($boats[0]) ? (int) $boats[0]['id'] : null);

        return Inertia::render('departures/Index', [
            'boats' => $boats,
            'experiences' => [],
            'departures' => [],
            'list' => null,
            'filters' => [
                'boat' => $boat?->id,
                'experience' => null,
                'month' => Carbon::now($this->boatTimezone($boat))->format('Y-m'),
                'view' => 'calendar',
                'search' => '',
                'page' => 1,
            ],
        ]);
    }

    /**
     * Return departure calendar or list data for the posted filters.
     *
     * @param  ListDeparturesRequest  $request  Validated boat, experience, month and view filters.
     * @return Response Inertia response with the requested filter props.
     */
    public function filter(ListDeparturesRequest $request): Response
    {
        $boat = $this->resolveBoat($request->filled('boat') ? $request->integer('boat') : null);
        $month = $request->string('month')->toString()
            ?: Carbon::now($this->boatTimezone($boat))->format('Y-m');
        $experienceId = $request->filled('experience') ? $request->integer('experience') : null;
        $view = $request->string('view', 'calendar')->toString();
        $search = $request->string('search')->trim()->toString();
        $isList = $view === 'list';

        return Inertia::render('departures/Index', [
            'boats' => fn (): array => $this->availabilityService->boats(),
            'experiences' => fn (): array => $boat === null ? [] : $this->availabilityService->experiences($boat),
            'departures' => $boat === null || $isList ? [] : $this->availabilityService->monthDepartures($boat, $experienceId, $month),
            'list' => $boat === null || ! $isList ? null : $this->availabilityService->listDepartures($boat, $experienceId, $search),
            'filters' => [
                'boat' => $boat?->id,
                'experience' => $experienceId,
                'month' => $month,
                'view' => $view,
                'search' => $search,
                'page' => $request->integer('page', 1),
            ],
        ]);
    }

    /**
     * Show one departure with its seat summary and first page of bookings.
     *
     * @param  BoatDeparture  $departure  The departure resolved from the route.
     * @return Response Inertia response with the departure details, bookings and filters.
     */
    public function show(BoatDeparture $departure): Response
    {
        return Inertia::render('departures/Show', [
            'departure' => $this->availabilityService->detail($departure),
            'bookings' => $this->availabilityService->bookings($departure, ''),
            'filters' => [
                'search' => '',
                'page' => 1,
            ],
        ]);
    }

    /**
     * Return one page of bookings for a departure via POST.
     *
     * @param  ListDepartureBookingsRequest  $request  Validated booking search and page.
     * @param  BoatDeparture  $departure  The departure resolved from the route.
     * @return Response Inertia response with bookings and the active filters.
     */
    public function filterBookings(ListDepartureBookingsRequest $request, BoatDeparture $departure): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('departures/Show', [
            'bookings' => $this->availabilityService->bookings($departure, $search),
            'filters' => [
                'search' => $search,
                'page' => $request->integer('page', 1),
            ],
        ]);
    }

    /**
     * Save the places offered on a departure and return to the details page with a success toast.
     *
     * @param  UpdateDepartureSeatLimitRequest  $request  Validated assigned places.
     * @param  BoatDeparture  $departure  The departure resolved from the route.
     * @return RedirectResponse Redirect to the departure details.
     */
    public function updateSeatLimit(UpdateDepartureSeatLimitRequest $request, BoatDeparture $departure): RedirectResponse
    {
        $this->availabilityService->adjustSeatLimit($departure, $request->integer('seat_limit'));

        return $this->redirectWithToast(
            'departures.show',
            __('Assigned places saved.'),
            parameters: ['departure' => $departure],
        );
    }

    /**
     * Close a departure, optionally cancelling and refunding its confirmed bookings.
     *
     * @param  CloseDepartureRequest  $request  Validated closing options.
     * @param  BoatDeparture  $departure  The departure resolved from the route.
     * @return RedirectResponse Redirect to the departure details.
     */
    public function close(CloseDepartureRequest $request, BoatDeparture $departure): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->closureService->close($departure, $request->boolean('cancel_bookings'), $request->string('closure_reason')->trim()->toString(), $user);

        return $this->redirectWithToast(
            'departures.show',
            __('Departure closed.'),
            parameters: ['departure' => $departure],
        );
    }

    /**
     * Reopen a closed departure so its remaining seats can be booked again.
     *
     * @param  BoatDeparture  $departure  The departure resolved from the route.
     * @return RedirectResponse Redirect to the departure details.
     */
    public function reopen(BoatDeparture $departure): RedirectResponse
    {
        $this->closureService->reopen($departure);

        return $this->redirectWithToast(
            'departures.show',
            __('Departure reopened.'),
            parameters: ['departure' => $departure],
        );
    }

    /**
     * Resolve an active boat by id, or the first active boat when none is given.
     */
    private function resolveBoat(?int $boatId): ?Boat
    {
        if ($boatId !== null) {
            $boat = Boat::query()->active()->find($boatId);

            if ($boat !== null) {
                return $boat;
            }
        }

        return Boat::query()->active()->orderBy('id')->first();
    }

    /**
     * Timezone used for the default month filter.
     */
    private function boatTimezone(?Boat $boat): string
    {
        return $boat === null ? (string) config('app.timezone') : (string) $boat->timezone;
    }
}
