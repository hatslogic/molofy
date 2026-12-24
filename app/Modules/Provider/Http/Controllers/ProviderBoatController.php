<?php

namespace App\Modules\Provider\Http\Controllers;

use App\Modules\Boat\Models\Boat;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Provider\Http\Requests\DestroyBoatSeasonalPriceRequest;
use App\Modules\Provider\Http\Requests\ProviderBoatValidationRequest;
use App\Modules\Provider\Http\Requests\StoreBoatSeasonalPriceRequest;
use App\Modules\Provider\Http\Requests\UpdateBoatBasePricesRequest;
use App\Modules\Provider\Http\Requests\UpdateBoatSeasonalPriceRequest;
use App\Modules\Provider\Http\Requests\UpdateBoatTimesRequest;
use App\Modules\Provider\Http\Resources\ProviderBoatShowResource;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Services\ProviderBoatService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProviderBoatController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private readonly ProviderBoatService $boatService) {}

    /**
     * Show boat experience, times, and prices for a provider boat.
     */
    public function show(Provider $provider, Boat $boat): Response
    {
        return Inertia::render('providers/BoatShow', [
            'boat' => ProviderBoatShowResource::make($this->boatService->show($boat))->resolve(),
        ]);
    }

    /**
     * Update the boat's online seat limit and experience schedules ($provider scopes the boat binding).
     */
    public function update(ProviderBoatValidationRequest $request, Provider $provider, Boat $boat): RedirectResponse
    {
        $this->boatService->update($boat, $request->validated());

        return $this->redirectWithToast('providers.index', __('Boat updated successfully.'));
    }

    /**
     * Update one experience schedule and the boat online seat limit.
     */
    public function updateTimes(UpdateBoatTimesRequest $request, Provider $provider, Boat $boat): RedirectResponse
    {
        $departure = $request->validated('default_departure_time');
        $return = $request->validated('default_return_time');

        $this->boatService->updateTimes($boat, [
            'experience_id' => $request->integer('experience_id'),
            'online_seat_limit' => $request->integer('online_seat_limit'),
            'default_departure_time' => is_string($departure) ? $departure : null,
            'default_return_time' => is_string($return) ? $return : null,
        ]);

        return $this->redirectWithToast(
            'providers.boats.show',
            __('Boat times updated successfully.'),
            parameters: [
                'provider' => $provider->id,
                'boat' => $boat->id,
                'experience' => $request->integer('experience_id'),
            ],
        );
    }

    /**
     * Update category base prices for one experience.
     */
    public function updateBasePrices(UpdateBoatBasePricesRequest $request, Provider $provider, Boat $boat): RedirectResponse
    {
        $categories = [];

        foreach ($request->validated('categories') as $category) {
            $categories[] = [
                'id' => (int) $category['id'],
                'base_price' => $category['base_price'],
            ];
        }

        $this->boatService->updateBasePrices($boat, [
            'experience_id' => $request->integer('experience_id'),
            'categories' => $categories,
        ]);

        return $this->redirectWithToast(
            'providers.boats.show',
            __('Base prices updated successfully.'),
            parameters: [
                'provider' => $provider->id,
                'boat' => $boat->id,
                'experience' => $request->integer('experience_id'),
            ],
        );
    }

    /**
     * Store recurring seasonal month prices for one experience.
     */
    public function storeSeasonalPrices(StoreBoatSeasonalPriceRequest $request, Provider $provider, Boat $boat): RedirectResponse
    {
        $this->boatService->storeSeasonalPrices($boat, [
            'experience_id' => $request->integer('experience_id'),
            'season_id' => $request->integer('season_id'),
            'prices' => $this->seasonalPrices($request),
        ]);

        return $this->redirectWithToast(
            'providers.boats.show',
            __('Seasonal prices saved successfully.'),
            parameters: [
                'provider' => $provider->id,
                'boat' => $boat->id,
                'experience' => $request->integer('experience_id'),
            ],
        );
    }

    /**
     * Update recurring seasonal month prices for one experience.
     */
    public function updateSeasonalPrices(UpdateBoatSeasonalPriceRequest $request, Provider $provider, Boat $boat, int $month): RedirectResponse
    {
        $this->boatService->updateSeasonalPrices($boat, $month, [
            'experience_id' => $request->integer('experience_id'),
            'prices' => $this->seasonalPrices($request),
        ]);

        return $this->redirectWithToast(
            'providers.boats.show',
            __('Seasonal prices updated successfully.'),
            parameters: [
                'provider' => $provider->id,
                'boat' => $boat->id,
                'experience' => $request->integer('experience_id'),
            ],
        );
    }

    /**
     * Delete recurring seasonal month prices for one experience.
     */
    public function destroySeasonalPrices(DestroyBoatSeasonalPriceRequest $request, Provider $provider, Boat $boat, int $month): RedirectResponse
    {
        $experienceId = $request->integer('experience_id');
        $this->boatService->deleteSeasonalPrices($boat, $experienceId, $month);

        return $this->redirectWithToast(
            'providers.boats.show',
            __('Seasonal prices deleted successfully.'),
            parameters: [
                'provider' => $provider->id,
                'boat' => $boat->id,
                'experience' => $experienceId,
            ],
        );
    }

    /**
     * Map validated category prices for store or update.
     *
     * @return list<array{category_id: int, price: numeric-string|int|float}>
     */
    private function seasonalPrices(StoreBoatSeasonalPriceRequest|UpdateBoatSeasonalPriceRequest $request): array
    {
        $prices = [];

        foreach ($request->validated('prices') as $row) {
            $prices[] = [
                'category_id' => (int) $row['category_id'],
                'price' => $row['price'],
            ];
        }

        return $prices;
    }
}
