<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Http\Resources\BookingDetailResource;
use App\Modules\Booking\Http\Resources\BookingResource;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingNote;
use App\Modules\Booking\Repositories\BookingRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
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
     * Create a new booking service instance.
     */
    public function __construct(
        private readonly BookingRepository $bookingsRepository,
        private readonly BookingHistory $history,
    ) {}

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
     * Build the filtered bookings query used by the CSV export.
     *
     * @param  BookingFilters  $filters
     * @return Builder<BoatBooking>
     */
    public function exportQuery(array $filters): Builder
    {
        return $this->bookingsRepository->exportQuery($filters);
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
        $detail['timeline'] = $this->history->timeline($booking);
        $detail['move_options'] = $withMoveOptions && $detail['abilities']['can_move']
            ? $this->moveOptions($booking)
            : [];

        return $detail;
    }

    /**
     * Update the guest contact details of the booking and return the changed field names.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public function updateContact(BoatBooking $booking, array $data, User $user): array
    {
        $contact = $booking->contactDetail()->updateOrCreate([], [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'mobile_number' => $data['mobile_number'],
        ]);

        $this->history->record($booking, 'contact_updated', $user);

        return array_keys(Arr::except($contact->getChanges(), 'updated_at'));
    }

    /**
     * Add an internal note to the booking.
     */
    public function addNote(BoatBooking $booking, User $user, string $note): BoatBookingNote
    {
        $created = $booking->notes()->create(['user_id' => $user->id, 'note' => $note]);
        $this->history->record($booking, 'note', $user, ['note' => $note]);

        return $created;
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

        $this->history->checkInCancelled($booking, $checkIn->refresh(), $user);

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
