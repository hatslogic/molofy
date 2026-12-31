<?php

namespace App\Modules\Core\Models;

use App\Modules\Booking\Models\BoatEmailNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplate extends Model
{
    protected $fillable = [
        'template_code',
        'locale',
        'subject',
        'body',
        'version',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<BoatEmailNotification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(BoatEmailNotification::class, 'template_id');
    }
}
