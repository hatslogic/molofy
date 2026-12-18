<?php

namespace App\Modules\Provider\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Notifications\ProviderScanAccessNotification;
use App\Modules\Provider\Repositories\ProviderRepository;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Business logic for renewing a provider's private scan link and PIN.
 */
class ProviderScanAccessService
{
    /**
     * Create a new provider scan access service instance.
     */
    public function __construct(private ProviderRepository $providerRepository) {}

    /**
     * Issue a new scan link and PIN, invalidating the previous ones, then email them to the provider.
     *
     * @return bool Whether the credentials email was sent (or queued).
     */
    public function regenerate(Provider $provider, User $user): bool
    {
        $link = $this->buildScanLink($provider->company_name);
        $pin = $this->generatePin();

        $this->providerRepository->renewScanAccess($provider, ['scan_link' => $link, 'pin_encrypted' => $pin], $user->id);

        return $this->sendCredentials($provider, $link, $pin);
    }

    /**
     * Build a unique private scan link ending in a key such as "ccd-0bfa7e" (company initials plus random characters).
     */
    public function buildScanLink(string $companyName): string
    {
        $base = trim((string) config('molofy.provider_scan_path'), '/');

        if (! preg_match('#^https?://#i', $base)) {
            $base = rtrim((string) config('app.url'), '/').'/'.$base;
        }

        $prefix = Str::of(Str::slug($companyName))
            ->explode('-')
            ->map(fn (string $word): string => Str::substr($word, 0, 1))
            ->take(5)
            ->implode('') ?: 'op';

        do {
            $link = $base.'/'.$prefix.'-'.Str::lower(Str::random(6));
        } while ($this->providerRepository->scanLinkExists($link));

        return $link;
    }

    /**
     * Generate a zero-padded numeric PIN with the configured number of digits.
     */
    private function generatePin(): string
    {
        $length = max(1, (int) config('molofy.provider_pin_length'));

        return str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
    }

    /**
     * Email the new link and PIN to the provider; a delivery failure is logged but never undoes the renewal.
     *
     * @return bool Whether the email was sent (or queued).
     */
    private function sendCredentials(Provider $provider, string $link, string $pin): bool
    {
        try {
            $notification = (new ProviderScanAccessNotification(
                $provider->contact_person,
                $provider->company_name,
                $link,
                $pin,
            ))->locale($provider->preferred_language);

            $pending = Notification::route('mail', $provider->email);

            config('molofy.queue_provider_scan_access')
                ? $pending->notify($notification)
                : $pending->notifyNow($notification);

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
