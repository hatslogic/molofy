<?php

namespace App\Modules\Provider\Services;

use App\Modules\Provider\Http\Resources\ProviderResource;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Repositories\ProviderRepository;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Business logic for presenting providers in the admin area.
 */
class ProviderService
{
    /**
     * Create a new provider service instance.
     */
    public function __construct(private ProviderRepository $providerRepository) {}

    /**
     * Get provider data for the admin index as frontend-ready arrays.
     *
     * @param  array{search?: string, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function getProviderData(array $filters): LengthAwarePaginator
    {
        return $this->providerRepository
            ->getProviders($filters)
            ->through(fn (Provider $provider): array => ProviderResource::make($provider)->toArray(request()));
    }
}
