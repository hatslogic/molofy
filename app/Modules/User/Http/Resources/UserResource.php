<?php

namespace App\Modules\User\Http\Resources;

use App\Modules\Auth\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Presents a user for the admin Inertia pages.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Map the user to its frontend array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => (bool) $this->is_active,
            'roles' => $this->roles->pluck('name')->all(),
            'created_date' => $this->created_date,
        ];
    }
}
