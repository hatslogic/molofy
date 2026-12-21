<?php

namespace App\Modules\Setting\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Setting\Http\Requests\UpdateBoatBookingLockSettingRequest;
use App\Modules\Setting\Services\PlatformSettingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BoatBookingLockSettingController extends Controller
{
    /**
     * @param  PlatformSettingService  $platformSettingService  Shared platform settings service.
     */
    public function __construct(
        private readonly PlatformSettingService $platformSettingService,
    ) {}

    /**
     * Show the booking lock settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('booking-lock-settings/Index', [
            'setting' => $this->platformSettingService->bookingLock(),
        ]);
    }

    /**
     * Save the booking lock and return to the page with a success toast.
     */
    public function update(UpdateBoatBookingLockSettingRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->platformSettingService->saveBookingLock($request->lockData(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Booking lock settings saved.')]);

        return to_route('booking-lock-settings.edit');
    }
}
