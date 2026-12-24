<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Services\DepartureAvailabilityService;
use App\Modules\Experience\Services\ExperiencePriceService;
use App\Modules\Setting\Models\BoatDepositSetting;
use App\Modules\Setting\Services\BoatCancellationSettingService;
use App\Modules\Setting\Services\BoatDepositSettingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebsiteBookingService
{
    private const DEFAULT_DEPOSIT_PERCENTAGE = 10.0;

    private const DEFAULT_FREE_CANCEL_HOURS = 24;

    /** Minutes an active website seat hold remains reserved. */
    private const HOLD_MINUTES = 15;

    /** @var list<string> */
    private const BOOKING_RELATIONS = [
        'contactDetail',
        'items.experienceCategory',
        'consents',
        'departure.experience',
        'departure.boat',
    ];

    /** @var array<string, string|null> */
    public const COUNTRY_CODES = [
        'Germany' => 'DE',
        'Austria' => 'AT',
        'Switzerland' => 'CH',
        'Italy' => 'IT',
        'France' => 'FR',
        'Spain' => 'ES',
        'Netherlands' => 'NL',
        'Belgium' => 'BE',
        'Luxembourg' => 'LU',
        'United Kingdom' => 'GB',
        'Ireland' => 'IE',
        'Denmark' => 'DK',
        'Sweden' => 'SE',
        'Norway' => 'NO',
        'Poland' => 'PL',
        'Czech Republic' => 'CZ',
        'Portugal' => 'PT',
        'United States' => 'US',
        'Canada' => 'CA',
        'Australia' => 'AU',
        'Other' => null,
    ];

    /**
     * Create a website booking service backed by seat and deposit settings.
     */
    public function __construct(
        private readonly DepartureAvailabilityService $departureAvailability,
        private readonly BoatDepositSettingService $depositSettings,
        private readonly BoatCancellationSettingService $cancellationSettings,
        private readonly ExperiencePriceService $prices,
    ) {}

    /**
     * Reserve seats for a draft selection (pending booking + active hold).
     *
     * @param  array{boat: string, date: string, adults: int, children: int}  $draft
     */
    public function reserveDraft(array $draft, ?int $existingBookingId = null): BoatBooking
    {
        return $this->persistWizardBooking($draft, $existingBookingId);
    }

    /**
     * Create or refresh a pending website booking from the visitor details step.
     *
     * @param  array{
     *     boat: string,
     *     date: string,
     *     adults: int,
     *     children: int,
     *     firstName: string,
     *     lastName: string,
     *     email: string,
     *     phone: string,
     *     street: string,
     *     postalCity: string,
     *     country: string,
     *     referral: string,
     *     requests?: string|null,
     *     newsletter?: bool
     * }  $input
     */
    public function savePendingBooking(array $input, ?int $existingBookingId = null): BoatBooking
    {
        return $this->persistWizardBooking($input, $existingBookingId);
    }

    /**
     * Persist a pending booking, refresh its seat hold, and optionally store visitor details.
     *
     * @param  array<string, mixed>  $input
     */
    private function persistWizardBooking(array $input, ?int $existingBookingId = null): BoatBooking
    {
        return DB::transaction(function () use ($input, $existingBookingId): BoatBooking {
            $experience = $this->findPublicExperience((string) $input['boat']);
            $departure = $this->lockOpenDepartureForDate($experience, (string) $input['date']);
            $adults = max(1, (int) $input['adults']);
            $children = max(0, (int) $input['children']);
            $existing = $this->findReplaceablePendingBooking($existingBookingId);

            [$adultCategory, $childCategory] = $this->assertSelectionFitsDeparture(
                $experience,
                $departure,
                $adults,
                $children,
                $existing,
            );
            $lines = $this->buildLines(
                $adultCategory,
                $adults,
                $childCategory,
                $children,
                $this->localDepartureDate($experience, $departure),
            );
            $seatCount = $this->seatCountFromLines($lines);

            $total = round(array_sum(array_column($lines, 'line_total')), 2);
            [$depositRuleType, $depositPercentage, $depositFixedAmount, $depositAmount] = $this->resolveDeposit(
                $this->depositSettings->resolveForBooking($experience->boat_id, $experience->id),
                $total,
                $seatCount,
            );
            $lines = $this->allocateDeposit($lines, $depositAmount, $total);

            $cancellationSetting = $this->cancellationSettings->current();
            $freeCancelHours = $cancellationSetting === null
                ? self::DEFAULT_FREE_CANCEL_HOURS
                : (int) $cancellationSetting->free_cancellation_hours;

            $booking = $this->persistPendingBooking(
                $existing,
                $departure,
                $input,
                $lines,
                [
                    'total_amount' => $total,
                    'deposit_rule_type' => $depositRuleType,
                    'deposit_percentage' => $depositPercentage,
                    'deposit_fixed_amount' => $depositFixedAmount,
                    'deposit_amount' => $depositAmount,
                    'balance_amount' => round($total - $depositAmount, 2),
                    'free_cancel_hours' => $freeCancelHours,
                    'free_cancel_until' => $departure->departure_at->copy()->subHours($freeCancelHours),
                ],
            );

            $this->syncActiveHold($booking, $departure, $seatCount);

            return $booking->load(self::BOOKING_RELATIONS);
        });
    }

    /**
     * Confirm a pending website booking (payment step deferred).
     */
    public function confirmPendingBooking(BoatBooking $booking): BoatBooking
    {
        return DB::transaction(function () use ($booking): BoatBooking {
            /** @var BoatBooking $locked */
            $locked = BoatBooking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->booking_status !== 'pending_payment') {
                throw ValidationException::withMessages([
                    'visitor' => __('This booking can no longer be confirmed. Please start again.'),
                ]);
            }

            /** @var BoatDeparture $departure */
            $departure = BoatDeparture::query()->lockForUpdate()->findOrFail($locked->departure_id);

            if ($departure->status !== 'open') {
                throw ValidationException::withMessages([
                    'date' => __('This departure is no longer open for booking. Please choose another date.'),
                ]);
            }

            $seatCount = (int) $locked->items()
                ->where('consumes_seat_snapshot', true)
                ->sum('quantity');

            if ($seatCount < 1) {
                throw ValidationException::withMessages([
                    'adults' => __('At least one seat is required for this booking.'),
                ]);
            }

            $this->assertEnoughSeats(
                $seatCount,
                (int) ($this->departureAvailability->remainingSeats([$departure->id], $locked->id)[$departure->id] ?? 0),
            );

            $locked->update([
                'booking_status' => 'confirmed',
                'confirmed_at' => now(),
            ]);

            $this->convertActiveHold($locked);

            return $locked->refresh()->load(self::BOOKING_RELATIONS);
        });
    }

    /**
     * Load a pending booking for the website wizard session.
     */
    public function findPendingBooking(int $bookingId): ?BoatBooking
    {
        return BoatBooking::query()
            ->whereKey($bookingId)
            ->where('booking_status', 'pending_payment')
            ->with(self::BOOKING_RELATIONS)
            ->first();
    }

    /**
     * Load a confirmed booking by reference for the confirmation page.
     */
    public function findConfirmedByReference(string $reference): ?BoatBooking
    {
        return BoatBooking::query()
            ->where('booking_reference', $reference)
            ->where('booking_status', 'confirmed')
            ->with(self::BOOKING_RELATIONS)
            ->first();
    }

    /**
     * Map a country label to an ISO country code when known.
     */
    public static function countryCode(string $country): ?string
    {
        return self::COUNTRY_CODES[$country] ?? null;
    }

    /**
     * Map an ISO country code back to the website country label when known.
     */
    public static function countryLabel(?string $countryCode): string
    {
        if ($countryCode === null || $countryCode === '') {
            return '';
        }

        $label = array_search($countryCode, self::COUNTRY_CODES, true);

        return is_string($label) ? $label : $countryCode;
    }

    /**
     * Find an active public experience by slug, or fail validation.
     */
    private function findPublicExperience(string $slug): BoatExperience
    {
        $experience = BoatExperience::query()
            ->active()
            ->where('slug', $slug)
            ->whereHas('boat', fn ($query) => $query->active())
            ->with([
                'boat:id,timezone,is_active,max_capacity',
                'categories' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
                'categories.prices.season',
            ])
            ->first();

        if ($experience === null) {
            throw ValidationException::withMessages([
                'boat' => __('The selected boat could not be found.'),
            ]);
        }

        return $experience;
    }

    /**
     * Find the open departure for the experience on the given local calendar day.
     */
    private function findOpenDepartureForDate(BoatExperience $experience, string $date): BoatDeparture
    {
        $timezone = (string) ($experience->boat?->timezone ?: config('app.timezone'));
        $from = Carbon::createFromFormat('!Y-m-d', $date, $timezone)->startOfDay();

        if ($from->lt(now($timezone)->startOfDay())) {
            throw ValidationException::withMessages([
                'date' => __('Please choose a date in the future.'),
            ]);
        }

        $to = $from->copy()->addDay();

        $departure = BoatDeparture::query()
            ->where('experience_id', $experience->id)
            ->where('status', 'open')
            ->where('departure_at', '>=', $from->copy()->utc())
            ->where('departure_at', '<', $to->copy()->utc())
            ->orderBy('departure_at')
            ->first();

        if ($departure === null) {
            throw ValidationException::withMessages([
                'date' => __('No open departure is available on this date. Please choose another date.'),
            ]);
        }

        return $departure;
    }

    /**
     * Lock the open departure for the experience on the given local calendar day.
     */
    private function lockOpenDepartureForDate(BoatExperience $experience, string $date): BoatDeparture
    {
        $candidate = $this->findOpenDepartureForDate($experience, $date);

        /** @var BoatDeparture $departure */
        $departure = BoatDeparture::query()->lockForUpdate()->findOrFail($candidate->id);

        if ($departure->status !== 'open') {
            throw ValidationException::withMessages([
                'date' => __('This departure is no longer open for booking. Please choose another date.'),
            ]);
        }

        return $departure;
    }

    /**
     * Ensure guests, categories and remaining seats allow this selection.
     *
     * @return array{0: BoatExperienceCategory, 1: BoatExperienceCategory|null}
     */
    private function assertSelectionFitsDeparture(
        BoatExperience $experience,
        BoatDeparture $departure,
        int $adults,
        int $children,
        ?BoatBooking $existing = null,
    ): array {
        [$adultCategory, $childCategory] = $this->ticketCategories($experience);

        if ($children > 0 && $childCategory === null) {
            throw ValidationException::withMessages([
                'children' => __('Children cannot be booked for this experience.'),
            ]);
        }

        $guestCount = $adults + $children;
        $boat = $experience->boat;
        $capacity = $boat === null
            ? (int) ($experience->max_tickets ?? 0)
            : (int) ($boat->max_capacity ?? $experience->max_tickets ?? 0);

        if ($capacity > 0 && $guestCount > $capacity) {
            throw ValidationException::withMessages([
                'adults' => __('This boat can take at most :count guests.', ['count' => $capacity]),
            ]);
        }

        $lines = $this->buildLines(
            $adultCategory,
            $adults,
            $childCategory,
            $children,
            $this->localDepartureDate($experience, $departure),
        );
        $seatCount = $this->seatCountFromLines($lines);

        if ($seatCount < 1) {
            throw ValidationException::withMessages([
                'adults' => __('At least one seat is required for this booking.'),
            ]);
        }

        $this->assertEnoughSeats(
            $seatCount,
            (int) ($this->departureAvailability->remainingSeats([$departure->id], $existing?->id)[$departure->id] ?? 0),
        );

        return [$adultCategory, $childCategory];
    }

    /**
     * Create or refresh the active seat hold for a pending booking.
     */
    private function syncActiveHold(BoatBooking $booking, BoatDeparture $departure, int $seatCount): void
    {
        $attributes = [
            'departure_id' => $departure->id,
            'seat_count' => $seatCount,
            'expires_at' => now()->addMinutes(self::HOLD_MINUTES),
            'status' => 'active',
            'released_at' => null,
        ];

        /** @var BoatBookingHold|null $hold */
        $hold = $booking->holds()->where('status', 'active')->first();

        if ($hold === null) {
            $booking->holds()->create($attributes);

            return;
        }

        $hold->update($attributes);
    }

    /**
     * Mark the booking's active hold as converted after confirmation.
     */
    private function convertActiveHold(BoatBooking $booking): void
    {
        $booking->holds()
            ->where('status', 'active')
            ->update([
                'status' => 'converted',
                'released_at' => now(),
            ]);
    }

    /**
     * Fail validation when the requested seats exceed what remains.
     */
    private function assertEnoughSeats(int $seatCount, int $remaining): void
    {
        if ($seatCount <= $remaining) {
            return;
        }

        if ($remaining < 1) {
            throw ValidationException::withMessages([
                'date' => __('This departure is fully booked. Please choose another date.'),
            ]);
        }

        throw ValidationException::withMessages([
            'adults' => __('Only :count seats remain for this departure. Please reduce the number of guests.', [
                'count' => $remaining,
            ]),
        ]);
    }

    /**
     * Resolve adult and optional child ticket categories for pricing.
     *
     * @return array{0: BoatExperienceCategory, 1: BoatExperienceCategory|null}
     */
    private function ticketCategories(BoatExperience $experience): array
    {
        $categories = $experience->categories->where('is_active', true)->keyBy('code');
        /** @var BoatExperienceCategory|null $adult */
        $adult = $categories->get('adult') ?? $experience->categories->first();

        if ($adult === null) {
            throw ValidationException::withMessages([
                'boat' => __('This experience cannot be booked online yet.'),
            ]);
        }

        /** @var BoatExperienceCategory|null $child */
        $child = $categories->get('child');

        return [$adult, $child];
    }

    /**
     * Price a public experience for the given guest counts without creating a hold.
     *
     * @return array{
     *     adult: array{cents: int, formatted: string},
     *     child: array{cents: int, formatted: string},
     *     guests: int,
     *     lines: list<array{label: string, detail: string, quantity: int, unit: array{cents: int, formatted: string}, lineTotal: array{cents: int, formatted: string}}>,
     *     total: array{cents: int, formatted: string},
     *     deposit: array{cents: int, formatted: string},
     *     balance: array{cents: int, formatted: string},
     *     depositLabel: string
     * }
     */
    public function quote(string $slug, int $adults, int $children, ?string $date = null): array
    {
        $experience = $this->findPublicExperience($slug);
        [$adultCategory, $childCategory] = $this->ticketCategories($experience);
        $adults = max(1, $adults);
        $children = max(0, $children);
        $localDate = $this->quoteDate($experience, $date);
        $lines = $this->buildLines($adultCategory, $adults, $childCategory, $children, $localDate);
        $seatCount = $this->seatCountFromLines($lines);
        $total = round(array_sum(array_column($lines, 'line_total')), 2);
        [$depositRuleType, $depositPercentage, $depositFixedAmount, $depositAmount] = $this->resolveDeposit(
            $this->depositSettings->resolveForBooking($experience->boat_id, $experience->id),
            $total,
            $seatCount,
        );

        return $this->quotePayload(
            array_map(fn (array $line): array => [
                'label' => sprintf('%d %s', $line['quantity'], $this->categoryDisplayName($line['category'])),
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
            ], $lines),
            $total,
            $depositAmount,
            round($total - $depositAmount, 2),
            $depositRuleType,
            $depositPercentage,
            $depositFixedAmount,
            $this->quotedUnit($adultCategory, $localDate),
            $childCategory === null ? 0.0 : $this->quotedUnit($childCategory, $localDate),
            $adults + $children,
        );
    }

    /**
     * Build a quote payload from a stored booking's items and totals.
     *
     * @return array{
     *     adult: array{cents: int, formatted: string},
     *     child: array{cents: int, formatted: string},
     *     guests: int,
     *     lines: list<array{label: string, detail: string, quantity: int, unit: array{cents: int, formatted: string}, lineTotal: array{cents: int, formatted: string}}>,
     *     total: array{cents: int, formatted: string},
     *     deposit: array{cents: int, formatted: string},
     *     balance: array{cents: int, formatted: string},
     *     depositLabel: string
     * }
     */
    public function quoteFromBooking(BoatBooking $booking): array
    {
        $booking->loadMissing(['items.experienceCategory']);

        $adults = 0;
        $children = 0;
        $adultUnit = 0.0;
        $childUnit = 0.0;
        $lines = [];

        foreach ($booking->items as $item) {
            /** @var BoatBookingItem $item */
            $category = $item->experienceCategory;
            $code = $category === null ? '' : (string) $category->code;
            $quantity = (int) $item->quantity;
            $unit = round((float) $item->unit_price, 2);
            $name = trim((string) $item->category_name_snapshot);
            $name = $name !== '' ? $name : ($code === 'child' ? 'Children' : 'Adults');

            if ($code === 'child') {
                $children += $quantity;
                $childUnit = $unit;
            } else {
                $adults += $quantity;
                $adultUnit = $unit;
            }

            $lines[] = [
                'label' => sprintf('%d %s', $quantity, $name),
                'quantity' => $quantity,
                'unit_price' => $unit,
                'line_total' => round((float) $item->line_total, 2),
            ];
        }

        return $this->quotePayload(
            $lines,
            round((float) $booking->total_amount, 2),
            round((float) $booking->deposit_amount, 2),
            round((float) $booking->balance_amount, 2),
            (string) $booking->deposit_rule_type,
            $booking->deposit_percentage !== null ? number_format((float) $booking->deposit_percentage, 2, '.', '') : null,
            $booking->deposit_fixed_amount !== null ? number_format((float) $booking->deposit_fixed_amount, 2, '.', '') : null,
            $adultUnit,
            $childUnit,
            $adults + $children,
        );
    }

    /**
     * Local calendar date of a departure in the boat timezone.
     */
    private function localDepartureDate(BoatExperience $experience, BoatDeparture $departure): Carbon
    {
        $timezone = (string) ($experience->boat?->timezone ?: config('app.timezone'));

        return $departure->departure_at->copy()->setTimezone($timezone)->startOfDay();
    }

    /**
     * Local quote date when a calendar day was chosen.
     */
    private function quoteDate(BoatExperience $experience, ?string $date): ?Carbon
    {
        if ($date === null || $date === '') {
            return null;
        }

        $timezone = (string) ($experience->boat?->timezone ?: config('app.timezone'));

        return Carbon::parse($date, $timezone)->startOfDay();
    }

    /**
     * Unit price for a quote, using the month rate when a date is known.
     */
    private function quotedUnit(BoatExperienceCategory $category, ?Carbon $localDate): float
    {
        if ($localDate === null) {
            return round((float) $category->base_price, 2);
        }

        return $this->prices->unitPrice($category, $localDate);
    }

    /**
     * Load a pending booking that can be reused for the current wizard session.
     */
    private function findReplaceablePendingBooking(?int $existingBookingId): ?BoatBooking
    {
        if ($existingBookingId === null) {
            return null;
        }

        return BoatBooking::query()
            ->whereKey($existingBookingId)
            ->where('booking_status', 'pending_payment')
            ->with(['contactDetail', 'items', 'consents'])
            ->lockForUpdate()
            ->first();
    }

    /**
     * Create or update the pending booking, then attach items (and contact when provided).
     *
     * @param  list<array{category: BoatExperienceCategory, quantity: int, unit_price: float, line_total: float, deposit_allocated: float, consumes_seat: bool}>  $lines
     * @param  array<string, mixed>  $input
     * @param  array{
     *     total_amount: float,
     *     deposit_rule_type: string,
     *     deposit_percentage: string|null,
     *     deposit_fixed_amount: string|null,
     *     deposit_amount: float,
     *     balance_amount: float,
     *     free_cancel_hours: int,
     *     free_cancel_until: Carbon
     * }  $amounts
     */
    private function persistPendingBooking(
        ?BoatBooking $existing,
        BoatDeparture $departure,
        array $input,
        array $lines,
        array $amounts,
    ): BoatBooking {
        $departure->loadMissing(['boat.provider', 'experience']);
        $boat = $departure->boat;
        $provider = $boat === null ? null : $boat->provider;
        $experience = $departure->experience;
        $hasVisitor = isset($input['firstName']);

        $attributes = [
            'departure_id' => $departure->id,
            'provider_id' => $provider === null
                ? ($boat === null ? null : $boat->provider_id)
                : $provider->id,
            'boat_id' => $boat === null ? $departure->boat_id : $boat->id,
            'experience_id' => $experience === null ? $departure->experience_id : $experience->id,
            'provider_name' => $provider === null ? '' : (string) $provider->company_name,
            'boat_name' => $boat === null ? '' : (string) $boat->name,
            'experience_name' => $experience === null ? '' : (string) $experience->title,
            'referral_source' => $hasVisitor ? ($input['referral'] ?? null) : ($existing?->referral_source),
            'special_requests' => $hasVisitor
                ? (filled($input['requests'] ?? null) ? (string) $input['requests'] : null)
                : $existing?->special_requests,
            'locale' => app()->getLocale(),
            'booking_status' => 'pending_payment',
            'currency' => 'EUR',
            'confirmed_at' => null,
            ...$amounts,
        ];

        if ($existing === null) {
            $secret = Str::random(40);
            $booking = BoatBooking::query()->create([
                ...$attributes,
                'booking_reference' => $this->nextBookingReference($departure),
                'secure_token_hash' => hash('sha256', $secret),
                'secure_token_encrypted' => Crypt::encryptString($secret),
            ]);
        } else {
            $existing->update($attributes);
            $existing->items()->delete();
            $booking = $existing;
        }

        foreach ($lines as $line) {
            $booking->items()->create([
                'experience_category_id' => $line['category']->id,
                'category_name_snapshot' => $line['category']->getTranslations('name'),
                'consumes_seat_snapshot' => $line['consumes_seat'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
                'deposit_allocated' => $line['deposit_allocated'],
            ]);
        }

        if (! $hasVisitor) {
            return $booking;
        }

        [$postalCode, $city] = $this->splitPostalCity((string) $input['postalCity']);

        $booking->contactDetail()->updateOrCreate([], [
            'first_name' => (string) $input['firstName'],
            'last_name' => (string) $input['lastName'],
            'email' => (string) $input['email'],
            'mobile_number' => (string) $input['phone'],
            'address_line_1' => (string) $input['street'],
            'city' => $city,
            'postal_code' => $postalCode,
            'country_code' => self::countryCode((string) $input['country']),
        ]);

        $this->syncNewsletterConsent($booking, ($input['newsletter'] ?? false) === true);

        return $booking;
    }

    /**
     * Keep newsletter consent in sync with the visitor choice.
     */
    private function syncNewsletterConsent(BoatBooking $booking, bool $accepted): void
    {
        $query = $booking->consents()
            ->where('consent_type', 'newsletter')
            ->where('document_version', 'website-v1');

        if (! $accepted) {
            $query->delete();

            return;
        }

        $booking->consents()->updateOrCreate(
            [
                'consent_type' => 'newsletter',
                'document_version' => 'website-v1',
            ],
            [
                'accepted' => true,
                'accepted_at' => now(),
            ],
        );
    }

    /**
     * Build priced booking lines for adult and child quantities on an optional local date.
     *
     * @return list<array{category: BoatExperienceCategory, quantity: int, unit_price: float, line_total: float, deposit_allocated: float, consumes_seat: bool}>
     */
    private function buildLines(
        BoatExperienceCategory $adultCategory,
        int $adults,
        ?BoatExperienceCategory $childCategory,
        int $children,
        ?Carbon $localDate,
    ): array {
        $lines = [];

        if ($adults > 0) {
            $unit = $this->quotedUnit($adultCategory, $localDate);
            $lines[] = [
                'category' => $adultCategory,
                'quantity' => $adults,
                'unit_price' => $unit,
                'line_total' => round($unit * $adults, 2),
                'deposit_allocated' => 0.0,
                'consumes_seat' => (bool) $adultCategory->consumes_seat,
            ];
        }

        if ($childCategory !== null && $children > 0) {
            $unit = $this->quotedUnit($childCategory, $localDate);
            $lines[] = [
                'category' => $childCategory,
                'quantity' => $children,
                'unit_price' => $unit,
                'line_total' => round($unit * $children, 2),
                'deposit_allocated' => 0.0,
                'consumes_seat' => (bool) $childCategory->consumes_seat,
            ];
        }

        return $lines;
    }

    /**
     * Sum seat-consuming quantities from priced lines.
     *
     * @param  list<array{consumes_seat: bool, quantity: int}>  $lines
     */
    private function seatCountFromLines(array $lines): int
    {
        $seats = 0;

        foreach ($lines as $line) {
            if ($line['consumes_seat']) {
                $seats += $line['quantity'];
            }
        }

        return $seats;
    }

    /**
     * Resolve deposit rule fields and amount for the booking totals.
     *
     * @return array{0: string, 1: string|null, 2: string|null, 3: float}
     */
    private function resolveDeposit(?BoatDepositSetting $setting, float $total, int $seats): array
    {
        if ($setting !== null && $setting->rule_type === 'fixed_per_seat') {
            $fixed = round((float) $setting->fixed_amount, 2);
            $amount = min(round(max(0, $seats) * $fixed, 2), $total);

            return ['fixed_per_seat', null, number_format($fixed, 2, '.', ''), $amount];
        }

        $percentage = $setting?->percentage !== null
            ? (float) $setting->percentage
            : self::DEFAULT_DEPOSIT_PERCENTAGE;
        $amount = min(max(0, round($total * ($percentage / 100), 2)), $total);

        return ['percentage', number_format($percentage, 2, '.', ''), null, $amount];
    }

    /**
     * Spread the booking deposit across line items so allocated amounts sum exactly.
     *
     * @param  list<array{category: BoatExperienceCategory, quantity: int, unit_price: float, line_total: float, deposit_allocated: float, consumes_seat: bool}>  $lines
     * @return list<array{category: BoatExperienceCategory, quantity: int, unit_price: float, line_total: float, deposit_allocated: float, consumes_seat: bool}>
     */
    private function allocateDeposit(array $lines, float $depositAmount, float $total): array
    {
        if ($lines === [] || $total <= 0) {
            return $lines;
        }

        $allocated = 0.0;
        $lastIndex = count($lines) - 1;

        foreach ($lines as $index => $line) {
            if ($index === $lastIndex) {
                $lines[$index]['deposit_allocated'] = round($depositAmount - $allocated, 2);

                continue;
            }

            $share = round($depositAmount * ($line['line_total'] / $total), 2);
            $lines[$index]['deposit_allocated'] = $share;
            $allocated += $share;
        }

        return $lines;
    }

    /**
     * Assemble a website quote payload with integer cents and formatted euros.
     *
     * @param  list<array{label: string, quantity: int, unit_price: float, line_total: float}>  $lines
     * @return array{
     *     adult: array{cents: int, formatted: string},
     *     child: array{cents: int, formatted: string},
     *     guests: int,
     *     lines: list<array{label: string, detail: string, quantity: int, unit: array{cents: int, formatted: string}, lineTotal: array{cents: int, formatted: string}}>,
     *     total: array{cents: int, formatted: string},
     *     deposit: array{cents: int, formatted: string},
     *     balance: array{cents: int, formatted: string},
     *     depositLabel: string
     * }
     */
    private function quotePayload(
        array $lines,
        float $total,
        float $deposit,
        float $balance,
        string $depositRuleType,
        ?string $depositPercentage,
        ?string $depositFixedAmount,
        float $adultUnit,
        float $childUnit,
        int $guests,
    ): array {
        $payloadLines = [];

        foreach ($lines as $line) {
            $unit = $this->money((float) $line['unit_price']);
            $payloadLines[] = [
                'label' => $line['label'],
                'detail' => sprintf('%d × %s', $line['quantity'], $unit['formatted']),
                'quantity' => $line['quantity'],
                'unit' => $unit,
                'lineTotal' => $this->money((float) $line['line_total']),
            ];
        }

        return [
            'adult' => $this->money($adultUnit),
            'child' => $this->money($childUnit),
            'guests' => $guests,
            'lines' => $payloadLines,
            'total' => $this->money($total),
            'deposit' => $this->money($deposit),
            'balance' => $this->money($balance),
            'depositLabel' => $this->depositLabel($depositRuleType, $depositPercentage, $depositFixedAmount),
        ];
    }

    /**
     * Convert a euro amount into integer cents and a display string that keeps cents.
     *
     * @return array{cents: int, formatted: string}
     */
    private function money(float $amount): array
    {
        $rounded = round($amount, 2);

        return [
            'cents' => (int) round($rounded * 100),
            'formatted' => '€'.number_format($rounded, 2, '.', ''),
        ];
    }

    /**
     * Human-readable deposit rule label for booking quotes.
     */
    private function depositLabel(string $ruleType, ?string $percentage, ?string $fixedAmount): string
    {
        if ($ruleType === 'fixed_per_seat' && $fixedAmount !== null) {
            return $this->money((float) $fixedAmount)['formatted'].' per guest';
        }

        $value = $percentage !== null ? (float) $percentage : self::DEFAULT_DEPOSIT_PERCENTAGE;
        $trimmed = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $trimmed.'%';
    }

    /**
     * Display name for a ticket category in the current locale.
     */
    private function categoryDisplayName(BoatExperienceCategory $category): string
    {
        $name = trim((string) $category->name);

        return $name !== '' ? $name : 'Adults';
    }

    /**
     * Split a combined postcode/city value into postal code and city parts.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function splitPostalCity(string $postalCity): array
    {
        $value = trim($postalCity);

        if ($value === '') {
            return [null, null];
        }

        if (preg_match('/^(\S+)\s+(.+)$/u', $value, $matches) === 1) {
            return [$matches[1], $matches[2]];
        }

        return [null, $value];
    }

    /**
     * Generate a unique MLF booking reference for the departure year.
     */
    private function nextBookingReference(BoatDeparture $departure): string
    {
        $year = $departure->departure_at->format('Y');

        do {
            $reference = 'MLF-'.$year.'-'.Str::upper(Str::random(6));
        } while (BoatBooking::query()->where('booking_reference', $reference)->exists());

        return $reference;
    }
}
