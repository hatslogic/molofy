<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Http\Resources\BookingDetailResource;
use App\Modules\Booking\Http\Resources\BookingResource;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingNote;
use App\Modules\Booking\Repositories\BookingRepository;
use Generator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for presenting and maintaining bookings in the admin area.
 *
 * @phpstan-import-type BookingFilters from BookingRepository
 */
class BookingService
{
    /**
     * CSV columns: BookingResource key => English header label.
     *
     * @var array<string, string>
     */
    private const EXPORT_COLUMNS = [
        'booking_reference' => 'Booking reference',
        'booking_status' => 'Booking status',
        'payment_status' => 'Payment status',
        'entry_status' => 'Entry status',
        'experience_title' => 'Experience',
        'guest_name' => 'Guest name',
        'guest_email' => 'Guest email',
        'departure_date' => 'Departure date',
        'departure_time' => 'Departure time',
        'provider_name' => 'Operator / Provider',
        'guests' => 'Guests',
        'currency' => 'Currency',
        'total_amount' => 'Total booking amount',
        'deposit_paid' => 'Down payment paid',
        'balance_due' => 'Remaining balance due',
        'needs_attention' => 'Unresolved payment',
    ];

    /**
     * Create a new booking service instance.
     */
    public function __construct(private readonly BookingRepository $bookingsRepository) {}

    /**
     * Get the filtered bookings as frontend-ready arrays.
     *
     * @param  BookingFilters  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->bookingsRepository
            ->paginate($filters)
            ->through(fn (BoatBooking $booking): array => BookingResource::make($booking)->toArray(request()));
    }

    /**
     * Get the global stat card counts; list filters do not affect these totals.
     *
     * @param  BookingFilters  $filters
     * @return array{total: int, confirmed: int, cancelled: int, checked_in: int, unresolved: int}
     */
    public function stats(array $filters): array
    {
        return $this->bookingsRepository->stats($filters);
    }

    /**
     * Yield the CSV header followed by one row per filtered booking.
     *
     * @param  BookingFilters  $filters
     * @return Generator<int, list<string|int|float>>
     */
    public function exportCsvRows(array $filters): Generator
    {
        yield array_map(__(...), array_values(self::EXPORT_COLUMNS));

        foreach ($this->bookingsRepository->lazyForExport($filters) as $booking) {
            $row = BookingResource::make($booking)->resolve();

            yield array_map(
                fn (string $key): string|int|float => $this->csvCell($key, $row),
                array_keys(self::EXPORT_COLUMNS),
            );
        }
    }

    /**
     * Get the experience and provider options for the list filters.
     *
     * @return array{experiences: array<int, array{value: string, label: string}>, providers: array<int, array{value: string, label: string}>}
     */
    public function filterOptions(): array
    {
        return [
            'experiences' => $this->toOptions($this->bookingsRepository->experienceOptions(), 'title'),
            'providers' => $this->toOptions($this->bookingsRepository->providerOptions(), 'company_name'),
        ];
    }

    /**
     * Get the booking details as a frontend-ready array, with move targets when requested.
     *
     * @return array<string, mixed>
     */
    public function detail(BoatBooking $booking, bool $withMoveOptions): array
    {
        $booking = $this->bookingsRepository->loadDetail($booking);
        $detail = BookingDetailResource::make($booking)->resolve();
        $detail['move_options'] = $withMoveOptions && $detail['abilities']['can_move']
            ? $this->moveOptions($booking)
            : [];

        return $detail;
    }

    /**
     * Update the guest contact details of the booking.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateContact(BoatBooking $booking, array $data): void
    {
        $booking->contactDetail()->updateOrCreate([], [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'mobile_number' => $data['mobile_number'],
        ]);
    }

    /**
     * Add an internal note to the booking.
     */
    public function addNote(BoatBooking $booking, User $user, string $note): BoatBookingNote
    {
        return $booking->notes()->create(['user_id' => $user->id, 'note' => $note]);
    }

    /**
     * Undo the booking's active check-in with a reason and an optional internal note.
     *
     * @throws ValidationException
     */
    public function cancelCheckIn(BoatBooking $booking, User $user, string $reason, ?string $note = null): void
    {
        $checkIn = $booking->checkIns()->whereNull('undone_at')->first()
            ?? throw ValidationException::withMessages(['reason' => __('This booking is not checked in.')]);

        $checkIn->update([
            'undone_at' => now(),
            'undone_by' => $user->id,
            'undo_reason' => $reason,
        ]);

        if (filled($note)) {
            $this->addNote($booking, $user, $note);
        }
    }

    /**
     * Map records to { value, label } options for a select input.
     *
     * @param  Collection<int, mixed>  $records
     * @return array<int, array{value: string, label: string}>
     */
    private function toOptions(Collection $records, string $labelColumn): array
    {
        return $records
            ->map(fn ($record): array => ['value' => (string) $record->id, 'label' => $record->{$labelColumn}])
            ->values()
            ->all();
    }

    /**
     * Format one BookingResource field as a safe CSV cell.
     *
     * @param  array<string, mixed>  $row
     */
    private function csvCell(string $key, array $row): string|int|float
    {
        $value = match ($key) {
            'guest_name', 'guest_email', 'balance_due' => $row[$key] ?? '',
            'needs_attention' => $row['needs_attention'] ? __('Yes') : __('No'),
            default => $row[$key],
        };

        return match (true) {
            is_int($value), is_float($value) => $value,
            ! is_string($value) => '',
            $value !== '' && str_contains("=+-@\t\r", $value[0]) => "'".$value,
            default => $value,
        };
    }

    /**
     * Get the departures the booking can be moved to.
     *
     * @return array<int, array{id: int, departure_date: string, departure_time: string, return_time: string, free_seats: int}>
     */
    private function moveOptions(BoatBooking $booking): array
    {
        return array_map(function (array $candidate): array {
            $departure = $candidate['departure'];

            return [
                'id' => $departure->id,
                'departure_date' => $departure->departure_at->format('Y-m-d'),
                'departure_time' => $departure->departure_at->format('H:i'),
                'return_time' => $departure->return_at->format('H:i'),
                'free_seats' => $candidate['free_seats'],
            ];
        }, $this->bookingsRepository->moveCandidates($booking));
    }
}
