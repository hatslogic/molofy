<?php

namespace App\Modules\Dashboard\Exports;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Core\Exports\QueryCsvExport;
use App\Modules\Dashboard\Http\Resources\DashboardBookingResource;

/**
 * CSV export of the down payment dashboard bookings.
 */
class DashboardExport extends QueryCsvExport
{
    /**
     * @return array<string, string>
     */
    protected function columns(): array
    {
        return [
            'booking_reference' => 'Booking',
            'departure_date' => 'Departure Date',
            'provider_name' => 'Operator',
            'experience_title' => 'Experience',
            'guests' => 'Guests',
            'currency' => 'Currency',
            'total_amount' => 'Booking Value',
            'deposit_paid' => 'Down Payment',
            'refund_amount' => 'Refund',
            'status' => 'Status',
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
        $data = DashboardBookingResource::make($row)->resolve();

        return $this->cells($data, fn (string $key, mixed $value): mixed => $value);
    }
}
