<?php

namespace App\Modules\Provider\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Repositories\ProviderRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for operator portal PIN login against scan access credentials.
 */
class OperatorAuthService
{
    public const SESSION_PROVIDER_ID = 'operator_provider_id';

    public const SESSION_SCAN_KEY = 'operator_scan_key';

    public const SESSION_CREDENTIAL_VERSION = 'operator_credential_version';

    public const ROLE_BOAT_OPERATOR = 'boat_operator';

    /**
     * Create a new operator auth service instance.
     */
    public function __construct(private readonly ProviderRepository $providers) {}

    /**
     * Find active scan access whose link ends with the given key.
     */
    public function findActiveAccessByScanKey(string $scanKey): ?BoatProviderScanAccess
    {
        return $this->providers->findActiveAccessByScanKey($scanKey);
    }

    /**
     * Resolve active scan access for the key or abort with 404.
     */
    public function requireActiveAccess(string $scanKey): BoatProviderScanAccess
    {
        return $this->findActiveAccessByScanKey($scanKey)
            ?? abort(404);
    }

    /**
     * Verify the PIN, open the portal session, and log in the provider's operator user.
     *
     * @throws ValidationException
     */
    public function login(Request $request, string $scanKey, string $pin): Provider
    {
        $access = $this->requireActiveAccess($scanKey);
        $rateKey = $this->rateLimitKey($scanKey, $request->ip() ?? 'unknown');

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'pin' => __('Too many attempts. Please try again later.'),
            ]);
        }

        if (! hash_equals((string) $access->pin_encrypted, $pin)) {
            RateLimiter::hit($rateKey, 60);

            throw ValidationException::withMessages([
                'pin' => __('The PIN is incorrect.'),
            ]);
        }

        $provider = $access->provider;
        $user = $this->resolveOperatorUser($provider);

        if ($user === null) {
            RateLimiter::hit($rateKey, 60);

            throw ValidationException::withMessages([
                'pin' => __('No operator account is set up for this provider.'),
            ]);
        }

        RateLimiter::clear($rateKey);

        $request->session()->regenerate();
        Auth::login($user);
        $request->session()->put([
            self::SESSION_PROVIDER_ID => $provider->id,
            self::SESSION_SCAN_KEY => $scanKey,
            self::SESSION_CREDENTIAL_VERSION => $access->credential_version,
        ]);

        return $provider;
    }

    /**
     * Remove operator portal keys without destroying the whole session.
     */
    public function forgetSession(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_PROVIDER_ID,
            self::SESSION_SCAN_KEY,
            self::SESSION_CREDENTIAL_VERSION,
        ]);
    }

    /**
     * Clear the operator portal session and log out the authenticated user.
     */
    public function logout(Request $request): void
    {
        $this->forgetSession($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Whether the request already has a valid portal session for this scan key.
     */
    public function sessionMatchesScanKey(Request $request, string $scanKey): bool
    {
        return $request->session()->get(self::SESSION_SCAN_KEY) === $scanKey
            && $this->resolveAuthenticatedProvider($request) !== null
            && $request->user()?->hasRole(self::ROLE_BOAT_OPERATOR) === true;
    }

    /**
     * Load the provider from the portal session when credentials are still valid.
     */
    public function resolveAuthenticatedProvider(Request $request): ?Provider
    {
        $providerId = $request->session()->get(self::SESSION_PROVIDER_ID);
        $scanKey = $request->session()->get(self::SESSION_SCAN_KEY);
        $version = $request->session()->get(self::SESSION_CREDENTIAL_VERSION);

        if (! is_int($providerId) && ! ctype_digit((string) $providerId)) {
            return null;
        }

        if (! is_string($scanKey) || $scanKey === '') {
            return null;
        }

        $access = $this->findActiveAccessByScanKey($scanKey);

        if ($access === null
            || (int) $access->provider_id !== (int) $providerId
            || (int) $access->credential_version !== (int) $version) {
            return null;
        }

        return $access->provider;
    }

    /**
     * Find the active boat-operator user already linked to the provider.
     */
    public function resolveOperatorUser(Provider $provider): ?User
    {
        return $this->providers->findOperatorUser($provider, self::ROLE_BOAT_OPERATOR);
    }

    /**
     * Build the rate-limiter key for PIN attempts on a scan link.
     */
    private function rateLimitKey(string $scanKey, string $ip): string
    {
        return 'operator-login:'.Str::lower($scanKey).'|'.$ip;
    }
}
