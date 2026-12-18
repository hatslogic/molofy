<?php

namespace App\Modules\Provider\Repositories;

use App\Modules\Core\Repositories\CommonFilterRepository;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Data access for providers and their scan access credentials.
 */
class ProviderRepository
{
    /**
     * Create a new provider repository instance.
     */
    public function __construct(private CommonFilterRepository $commonFilter) {}

    /**
     * Paginate providers by company name with an optional search.
     *
     * @param  array{search?: string, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, Provider>
     */
    public function getProviders(array $filters): LengthAwarePaginator
    {
        $query = Provider::with([
            'scanAccess',
            'boats.boatType',
            'boats.experiences' => fn ($experiences) => $experiences->orderBy('sort_order')->orderBy('id'),
        ]);

        $this->commonFilter->searchToMultipleFields($query, ['company_name', 'provider_code', 'contact_person', 'email', 'phone'], $filters['search'] ?? '');

        return $query
            ->orderBy('company_name')
            ->orderBy('id')
            ->paginate(max(5, min(50, (int) ($filters['per_page'] ?? 10))));
    }

    /**
     * Determine whether any provider already uses the given scan link.
     */
    public function scanLinkExists(string $link): bool
    {
        return BoatProviderScanAccess::query()->where('scan_link', $link)->exists();
    }

    /**
     * Save fresh scan credentials for the provider and bump the version.
     *
     * @param  array{scan_link: string, pin_encrypted: string}  $credentials
     */
    public function renewScanAccess(Provider $provider, array $credentials, int $renewedBy): BoatProviderScanAccess
    {
        $access = $provider->scanAccess()->firstOrNew();
        $access->credential_version++;

        $access->fill($credentials + [
            'is_active' => true,
            'renewed_at' => now(),
            'renewed_by' => $renewedBy,
        ])->save();

        return $access;
    }
}
