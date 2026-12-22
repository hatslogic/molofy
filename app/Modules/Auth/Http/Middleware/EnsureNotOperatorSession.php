<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Provider\Services\OperatorAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Block shared operator portal sessions from account settings routes.
 */
class EnsureNotOperatorSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $isOperatorSession = $request->hasSession()
            && $request->session()->has(OperatorAuthService::SESSION_PROVIDER_ID);

        if ($isOperatorSession || ($user !== null && $user->hasRole(OperatorAuthService::ROLE_BOAT_OPERATOR) && ! $user->is_platform_admin)) {
            abort(403);
        }

        return $next($request);
    }
}
