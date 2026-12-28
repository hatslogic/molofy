<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingTicket;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingTicketService
{
    /**
     * Issue a boarding ticket for a booking, or return the existing ticket.
     */
    public function issue(BoatBooking $booking): BoatBookingTicket
    {
        return DB::transaction(function () use ($booking): BoatBookingTicket {
            $booking = BoatBooking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->ticket !== null) {
                return $booking->ticket;
            }

            $payload = Str::random(40);

            return $booking->ticket()->create([
                'qr_token_hash' => hash('sha256', $payload),
                'qr_token_encrypted' => Crypt::encryptString($payload),
                'issued_at' => now(),
            ]);
        });
    }

    /**
     * Decrypt the boarding QR payload for a ticket that is still valid.
     */
    public function payload(BoatBookingTicket $ticket): string
    {
        if ($ticket->revoked_at !== null) {
            return '';
        }

        return Crypt::decryptString((string) $ticket->qr_token_encrypted);
    }

    /**
     * Load a non-revoked ticket whose QR payload matches exactly.
     */
    public function findValidByPayload(string $payload): ?BoatBookingTicket
    {
        $hash = hash('sha256', $payload);
        $ticket = BoatBookingTicket::query()
            ->where('qr_token_hash', $hash)
            ->whereNull('revoked_at')
            ->first();

        if ($ticket === null || ! hash_equals((string) $ticket->qr_token_hash, $hash)) {
            return null;
        }

        return $ticket;
    }
}
