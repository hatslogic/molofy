<?php

namespace App\Modules\Provider\Http\Middleware;

use App\Modules\Provider\Services\OperatorAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Require a valid operator portal session for the scan key in the route.
 */
class EnsureOperatorAuthenticated
{
    /**
     * Create a new middleware instance.
     */
    public function __construct(private readonly OperatorAuthService $auth) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $scanKey = (string) $request->route('scanKey');

        if ($this->auth->findActiveAccessByScanKey($scanKey) === null) {
            $this->auth->forgetSession($request);

            abort(404);
        }

        $provider = $this->auth->resolveAuthenticatedProvider($request);

        if ($provider === null
            || $request->session()->get(OperatorAuthService::SESSION_SCAN_KEY) !== $scanKey
            || $request->user()?->hasRole(OperatorAuthService::ROLE_BOAT_OPERATOR) !== true) {
            $this->auth->forgetSession($request);

            if ($request->expectsJson()) {
                abort(401, __('Please sign in with your PIN to continue.'));
            }

            return redirect()->route('operator.login', ['scanKey' => $scanKey]);
        }

        $request->attributes->set('operator_provider', $provider);

        return $next($request);
    }
}
