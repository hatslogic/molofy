<?php

namespace App\Modules\Provider\Repositories;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Repositories\CommonFilterRepository;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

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

    /**
     * Find active scan access whose link ends with the given key.
     */
    public function findActiveAccessByScanKey(string $scanKey): ?BoatProviderScanAccess
    {
        $key = trim($scanKey);

        if ($key === '' || Str::contains($key, '/')) {
            return null;
        }

        $access = BoatProviderScanAccess::query()
            ->with('provider')
            ->where('is_active', true)
            ->whereNotNull('scan_link')
            ->where('scan_link', 'like', '%/'.addcslashes($key, '%_\\'))
            ->orderByDesc('id')
            ->first();

        if ($access === null || Str::afterLast((string) $access->scan_link, '/') !== $key) {
            return null;
        }

        return $access;
    }

    /**
     * Find the active user with the given role linked to the provider.
     */
    public function findOperatorUser(Provider $provider, string $roleName): ?User
    {
        return $provider->users()
            ->where('users.is_active', true)
            ->wherePivot('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', $roleName))
            ->first();
    }
}
