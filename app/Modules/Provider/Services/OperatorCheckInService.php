<?php

namespace App\Modules\Provider\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\BookingHistory;
use App\Modules\Booking\Services\BookingStateService;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Repositories\OperatorCheckInRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for operator QR lookup and booking-level check-in.
 */
class OperatorCheckInService
{
    /**
     * Create a new operator check-in service instance.
     */
    public function __construct(
        private readonly BookingStateService $state,
        private readonly OperatorCheckInRepository $bookings,
        private readonly BookingHistory $history,
    ) {}

    /**
     * Find a booking by QR / reference and return boarding details.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function find(Provider $provider, string $rawReference): array
    {
        return $this->format(
            $this->getBooking($provider, $rawReference),
        );
    }

    /**
     * Load boarding details for the details page, including already checked-in bookings.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function show(Provider $provider, string $rawReference): array
    {
        return $this->format(
            $this->getBooking($provider, $rawReference, allowCheckedIn: true),
        );
    }

    /**
     * Allow guests in for a valid booking.
     *
     * @param  list<array{id: int|string, quantity: int|string}>|null  $items
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function allowIn(Provider $provider, string $rawReference, ?array $items = null): array
    {
        return DB::transaction(function () use ($provider, $rawReference, $items): array {
            $booking = $this->getBooking($provider, $rawReference, lock: true);
            $quantities = $this->checkedInQuantities($booking, $items);

            $checkIn = $this->bookings->create([
                'booking_id' => $booking->id,
                'departure_id' => $booking->departure_id,
                'provider_id' => $provider->id,
                'checked_in_by_user_id' => Auth::id(),
                'scan_method' => 'qr',
                'guest_count' => array_sum($quantities),
                'seat_count' => $booking->items
                    ->filter(fn (BoatBookingItem $item): bool => (bool) $item->consumes_seat_snapshot)
                    ->sum(fn (BoatBookingItem $item): int => $quantities[$item->id] ?? 0),
                'checked_in_at' => now(),
            ]);

            $this->bookings->createItems($checkIn, array_map(
                fn (int $itemId): array => [
                    'booking_item_id' => $itemId,
                    'quantity' => $quantities[$itemId],
                ],
                array_keys($quantities),
            ));

            $booking->setRelation('checkIns', $booking->checkIns->push($checkIn));
            $user = Auth::user();
            $this->history->checkIn($booking, $checkIn, $user instanceof User ? $user : null);

            return $this->format($booking);
        });
    }

    /**
     * Read the booking reference from raw QR text when needed.
     */
    private function parseReference(string $raw): string
    {
        $trimmed = trim($raw);

        if ($trimmed === '') {
            return '';
        }

        if (! str_contains($trimmed, "\n") && ! str_contains($trimmed, 'Booking reference:')) {
            return $trimmed;
        }

        foreach (preg_split('/\R/', $trimmed) ?: [] as $line) {
            $line = trim((string) $line);

            if (Str::startsWith($line, 'Booking reference:')) {
                return trim(Str::after($line, 'Booking reference:'));
            }
        }

        return $trimmed;
    }

    /**
     * Get a booking the provider may board right now.
     *
     * @throws ValidationException
     */
    private function getBooking(
        Provider $provider,
        string $rawReference,
        bool $lock = false,
        bool $allowCheckedIn = false,
    ): BoatBooking {
        $reference = $this->parseReference($rawReference);

        if ($reference === '') {
            throw ValidationException::withMessages([
                'booking_reference' => __('Enter a booking reference.'),
            ]);
        }

        $booking = $this->bookings->findByReference($reference, $lock);

        if ($booking === null) {
            throw ValidationException::withMessages([
                'booking_reference' => __('No booking was found for this reference.'),
            ]);
        }

        if (! $this->state->hasStatus($booking, 'confirmed')) {
            throw ValidationException::withMessages([
                'booking_reference' => __('This booking is not confirmed.'),
            ]);
        }

        if ((int) $booking->provider_id !== (int) $provider->id) {
            throw ValidationException::withMessages([
                'booking_reference' => __('This booking is not assigned to your operation.'),
            ]);
        }

        $departure = $booking->departure;
        $boat = $departure->boat;
        $timezone = (string) ($boat->timezone ?: config('app.timezone'));
        $today = now($timezone)->toDateString();
        $departureDate = $departure->departure_at->copy()->setTimezone($timezone)->toDateString();

        if ($departureDate !== $today) {
            throw ValidationException::withMessages([
                'booking_reference' => __('This departure is not scheduled for today.'),
            ]);
        }

        if ($departure->departure_at->lt(now())) {
            throw ValidationException::withMessages([
                'booking_reference' => __('This departure is already in the past.'),
            ]);
        }

        if (! $allowCheckedIn && $this->state->activeCheckIn($booking) !== null) {
            throw ValidationException::withMessages([
                'booking_reference' => __('These guests have already been allowed in.'),
            ]);
        }

        return $booking;
    }

