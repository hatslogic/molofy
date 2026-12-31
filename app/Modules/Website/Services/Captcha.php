<?php

namespace App\Modules\Website\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cloudflare Turnstile captcha for bookings.
 */
class Captcha
{
    /**
     * Return the site key, or null when captcha is off.
     */
    public function siteKey(): ?string
    {
        $siteKey = config('services.turnstile.site_key');
        $secret = config('services.turnstile.secret');

        if (! is_string($siteKey) || $siteKey === '' || ! is_string($secret) || $secret === '') {
            return null;
        }

        return $siteKey;
    }

    /**
     * Check a captcha token.
     */
    public function verify(string $token, ?string $ip): bool
    {
        if ($this->siteKey() === null) {
            return true;
        }

        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]);
        } catch (Throwable) {
            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
