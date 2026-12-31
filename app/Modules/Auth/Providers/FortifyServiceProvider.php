<?php

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Actions\Fortify\ResetUserPassword;
use App\Modules\Auth\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses;
use Laravel\Passkeys\Passkeys;

/**
 * Fortify service provider for the Auth module.
 */
class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Force a full-page redirect on logout so the admin layout is discarded.
        $this->app->instance(LogoutResponse::class, new class implements LogoutResponse
        {
            public function toResponse($request)
            {
                return $request->wantsJson()
                    ? new JsonResponse('', 204)
                    : Inertia::location(url('/'));
            }
        });

        // Hide whether an email address has an account.
        $this->app->bind(Contracts\FailedPasswordResetLinkRequestResponse::class, fn () => new Responses\SuccessfulPasswordResetLinkRequestResponse(Password::RESET_LINK_SENT));
        $this->app->bind(Contracts\FailedPasswordResetResponse::class, fn () => new Responses\FailedPasswordResetResponse(Password::INVALID_TOKEN));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', Str::lower($request->email))->first();

            if (! $user) {
                Hash::make('unknown-user'); // Match the time of a real password check.
            }

            if (! $user || ! Hash::check($request->password, $user->password) || ! $user->is_active) {
                return null;
            }

            return $user;
        });

        Passkeys::authorizeLoginUsing(function (Request $request, Authenticatable $user): bool {
            return $user instanceof User && $user->is_active;
        });

        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify Inertia views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::confirmPasswordView(fn () => Inertia::render('settings/ConfirmPassword'));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));
    }

    /**
     * Configure Fortify rate limiters.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
