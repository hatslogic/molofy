<?php

namespace App\Modules\Core\Models;

use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * Activity log row with translated booking history sentences.
 *
 * @property array<string, string>|null $descriptions
 */
class Activity extends SpatieActivity
{
    /**
     * Cast the extra booking history translations.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'descriptions' => 'array',
        ];
    }
}