    /**
     * Resolve boarded quantities for each remaining booking item.
     *
     * @param  list<array{id: int|string, quantity: int|string}>|null  $items
     * @return array<int, int>
     *
     * @throws ValidationException
     */
    private function checkedInQuantities(BoatBooking $booking, ?array $items): array
    {
        $remaining = [];

        foreach ($booking->items as $item) {
            $quantity = max(0, $item->quantity - $item->cancelled_quantity);

            if ($quantity > 0) {
                $remaining[$item->id] = $quantity;
            }
        }

        if ($items === null) {
            $quantities = $remaining;
        } else {
            $quantities = [];

            foreach ($items as $submitted) {
                $itemId = (int) $submitted['id'];
                $quantity = (int) $submitted['quantity'];

                if (! array_key_exists($itemId, $remaining)) {
                    throw ValidationException::withMessages([
                        'items' => __('One or more check-in items do not belong to this booking.'),
                    ]);
                }

                if ($quantity > $remaining[$itemId]) {
                    throw ValidationException::withMessages([
                        'items' => __('Checked-in quantity cannot exceed the booked quantity.'),
                    ]);
                }

                $quantities[$itemId] = $quantity;
            }

            foreach (array_keys($remaining) as $itemId) {
                $quantities[$itemId] ??= $remaining[$itemId];
            }
        }

        if (array_sum($quantities) < 1) {
            throw ValidationException::withMessages([
                'items' => __('Allow at least one guest in.'),
            ]);
        }

        return $quantities;
    }

    /**
     * Format a booking for the operator portal response.
     *
     * @return array{
     *     booking_reference: string,
     *     guests: int,
     *     guest: array{first_name: string|null, last_name: string|null, email: string|null, mobile_number: string|null},
     *     experience: array{title: string, boat_name: string, departure_date: string, departure_time: string, return_time: string},
     *     items: list<array{id: int, name: string, quantity: int, checked_in_quantity?: int}>,
     *     checked_in_at: string|null
     * }
     */
    private function format(BoatBooking $booking): array
    {
        $departure = $booking->departure;
        $contact = $booking->contactDetail;
        $checkIn = $this->state->activeCheckIn($booking);

        return [
            'booking_reference' => $booking->booking_reference,
            'guests' => $this->state->guestCount($booking),
            'guest' => [
                'first_name' => $contact?->first_name,
                'last_name' => $contact?->last_name,
                'email' => $contact?->email,
                'mobile_number' => $contact?->mobile_number,
            ],
            'experience' => [
                'title' => (string) $departure->experience->title,
                'boat_name' => (string) $departure->boat->name,
                'departure_date' => $departure->departure_at->format('Y-m-d'),
                'departure_time' => $departure->departure_at->format('H:i'),
                'return_time' => $departure->return_at->format('H:i'),
            ],
            'items' => array_values($booking->items
                ->map(function (BoatBookingItem $item) use ($checkIn): array {
                    $remaining = max(0, $item->quantity - $item->cancelled_quantity);
                    $payload = [
                        'id' => $item->id,
                        'name' => (string) $item->category_name_snapshot,
                        'quantity' => $remaining,
                    ];

                    if ($checkIn !== null) {
                        $stored = $checkIn->items->firstWhere('booking_item_id', $item->id);
                        $payload['checked_in_quantity'] = $stored === null
                            ? $remaining
                            : $stored->quantity;
                    }

                    return $payload;
                })
                ->filter(fn (array $item): bool => $item['quantity'] > 0)
                ->all()),
            'checked_in_at' => $checkIn?->checked_in_at->toIso8601String(),
        ];
    }
}
