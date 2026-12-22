<?php

namespace App\Modules\Provider\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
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
     * Allow guests in for a valid booking.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function allowIn(Provider $provider, string $rawReference): array
    {
        return DB::transaction(function () use ($provider, $rawReference): array {
            $booking = $this->getBooking($provider, $rawReference, lock: true);

            $checkIn = $this->bookings->create([
                'booking_id' => $booking->id,
                'departure_id' => $booking->departure_id,
                'provider_id' => $provider->id,
                'checked_in_by_user_id' => Auth::id(),
                'scan_method' => 'qr',
                'guest_count' => $this->state->guestCount($booking),
                'seat_count' => $this->state->seatCount($booking),
                'checked_in_at' => now(),
            ]);

            $booking->setRelation('checkIns', $booking->checkIns->push($checkIn));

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
    private function getBooking(Provider $provider, string $rawReference, bool $lock = false): BoatBooking
    {
        $reference = $this->parseReference($rawReference);

        if ($reference === '') {
            throw ValidationException::withMessages([
                'booking_reference' => __('Enter a booking reference.'),
            ]);
        }

        $booking = $this->bookings->findByReference($reference, $lock);

        if ($booking === null || (int) $booking->provider_id !== (int) $provider->id) {
            throw ValidationException::withMessages([
                'booking_reference' => __('No booking was found for this reference.'),
            ]);
        }

        if (! $this->state->hasStatus($booking, 'confirmed')) {
            throw ValidationException::withMessages([
                'booking_reference' => __('This booking is not confirmed.'),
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

        if ($this->state->activeCheckIn($booking) !== null) {
            throw ValidationException::withMessages([
                'booking_reference' => __('These guests have already been allowed in.'),
            ]);
        }

        return $booking;
    }

    /**
     * Format a booking for the operator portal response.
     *
     * @return array{
     *     booking_reference: string,
     *     guests: int,
     *     guest: array{first_name: string|null, last_name: string|null, email: string|null, mobile_number: string|null},
     *     experience: array{title: string, boat_name: string, departure_date: string, departure_time: string, return_time: string},
     *     items: list<array{name: string, quantity: int}>,
     *     checked_in_at: string|null
     * }
     */
    private function format(BoatBooking $booking): array
    {
        $departure = $booking->departure;
        $contact = $booking->contactDetail;
        $checkIn = $this->state->activeCheckIn($booking);
        $timezone = (string) ($departure->boat->timezone ?: config('app.timezone'));
        $localStart = $departure->departure_at->copy()->setTimezone($timezone);
        $localReturn = $departure->return_at->copy()->setTimezone($timezone);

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
                'departure_date' => $localStart->format('Y-m-d'),
                'departure_time' => $localStart->format('H:i'),
                'return_time' => $localReturn->format('H:i'),
            ],
            'items' => array_values($booking->items
                ->map(fn (BoatBookingItem $item): array => [
                    'name' => (string) $item->category_name_snapshot,
                    'quantity' => max(0, $item->quantity - $item->cancelled_quantity),
                ])
                ->filter(fn (array $item): bool => $item['quantity'] > 0)
                ->all()),
            'checked_in_at' => $checkIn?->checked_in_at->toIso8601String(),
        ];
    }
}
