<?php

namespace App\Modules\Provider\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatEmailNotification;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Provider\Database\Factories\ProviderFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseFactory(ProviderFactory::class)]
class Provider extends Model
{
    /** @use HasFactory<ProviderFactory> */
    use HasFactory;

    protected $fillable = [
        'provider_code',
        'company_name',
        'contact_person',
        'email',
        'phone',
        'whatsapp_number',
        'website_url',
        'preferred_language',
        'accepted_payment_methods',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'accepted_payment_methods' => 'array',
        ];
    }

    /** @return HasMany<Boat, $this> */
    public function boats(): HasMany
    {
        return $this->hasMany(Boat::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'provider_users')
            ->withPivot(['role', 'is_active'])
            ->withTimestamps();
    }

    /** @return BelongsToMany<ProviderType, $this> */
    public function providerTypes(): BelongsToMany
    {
        return $this->belongsToMany(ProviderType::class, 'provider_type_assignments');
    }

    /** @return HasMany<ProviderUser, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(ProviderUser::class);
    }

    /** @return HasMany<ProviderAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(ProviderAddress::class);
    }

    /** @return HasOne<BoatProviderScanAccess, $this> */
    public function scanAccess(): HasOne
    {
        return $this->hasOne(BoatProviderScanAccess::class);
    }

    /** @return HasMany<BoatBookingCheckIn, $this> */
    public function checkIns(): HasMany
    {
        return $this->hasMany(BoatBookingCheckIn::class);
    }

    /** @return HasMany<BoatEmailNotification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(BoatEmailNotification::class);
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
