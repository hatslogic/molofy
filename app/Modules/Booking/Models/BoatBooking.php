<?php

namespace App\Modules\Booking\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Database\Factories\BoatBookingFactory;
use App\Modules\Booking\Observers\BookingPaymentStatusObserver;
use App\Modules\Core\Repositories\CommonFilterRepository;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Provider\Models\Provider;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $free_cancel_until
 */
#[ObservedBy(BookingPaymentStatusObserver::class)]
#[UseFactory(BoatBookingFactory::class)]
class BoatBooking extends Model
{
    /** @use HasFactory<BoatBookingFactory> */
    use HasFactory;

    protected $fillable = [
        'booking_reference',
        'departure_id',
        'customer_user_id',
        'referral_source',
        'special_requests',
        'allergies',
        'locale',
        'booking_status',
        'total_amount',
        'deposit_rule_type',
        'deposit_percentage',
        'deposit_fixed_amount',
        'deposit_amount',
        'balance_amount',
        'currency',
        'free_cancel_hours',
        'free_cancel_until',
        'secure_token_hash',
        'secure_token_encrypted',
        'confirmed_at',
        'cancelled_at',
        'payment_status',
        'provider_id',
        'boat_id',
        'experience_id',
        'provider_name',
        'boat_name',
        'experience_name',
    ];

    protected $hidden = [
        'secure_token_hash',
        'secure_token_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'deposit_percentage' => 'decimal:2',
            'deposit_fixed_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
            'free_cancel_until' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Limit bookings to those matching a booking reference, guest name or guest email.
     *
     * @param  Builder<BoatBooking>  $query
     * @param  string  $search  Text to look for; an empty value matches everything.
     * @return Builder<BoatBooking>
     */
    public function scopeMatching(Builder $query, string $search): Builder
    {
        $search = trim($search);

        if ($search === '') {
            return $query;
        }

        $needle = CommonFilterRepository::likeNeedle($search);

        return $query->where(function (Builder $query) use ($needle): void {
            $query->whereRaw('LOWER(booking_reference) LIKE ? ESCAPE ?', [$needle, '\\'])
                ->orWhereHas('contactDetail', function (Builder $contact) use ($needle): void {
                    $contact->where(function (Builder $contact) use ($needle): void {
                        $contact->whereRaw('LOWER(first_name) LIKE ? ESCAPE ?', [$needle, '\\'])
                            ->orWhereRaw('LOWER(last_name) LIKE ? ESCAPE ?', [$needle, '\\'])
                            ->orWhereRaw('LOWER(email) LIKE ? ESCAPE ?', [$needle, '\\']);
                    });
                });
        });
    }

    /** @return BelongsTo<BoatDeparture, $this> */
    public function departure(): BelongsTo
    {
        return $this->belongsTo(BoatDeparture::class, 'departure_id');
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }

    /** @return BelongsTo<Boat, $this> */
    public function boat(): BelongsTo
    {
        return $this->belongsTo(Boat::class, 'boat_id');
    }

    /** @return BelongsTo<BoatExperience, $this> */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(BoatExperience::class, 'experience_id');
    }

    /** @return HasOne<BoatBookingContactDetail, $this> */
    public function contactDetail(): HasOne
    {
        return $this->hasOne(BoatBookingContactDetail::class, 'booking_id');
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    /** @return HasMany<BoatBookingItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BoatBookingItem::class, 'booking_id');
    }

    /** @return HasMany<BoatPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(BoatPayment::class, 'booking_id');
    }

    /** @return HasMany<BoatBookingHold, $this> */
    public function holds(): HasMany
    {
        return $this->hasMany(BoatBookingHold::class, 'booking_id');
    }

    /** @return HasMany<BoatBookingMove, $this> */
    public function moves(): HasMany
    {
        return $this->hasMany(BoatBookingMove::class, 'booking_id');
    }

    /** @return HasMany<BoatBookingCheckIn, $this> */
    public function checkIns(): HasMany
    {
        return $this->hasMany(BoatBookingCheckIn::class, 'booking_id');
    }

    /** @return HasMany<BoatBookingNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(BoatBookingNote::class, 'booking_id');
    }

    /** @return HasMany<BoatBookingConsent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(BoatBookingConsent::class, 'booking_id');
    }

    /** @return HasMany<BoatEmailNotification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(BoatEmailNotification::class, 'booking_id');
    }

    /** @return HasOne<BoatBookingTicket, $this> */
    public function ticket(): HasOne
    {
        return $this->hasOne(BoatBookingTicket::class, 'booking_id');
    }

    /** @return HasMany<BoatBookingCancellation, $this> */
    public function cancellations(): HasMany
    {
        return $this->hasMany(BoatBookingCancellation::class, 'booking_id');
    }
}
