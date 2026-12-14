<?php

namespace App\Modules\Provider\Http\Controllers;

use App\Modules\Boat\Models\Boat;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Provider\Http\Requests\ProviderBoatValidationRequest;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Services\ProviderBoatService;
use Illuminate\Http\RedirectResponse;

class ProviderBoatController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private ProviderBoatService $boatService) {}

    /**
     * Update the boat's online seat limit and experience schedules ($provider scopes the boat binding).
     */
    public function update(ProviderBoatValidationRequest $request, Provider $provider, Boat $boat): RedirectResponse
    {
        $this->boatService->update($boat, $request->validated());

        return $this->redirectWithToast('providers.index', __('Boat updated successfully.'));
    }
}
