<?php

namespace App\Modules\Provider\Http\Controllers;

use App\Modules\Core\Concerns\LogsAudit;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Provider\Http\Requests\ProviderListRequest;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Services\ProviderScanAccessService;
use App\Modules\Provider\Services\ProviderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProviderController extends Controller
{
    use LogsAudit;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        private ProviderService $providerService,
        private ProviderScanAccessService $scanAccessService,
    ) {}

    /**
     * Display the providers page shell; the list is loaded by filter().
     */
    public function index(): Response
    {
        return Inertia::render('providers/Index');
    }

    /**
     * Return the filtered, paginated providers list via POST.
     */
    public function filter(ProviderListRequest $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'per_page' => $request->integer('per_page', 10),
        ];

        return Inertia::render('providers/Index', [
            'providers' => $this->providerService->getProviderData($filters),
        ]);
    }

    /**
     * Regenerate the provider's private scan link and PIN.
     */
    public function regenerateScanAccess(Request $request, Provider $provider): RedirectResponse
    {
        $emailed = $this->scanAccessService->regenerate($provider, $request->user());
        $this->logAction('provider.pin_renewed', $provider, ['scan_link', 'pin_encrypted']);

        return $this->redirectWithToast(
            'providers.index',
            $emailed
                ? __('Scan link and PIN regenerated and emailed to the provider.')
                : __('Scan link and PIN regenerated, but the email could not be sent. Share them with the provider manually.'),
        );
    }
}
