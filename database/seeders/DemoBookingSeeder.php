<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Services\BookingHistory;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Services\DepartureClosureService;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Seeds demo bookings, payments, holds, check-ins, cancellations and refunds on the demo departures.
 *
 * Departures that already have bookings are skipped, so running it again adds nothing.
 */
class DemoBookingSeeder extends Seeder
{
    /** Deposit share of the booking total, matching the global deposit setting. */
    private const DEPOSIT_PERCENT = 20;

    /** @var list<array{string, string}> First and last names of the demo guests. */
    private const GUESTS = [
        ['Anna', 'Müller'], ['Peter', 'Weber'], ['Laura', 'Bianchi'], ['Thomas', 'Keller'],
        ['Sophie', 'Martin'], ['Marco', 'Rossi'], ['Julia', 'Schmidt'], ['Luca', 'Ferrari'],
    ];

    private int $guestIndex = 0;

    private User $admin;

    /**
     * Seed bookings for every demo experience departure.
     */
    public function run(): void
    {
        $this->admin = User::query()->where('is_platform_admin', true)->firstOrFail();

        BoatExperience::query()
            ->where('internal_code', 'like', 'DEMO-%')
            ->with(['categories', 'boat'])
            ->get()
            ->each(function (BoatExperience $experience): void {
                // Only upcoming departures get demo statuses; past dates cannot be closed.
                $experience->departures()
                    ->orderBy('departure_at')
                    ->get()
                    ->reject(fn (BoatDeparture $departure): bool => $departure->dateReached())
                    ->values()
                    ->each(fn (BoatDeparture $departure, int $position) => $this->seedDeparture($experience, $departure, $position));
            });
    }

    /**
     * Seed one departure by its position: mixed, limited, sold out, closed, then untouched.
     */
    private function seedDeparture(BoatExperience $experience, BoatDeparture $departure, int $position): void
    {
        if ($departure->bookings()->exists()) {
            return;
        }

        match ($position) {
            0 => $this->seedMixedBookings($experience, $departure),
            1 => $this->fillSeats($experience, $departure, $departure->seat_limit - 1),
            2 => $this->fillSeats($experience, $departure, $departure->seat_limit),
            3 => $this->seedClosedDeparture($experience, $departure),
            default => null,
        };
    }

    /**
     * Seed one booking of every kind: confirmed, partly cancelled, refunded, on hold and expired.
     */
    private function seedMixedBookings(BoatExperience $experience, BoatDeparture $departure): void
    {
        $checkedIn = $this->book($experience, $departure, 'confirmed', ['adult' => 1]);
        $this->checkIn($checkedIn, $departure);

        $this->book($experience, $departure, 'confirmed', ['adult' => 1, 'child' => 1]);

        $partial = $this->book($experience, $departure, 'partially_cancelled', ['adult' => 1, 'child' => 1]);
        $this->cancel($partial, $experience->categories->firstWhere('code', 'child')?->id, 'succeeded');

        $refunded = $this->book($experience, $departure, 'confirmed', ['adult' => 2]);
        $this->cancel($refunded, null, 'pending');

        $this->hold($this->book($experience, $departure, 'pending_payment', ['adult' => 1], paid: false), 1, 'active');
        $this->hold($this->book($experience, $departure, 'expired', ['adult' => 1], paid: false), 1, 'expired');
    }

    /**
     * Fill a departure with confirmed bookings of up to four adults until the seats are taken.
     */
    private function fillSeats(BoatExperience $experience, BoatDeparture $departure, int $seats): void
    {
        while ($seats > 0) {
            $guests = min(4, $seats);
            $this->book($experience, $departure, 'confirmed', ['adult' => $guests]);
            $seats -= $guests;
        }
    }

    /**
     * Close a departure through the closure service, cancelling two bookings and settling the first refund.
     */
    private function seedClosedDeparture(BoatExperience $experience, BoatDeparture $departure): void
    {
        $settled = $this->book($experience, $departure, 'confirmed', ['adult' => 2, 'child' => 1]);
        $this->book($experience, $departure, 'confirmed', ['adult' => 2, 'child' => 1]);

        app(DepartureClosureService::class)->close($departure, true, 'Departure closed by the administrator.', $this->admin);

        $settled->payments()->sole()->refunds()->update([
            'status' => 'succeeded',
            'external_refund_id' => "re_demo_{$settled->booking_reference}",
            'refunded_at' => now(),
        ]);
    }

