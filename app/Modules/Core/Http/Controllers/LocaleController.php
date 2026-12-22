<?php

namespace App\Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Handle switching the active application locale.
 */
class LocaleController
{
    /**
     * Update the active locale for the current user or guest session.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var array<string, array{name: string, dir: string}> $supportedLocales */
        $supportedLocales = config('localization.supported_locales', []);

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys($supportedLocales))],
        ]);

        /** @var string $locale */
        $locale = $validated['locale'];

        if ($request->user() !== null) {
            $request->user()->update(['locale' => $locale]);
        }

        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        return back()->withCookie(
            cookie('locale', $locale, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'),
        );
    }
}
