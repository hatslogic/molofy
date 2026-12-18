<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Website\Services\WebsiteCatalogService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BoatController extends Controller
{
    /**
     * Create a boat controller backed by the public website catalog.
     */
    public function __construct(
        private readonly WebsiteCatalogService $catalog,
    ) {}

    /**
     * Show the list of boat experiences, optionally filtered by date and guests.
     */
    public function index(Request $request): Response
    {
        $date = $request->string('date')->toString();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null;

        $guests = $request->integer('guests');
        $guests = $guests >= 1 ? $guests : null;

        return Inertia::render('website/boats/Index', [
            'experiences' => $this->catalog->listCards($date, $guests),
            'filters' => [
                'date' => $date,
                'guests' => $guests,
            ],
        ]);
    }

    /**
     * Show a single boat experience by slug.
     */
    public function show(string $slug): Response
    {
        $experience = $this->catalog->findDetailBySlug($slug);

        abort_if($experience === null, 404);

        return Inertia::render('website/boats/Show', [
            'experience' => $experience,
            'related' => $this->catalog->relatedCards($experience['id']),
            'availability' => $this->catalog->availabilityBySlug($slug),
        ]);
    }
}
