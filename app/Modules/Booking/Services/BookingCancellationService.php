<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\DTOs\CancellationRequest;
use App\Modules\Booking\Enums\CancellationSource;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lock a booking and cancel it through the shared cancellation engine.
 */
class BookingCancellationService
{
    /**
     * Create a new booking cancellation service instance.
     */
    public function __construct(
        private BookingCanceller $canceller,
    ) {}

    /**
     * Cancel the requested tickets, then notify the guest.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function cancel(BoatBooking $booking, array $data, User $user): BoatBookingCancellation
    {
        $cancellation = DB::transaction(function () use ($booking, $data, $user): BoatBookingCancellation {
            $locked = BoatBooking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            return $this->canceller->cancel($locked, $this->requestFrom($data), $user);
        });

        BookingCancelled::dispatch($booking->refresh());

        return $cancellation;
    }

    /**
     * Build a cancellation request from validated admin input.
     *
     * @param  array<string, mixed>  $data
     */
    private function requestFrom(array $data): CancellationRequest
    {
        $quantities = [];
        $items = $data['items'] ?? [];

        if (is_array($items)) {
            foreach ($items as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $quantities[] = [
                    'id' => (int) ($row['id'] ?? 0),
                    'quantity' => (int) ($row['quantity'] ?? 0),
                ];
            }
        }

        return new CancellationRequest(
            type: ($data['cancellation_type'] ?? 'full') === 'partial' ? 'partial' : 'full',
            source: CancellationSource::from((string) $data['cancellation_source']),
            reason: (string) $data['reason'],
            quantities: $quantities,
        );
    }
}
