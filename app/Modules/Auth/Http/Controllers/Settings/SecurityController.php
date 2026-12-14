<?php

namespace App\Modules\Auth\Http\Controllers\Settings;

use App\Modules\Auth\Http\Requests\Settings\PasswordUpdateRequest;
use App\Modules\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Show the user's security settings page.
     */
    public function edit(Request $request): Response
    {
        $canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        $props = [
            'canManagePasskeys' => Features::canManagePasskeys(),
            'passkeys' => [],
            'canManageTwoFactor' => $canManageTwoFactor,
        ];

        if ($canManageTwoFactor) {
            $props['twoFactorEnabled'] = $request->user()->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return Inertia::render('settings/Security', $props);
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->password,
        ]);

        return $this->redirectWithToast('security.edit', __('Password updated successfully.'));
    }
}
