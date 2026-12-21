<?php

namespace App\Modules\Provider\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Provider\Http\Requests\OperatorPinLoginRequest;
use App\Modules\Provider\Services\OperatorAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PIN login and logout for the operator / provider scan portal.
 */
class OperatorAuthController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private readonly OperatorAuthService $auth) {}

    /**
     * Show the PIN login page for a private scan link.
     */
    public function showLogin(Request $request, string $scanKey): Response|RedirectResponse
    {
        $access = $this->auth->requireActiveAccess($scanKey);

        if ($this->auth->sessionMatchesScanKey($request, $scanKey)) {
            return redirect()->route('operator.qr', ['scanKey' => $scanKey]);
        }

        return Inertia::render('operator/Login', [
            'scanKey' => $scanKey,
            'companyName' => $access->provider->company_name,
            'pinLength' => max(1, (int) config('molofy.provider_pin_length')),
        ]);
    }

    /**
     * Authenticate the operator with the shared PIN.
     */
    public function login(OperatorPinLoginRequest $request, string $scanKey): RedirectResponse
    {
        $this->auth->login($request, $scanKey, (string) $request->validated('pin'));

        return redirect()->route('operator.qr', ['scanKey' => $scanKey]);
    }

    /**
     * End the operator portal session and return to the PIN login.
     */
    public function logout(Request $request, string $scanKey): RedirectResponse
    {
        $this->auth->logout($request);

        return redirect()->route('operator.login', ['scanKey' => $scanKey]);
    }
}
