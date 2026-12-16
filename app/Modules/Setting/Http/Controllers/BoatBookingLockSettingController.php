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

        $this->platformSettingService->saveBookingLock(
            (int) $request->validated('lock_days_before'),
            (string) $request->validated('lock_time'),
            (string) $request->validated('timezone'),
            $user,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Booking lock settings saved.')]);

        return to_route('booking-lock-settings.edit');
    }
}
