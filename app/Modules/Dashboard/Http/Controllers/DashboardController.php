<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Dashboard\Exports\DashboardExport;
use App\Modules\Dashboard\Http\Requests\ListDashboardBookingsRequest;
use App\Modules\Dashboard\Repositories\DashboardRepository;
use App\Modules\Dashboard\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Render the dashboard and serve its down payment overview.
 *
 * @phpstan-import-type DashboardFilters from DashboardRepository
 */
class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private readonly DashboardService $dashboardService) {}

    /**
     * Display the dashboard page; the overview itself is loaded by filter().
     */
    public function index(Request $request): Response
    {
        if (! $request->user()?->can('Bookings View')) {
            return Inertia::render('Dashboard');
        }

        return Inertia::render('Dashboard', [
            'filterOptions' => $this->dashboardService->filterOptions(),
        ]);
    }

    /**
     * Return the overview, operator breakdown and bookings for the filters.
     */
    public function filter(ListDashboardBookingsRequest $request): Response
    {
        $filters = $this->filters($request);
        $summary = null;
        $load = function () use (&$summary, $filters): array {
            return $summary ??= $this->dashboardService->summary($filters);
        };

        return Inertia::render('Dashboard', [
            'overview' => fn (): array => $load()['overview'],
            'operators' => fn (): array => $load()['operators'],
            'bookings' => fn () => $this->dashboardService->paginate($filters),
        ]);
    }

    /**
     * Download every booking in the period as a CSV file.
     */
    public function export(ListDashboardBookingsRequest $request): BinaryFileResponse
    {
        return (new DashboardExport($this->dashboardService->exportQuery($this->filters($request))))
            ->downloadCsv('down-payments');
    }

    /**
     * Read the dashboard filters from the request.
     *
     * @return DashboardFilters
     */
    private function filters(ListDashboardBookingsRequest $request): array
    {
        return [
            'departure_from' => $request->string('departure_from')->toString(),
            'departure_to' => $request->string('departure_to')->toString(),
            'provider' => $request->string('provider')->toString(),
            'search' => $request->string('search')->trim()->toString(),
            'sort_by' => $request->string('sort_by')->toString(),
            'per_page' => $request->integer('per_page', 10),
        ];
    }
}
