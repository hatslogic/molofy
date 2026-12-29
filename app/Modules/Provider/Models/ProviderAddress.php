<?php

namespace App\Modules\Provider\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderAddress extends Model
{
    protected $fillable = [
        'provider_id',
        'address_type',
        'address_line_1',
        'address_line_2',
        'city',
        'postal_code',
        'state',
        'country_code',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}
