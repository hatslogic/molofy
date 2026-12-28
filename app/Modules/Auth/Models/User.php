<?php

namespace App\Modules\Auth\Models;

use App\Modules\Auth\Database\Factories\UserFactory;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingMove;
use App\Modules\Booking\Models\BoatBookingNote;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Payments\Models\BoatRefund;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Setting\Models\BoatCancellationSetting;
use App\Modules\Setting\Models\BoatDepositSetting;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * User model moved to the Auth module.
 */
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'locale',
        'is_platform_admin',
        'preferred_language',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for arrays.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsToMany<Provider, $this> */
    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(
            Provider::class,
            'provider_users',
        )->withPivot(['role', 'is_active'])->withTimestamps();
    }

    /** @return HasMany<BoatProviderScanAccess, $this> */
    public function scanAccessRenewals(): HasMany
    {
        return $this->hasMany(BoatProviderScanAccess::class, 'renewed_by');
    }

    /** @return HasMany<BoatDepositSetting, $this> */
    public function updatedDepositSettings(): HasMany
    {
        return $this->hasMany(BoatDepositSetting::class, 'updated_by');
    }

    /** @return HasMany<BoatCancellationSetting, $this> */
    public function updatedCancellationSettings(): HasMany
    {
        return $this->hasMany(BoatCancellationSetting::class, 'updated_by');
    }

    /** @return HasMany<BoatBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(BoatBooking::class, 'customer_user_id');
    }

    /** @return HasMany<BoatBookingNote, $this> */
    public function bookingNotes(): HasMany
    {
        return $this->hasMany(BoatBookingNote::class);
    }

    /** @return HasMany<BoatBookingCancellation, $this> */
    public function bookingCancellations(): HasMany
    {
        return $this->hasMany(BoatBookingCancellation::class, 'cancelled_by');
    }

    /** @return HasMany<BoatRefund, $this> */
    public function initiatedRefunds(): HasMany
    {
        return $this->hasMany(BoatRefund::class, 'initiated_by');
    }

    /** @return HasMany<BoatBookingMove, $this> */
    public function bookingMoves(): HasMany
    {
        return $this->hasMany(BoatBookingMove::class, 'moved_by');
    }

    /** @return HasMany<BoatBookingCheckIn, $this> */
    public function checkInsPerformed(): HasMany
    {
        return $this->hasMany(BoatBookingCheckIn::class, 'checked_in_by_user_id');
    }

    /** @return HasMany<BoatBookingCheckIn, $this> */
    public function checkInsUndone(): HasMany
    {
        return $this->hasMany(BoatBookingCheckIn::class, 'undone_by');
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Get the user's full name.
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(
            fn (): string => trim("{$this->first_name} {$this->last_name}"),
        );
    }

    /**
     * Get the user's creation date formatted for display.
     *
     * @return Attribute<non-falsy-string|null, never>
     */
    protected function createdDate(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->created_at?->format('d M Y'));
    }

    /**
     * Get the user's email.
     *
     * @return Attribute<string, never>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => mb_strtolower($value));
    }

    /**
     * Send the password reset notification only while the account is active.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        if (! $this->is_active) {
            return;
        }

        parent::sendPasswordResetNotification($token);
    }
}
