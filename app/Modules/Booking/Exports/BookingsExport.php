<?php

namespace App\Modules\Booking\Exports;

use App\Modules\Booking\Http\Resources\BookingResource;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Core\Exports\QueryCsvExport;

/**
 * CSV export of filtered admin bookings.
 */
class BookingsExport extends QueryCsvExport
{
    /**
     * @return array<string, string>
     */
    protected function columns(): array
    {
        return [
            'booking_reference' => 'Booking Reference',
            'booking_status' => 'Booking Status',
            'payment_status' => 'Payment Status',
            'entry_status' => 'Entry Status',
            'experience_title' => 'Experience',
            'guest_name' => 'Guest Name',
            'guest_email' => 'Guest Email',
            'departure_date' => 'Departure Date',
            'departure_time' => 'Departure Time',
            'provider_name' => 'Operator / Provider',
            'guests' => 'Guests',
            'currency' => 'Currency',
            'total_amount' => 'Total Booking Amount',
            'deposit_paid' => 'Down Payment Paid',
            'balance_due' => 'Remaining Balance Due',
            'needs_attention' => 'Unresolved Payment',
        ];
    }

    /**
     * Map one booking to a CSV row.
     *
     * @param  BoatBooking  $row
     * @return list<string|int|float>
     */
    public function map(mixed $row): array
    {
        /** @var BoatBooking $row */
        $data = BookingResource::make($row)->resolve();

        return $this->cells($data, fn (string $key, mixed $value): mixed => match ($key) {
            'guest_name', 'guest_email', 'balance_due' => $value ?? '',
            'needs_attention' => $this->yesNo($value),
            default => $value,
        });
    }
}