    /**
     * Create a booking with its guest, items and deposit payment.
     *
     * @param  array<string, int>  $quantities  Guests per category code.
     */
    private function book(BoatExperience $experience, BoatDeparture $departure, string $status, array $quantities, bool $paid = true): BoatBooking
    {
        [$firstName, $lastName] = self::GUESTS[$this->guestIndex++ % count(self::GUESTS)];
        $lines = [];

        foreach ($experience->categories as $category) {
            $quantity = $quantities[$category->code] ?? 0;
            $total = round((float) $category->base_price * $quantity, 2);

            if ($quantity > 0) {
                $lines[] = [
                    'category' => $category,
                    'quantity' => $quantity,
                    'total' => $total,
                    'deposit' => round($total * self::DEPOSIT_PERCENT / 100, 2),
                ];
            }
        }

        $total = array_sum(array_column($lines, 'total'));
        $deposit = array_sum(array_column($lines, 'deposit'));
        $secret = Str::random(40);
        $isConfirmed = in_array($status, ['confirmed', 'partially_cancelled'], true);

        $booking = BoatBooking::query()->create([
            'booking_reference' => 'MLF-'.$departure->departure_at->format('Y').'-'.(3760 + BoatBooking::query()->count()),
            'departure_id' => $departure->id,
            'locale' => 'de',
            'booking_status' => $status,
            'total_amount' => $total,
            'deposit_rule_type' => 'percentage',
            'deposit_percentage' => self::DEPOSIT_PERCENT.'.00',
            'deposit_amount' => $deposit,
            'balance_amount' => round($total - $deposit, 2),
            'currency' => 'EUR',
            'free_cancel_hours' => 24,
            'free_cancel_until' => $departure->departure_at->copy()->subDay(),
            'secure_token_hash' => hash('sha256', $secret),
            'secure_token_encrypted' => Crypt::encryptString($secret),
            'confirmed_at' => $isConfirmed ? now() : null,
        ]);

        $booking->contactDetail()->create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => Str::lower("{$firstName}.{$lastName}").'@example.test',
            'mobile_number' => '+3900000'.str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT),
        ]);

        foreach ($lines as $line) {
            $booking->items()->create([
                'experience_category_id' => $line['category']->id,
                'category_name_snapshot' => $line['category']->getTranslations('name'),
                'consumes_seat_snapshot' => $line['category']->consumes_seat,
                'quantity' => $line['quantity'],
                'unit_price' => $line['category']->base_price,
                'line_total' => $line['total'],
                'deposit_allocated' => $line['deposit'],
            ]);
        }

        if ($paid) {
            BoatPayment::query()->create([
                'booking_id' => $booking->id,
                'external_payment_id' => "pi_demo_{$booking->booking_reference}",
                'idempotency_key' => "demo-payment-{$booking->booking_reference}",
                'amount' => $deposit,
                'currency' => 'EUR',
                'status' => 'succeeded',
                'paid_at' => now(),
            ]);
        }

        app(BookingHistory::class)->created($booking);

        return $booking->load('items');
    }

    /**
     * Cancel the unused units of a booking (all items, or one category) on behalf of the guest and record the deposit refund.
     *
     * @param  int|null  $categoryId  Category to cancel, or null to cancel the whole booking.
     * @param  string  $refundStatus  Status of the refund: pending or succeeded.
     */
    private function cancel(BoatBooking $booking, ?int $categoryId, string $refundStatus): void
    {
        $items = $booking->items->filter(fn ($item): bool => $categoryId === null || $item->experience_category_id === $categoryId);
        $amount = round($items->sum('line_total'), 2);
        $deposit = round($items->sum('deposit_allocated'), 2);

        $cancellation = BoatBookingCancellation::query()->create([
            'booking_id' => $booking->id,
            'cancellation_type' => $categoryId === null ? 'full' : 'partial',
            'departure_id' => $booking->departure_id,
            'cancelled_by' => $this->admin->id,
            'cancellation_source' => 'guest',
            'reason' => 'Changed plans.',
            'within_free_period' => true,
            'cancelled_amount' => $amount,
            'cancelled_deposit' => $deposit,
            'cancelled_balance' => round($amount - $deposit, 2),
            'refundable_amount' => $deposit,
            'idempotency_key' => "demo-cancellation-{$booking->booking_reference}",
            'seats_released_at' => now(),
        ]);

        foreach ($items as $item) {
            $cancellation->cancellationItems()->create([
                'booking_item_id' => $item->id,
                'cancelled_quantity' => $item->quantity,
                'released_seats' => $item->consumes_seat_snapshot ? $item->quantity : 0,
                'cancelled_amount' => $item->line_total,
                'cancelled_deposit' => $item->deposit_allocated,
                'cancelled_balance' => round((float) $item->line_total - (float) $item->deposit_allocated, 2),
            ]);

            $item->update(['cancelled_quantity' => $item->quantity]);
        }

        if ($categoryId === null) {
            $booking->update(['booking_status' => 'cancelled', 'cancelled_at' => now()]);
        }

        $refund = BoatRefund::query()->create([
            'payment_id' => $booking->payments()->sole()->id,
            'cancellation_id' => $cancellation->id,
            'external_refund_id' => $refundStatus === 'succeeded' ? "re_demo_{$booking->booking_reference}" : null,
            'idempotency_key' => "demo-refund-{$booking->booking_reference}",
            'amount' => $deposit,
            'reason' => $cancellation->reason,
            'status' => $refundStatus,
            'initiated_by' => $this->admin->id,
            'refunded_at' => $refundStatus === 'succeeded' ? now() : null,
        ]);

        $history = app(BookingHistory::class);
        $history->cancelled($booking, $cancellation, $this->admin);
        $history->refund($booking, $refund, $this->admin);
    }

    /**
     * Record a seat hold for an unpaid booking.
     *
     * @param  string  $status  active or expired.
     */
    private function hold(BoatBooking $booking, int $seats, string $status): void
    {
        $booking->holds()->create([
            'departure_id' => $booking->departure_id,
            'seat_count' => $seats,
            'expires_at' => $status === 'active' ? now()->addMinutes(30) : now()->subHour(),
            'status' => $status,
            'released_at' => $status === 'active' ? null : now()->subMinutes(30),
        ]);
    }

    /**
     * Check in all guests of a booking by QR scan.
     */
    private function checkIn(BoatBooking $booking, BoatDeparture $departure): void
    {
        $guests = (int) $booking->items->sum('quantity');

        $checkIn = BoatBookingCheckIn::query()->create([
            'booking_id' => $booking->id,
            'departure_id' => $departure->id,
            'provider_id' => $departure->boat->provider_id,
            'checked_in_by_user_id' => $this->admin->id,
            'scan_method' => 'qr',
            'guest_count' => $guests,
            'seat_count' => $guests,
            'checked_in_at' => now(),
        ]);

        app(BookingHistory::class)->checkIn($booking, $checkIn, $this->admin);
    }
}
