<?php

namespace App\Modules\Core\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller as BaseController;
use Inertia\Inertia;

/**
 * Base controller for Core module.
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Flash a toast message and redirect to the given named route.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function redirectWithToast(string $route, string $message, string $type = 'success', array $parameters = []): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => $type,
            'message' => $message,
        ]);

        return to_route($route, $parameters);
    }
}
