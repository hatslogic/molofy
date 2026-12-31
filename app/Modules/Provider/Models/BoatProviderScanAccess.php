<?php

namespace App\Modules\Provider\Models;

use App\Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $renewed_at
 */
class BoatProviderScanAccess extends Model
{
    protected $table = 'boat_provider_scan_access';

    protected $fillable = [
        'provider_id',
        'is_active',
        'credential_version',
        'renewed_at',
        'renewed_by',
        'scan_link',
        'pin_encrypted',
    ];

    protected $hidden = [
        'pin_encrypted',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pin_encrypted' => 'encrypted',
            'is_active' => 'boolean',
            'credential_version' => 'integer',
            'renewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<User, $this> */
    public function renewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'renewed_by');
    }
}
