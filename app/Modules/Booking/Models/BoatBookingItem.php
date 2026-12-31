<?php

namespace App\Modules\Booking\Models;

use App\Modules\Booking\Database\Factories\BoatBookingItemFactory;
use App\Modules\Experience\Models\BoatExperienceCategory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[UseFactory(BoatBookingItemFactory::class)]
class BoatBookingItem extends Model
{
    /** @use HasFactory<BoatBookingItemFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'booking_id',
        'experience_category_id',
        'category_name_snapshot',
        'consumes_seat_snapshot',
        'quantity',
        'cancelled_quantity',
        'unit_price',
        'line_total',
        'deposit_allocated',
    ];

    /** @var list<string> */
    public array $translatable = [
        'category_name_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'consumes_seat_snapshot' => 'boolean',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'deposit_allocated' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<BoatBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BoatBooking::class, 'booking_id');
    }

    /** @return BelongsTo<BoatExperienceCategory, $this> */
    public function experienceCategory(): BelongsTo
    {
        return $this->belongsTo(BoatExperienceCategory::class, 'experience_category_id');
    }

    /** @return HasMany<BoatBookingCancellationItem, $this> */
    public function cancellationItems(): HasMany
    {
        return $this->hasMany(BoatBookingCancellationItem::class, 'booking_item_id');
    }
}
