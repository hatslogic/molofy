<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Provider\Services\OperatorAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Middleware;

/**
 * Share Inertia request data such as auth, locale, and validation errors.
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn () => [
                'user' => $request->user()?->only(['id', 'name', 'locale']),
                'permissions' => $request->user()?->getAllPermissions()->pluck('name')->values()->all() ?? [],
            ],
            'operator' => function () use ($request): ?array {
                $scanKey = $request->session()->get(OperatorAuthService::SESSION_SCAN_KEY);

                if (! is_string($scanKey) || $scanKey === '') {
                    return null;
                }

                return ['scan_key' => $scanKey];
            },
            'locale' => fn () => App::getLocale(),
        ];
    }

    /**
     * Define the props that are shared once and remembered across navigations.
     *
     * @return array<string, callable>
     */
    public function shareOnce(Request $request): array
    {
        return [
            'locales' => fn () => $this->availableLocales(),
            'currency' => fn (): array => config('currency'),
        ];
    }

    /**
     * Return supported locales formatted for the frontend.
     *
     * @return list<array{code: string, name: string, dir: string}>
     */
    protected function availableLocales(): array
    {
        /** @var array<string, array{name: string, dir: string}> $supported */
        $supported = config('localization.supported_locales', []);

        $locales = [];

        foreach ($supported as $code => $meta) {
            $locales[] = [
                'code' => $code,
                'name' => $meta['name'],
                'dir' => $meta['dir'],
            ];
        }

        return $locales;
    }
}
