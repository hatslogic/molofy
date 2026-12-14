<?php

namespace App\Modules\Provider\Http\Resources;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Provider\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Provider data for the operator cards and view modal.
 *
 * @mixin Provider
 */
class ProviderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $access = $this->scanAccess;
        $canEdit = (bool) $request->user()?->can('Providers Edit');

        return [
            ...$this->resource->only(['id', 'company_name', 'contact_person', 'email', 'phone']),
            'accepted_payment_methods' => $this->accepted_payment_methods ?? [],
            'boats_count' => $this->boats->count(),
            'experiences_count' => $this->boats->sum(fn (Boat $boat): int => $boat->experiences->count()),
            'boats' => $this->boats->map(fn (Boat $boat): array => [
                ...$boat->only(['id', 'name', 'max_capacity', 'online_seat_limit']),
                'boat_type' => $boat->boatType?->name,
                'is_active' => (bool) $boat->is_active,
                'experiences' => $boat->experiences->map(fn (BoatExperience $experience): array => [
                    ...$experience->only(['id', 'title']),
                    'default_departure_time' => $this->formatTime($experience->default_departure_time),
                    'default_return_time' => $this->formatTime($experience->default_return_time),
                    'is_active' => (bool) $experience->is_active,
                ])->all(),
            ])->all(),
            // The link and PIN are only shown to users who can edit providers.
            'scan_access' => $access === null ? null : [
                'scan_link' => $canEdit ? $access->scan_link : null,
                'pin' => $canEdit ? $access->pin_encrypted : null,
            ],
        ];
    }

    /**
     * Format a time as HH:MM.
     */
    private function formatTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }
}
