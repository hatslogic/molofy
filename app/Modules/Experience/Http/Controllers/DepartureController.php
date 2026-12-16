<?php

namespace App\Modules\Experience\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Experience\Http\Requests\CloseDepartureRequest;
use App\Modules\Experience\Http\Requests\DepartureIndexRequest;
use App\Modules\Experience\Http\Requests\DepartureShowRequest;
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
     * Show the departures and availability page for one boat and month.
     *
     * @param  DepartureIndexRequest  $request  Validated boat, experience, month and view filters.
     * @return Response Inertia response with boats, experiences, calendar departures or the list page, and active filters.
     */
    public function index(DepartureIndexRequest $request): Response
    {
        $boats = $this->availabilityService->boats();

        $boat = Boat::query()->active()->find($request->integer('boat'))
            ?? Boat::query()->active()->orderBy('id')->first();

        $boat?->loadMissing('provider:id,company_name');

        $month = $request->string('month')->toString()
            ?: Carbon::now($boat->timezone ?? config('app.timezone'))->format('Y-m');
        $experienceId = $request->filled('experience') ? $request->integer('experience') : null;
        $view = $request->string('view', 'calendar')->toString();
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('departures/Index', [
            'boats' => $boats,
            'experiences' => $boat === null ? [] : $this->availabilityService->experiences($boat),
            'departures' => $boat === null || $view === 'list' ? [] : $this->availabilityService->monthDepartures($boat, $experienceId, $month),
            'list' => $boat === null || $view !== 'list' ? null : $this->availabilityService->listDepartures($boat, $experienceId, $search),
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
     * Show one departure with its seat summary and a page of its bookings.
     *
     * @param  DepartureShowRequest  $request  Validated booking search and page.
     * @param  BoatDeparture  $departure  The departure resolved from the route.
     * @return Response Inertia response with the departure details, its bookings and the active filters.
     */
    public function show(DepartureShowRequest $request, BoatDeparture $departure): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('departures/Show', [
            'departure' => $this->availabilityService->detail($departure),
            'bookings' => $this->availabilityService->bookings($departure, $search),
            'filters' => [
                'search' => $search,
                'page' => $request->integer('page', 1),
            ],
        ]);
    }

    /**
     * Save the places offered on a departure and return to the page with a success toast.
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
}
