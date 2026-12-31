<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Provider\Models\Provider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Write audit log entries for booking and provider actions.
 */
trait LogsAudit
{
    /**
     * Record an action with the names of the affected fields, never their values.
     *
     * @param  list<string>  $fields
     */
    protected function logAction(string $action, BoatBooking|Provider|null $entity, array $fields = [], string $actor = 'admin'): void
    {
        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'provider_id' => $entity instanceof Provider ? $entity->id : $entity?->provider_id,
            'actor_type' => $actor,
            'entity_type' => $entity === null ? 'bookings_export' : Str::snake(class_basename($entity)),
            'entity_id' => $entity === null ? 0 : $entity->id,
            'action' => $action,
            'new_values' => ['fields' => $fields],
        ]);
    }
}
