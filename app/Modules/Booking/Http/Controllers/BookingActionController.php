<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Modules\Booking\Http\Requests\CancelBookingCheckInRequest;
use App\Modules\Booking\Http\Requests\CancelBookingRequest;
use App\Modules\Booking\Http\Requests\MoveBookingRequest;
use App\Modules\Booking\Http\Requests\StoreBookingNoteRequest;
use App\Modules\Booking\Http\Requests\UpdateBookingContactRequest;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingCancellationService;
use App\Modules\Booking\Services\BookingMoveService;
use App\Modules\Booking\Services\BookingNotificationService;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Booking\Services\BookingStateService;
use App\Modules\Core\Concerns\LogsAudit;
use App\Modules\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BookingActionController extends Controller
{
    use LogsAudit;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly BookingMoveService $moveService,
        private readonly BookingNotificationService $notificationService,
        private readonly BookingCancellationService $cancellationService,
        private readonly BookingStateService $stateService,
    ) {}

    /**
     * Update the guest contact details.
     */
    public function updateContact(UpdateBookingContactRequest $request, BoatBooking $booking): RedirectResponse
    {
        $changed = $this->bookingService->updateContact($booking, $request->validated(), $request->user());

        if ($changed !== []) {
            $this->logAction('booking.contact_updated', $booking, $changed);
        }

        return $this->redirectWithToast(
            'bookings.show',
            __('Guest contact details updated successfully.'),
            parameters: ['booking' => $booking->id],
        );
    }

    /**
     * Move the booking to another departure of the same experience.
     */
    public function move(MoveBookingRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->moveService->move(
            $booking,
            $request->integer('departure_id'),
            $request->string('reason')->toString(),
            $request->user(),
            $request->string('note')->toString() ?: null,
        );
        $this->logAction('booking.moved', $booking, ['departure_id']);

        $notifyGuest = $request->boolean('notify_guest');
        $sent = $notifyGuest && $this->notificationService->sendConfirmation($booking->refresh());

        if ($notifyGuest && ! $sent) {
            return $this->redirectToShow(
                $booking,
                __('Booking moved successfully, but the email could not be sent.'),
                'error',
            );
        }

        return $this->redirectToShow(
            $booking,
            __('Booking moved successfully.'),
            refreshHistory: $sent,
        );
    }

    /**
     * Send the guest the first or second confirmation again.
     */
    public function resendConfirmation(Request $request, BoatBooking $booking): RedirectResponse
    {
        $this->assertConfirmed($booking);
        $type = $request->validate(['type' => ['required', 'in:first,second']])['type'];
        $sent = $this->notificationService->sendConfirmation($booking, $type);

        return $this->redirectToShow(
            $booking,
            $sent ? __('Confirmation email sent.') : __('The email could not be sent.'),
            $sent ? 'success' : 'error',
            refreshHistory: $sent,
        );
    }

    /**
     * Send the operator the booking email again.
     */
    public function resendOperatorEmail(BoatBooking $booking): RedirectResponse
    {
        $this->assertConfirmed($booking);
        $sent = $this->notificationService->resendOperatorEmail($booking);

        return $this->redirectToShow(
            $booking,
            $sent ? __('Booking email sent to the operator.') : __('The email could not be sent.'),
            $sent ? 'success' : 'error',
            refreshHistory: $sent,
        );
    }

    /**
     * Add an internal note to the booking.
     */
    public function storeNote(StoreBookingNoteRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->bookingService->addNote($booking, $request->user(), $request->string('note')->toString());

        return $this->redirectWithToast(
            'bookings.show',
            __('Internal note added successfully.'),
            parameters: ['booking' => $booking->id],
        );
    }

    /**
     * Undo the booking's check-in.
     */
    public function cancelCheckIn(CancelBookingCheckInRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->bookingService->cancelCheckIn(
            $booking,
            $request->user(),
            $request->string('reason')->toString(),
            $request->string('note')->toString() ?: null,
        );
        $this->logAction('booking.check_in_cancelled', $booking, ['undone_at', 'undone_by', 'undo_reason']);

        return $this->redirectWithToast(
            'bookings.show',
            __('Check-in cancelled successfully.'),
            parameters: ['booking' => $booking->id],
        );
    }

    /**
     * Cancel the booking and queue its refund.
     */
    public function cancel(CancelBookingRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->cancellationService->cancel($booking, $request->validated(), $request->user());

        return $this->redirectToShow(
            $booking,
            __('Booking cancelled successfully.'),
            refreshHistory: true,
        );
    }

    /**
     * Ensure the booking is in a status that allows confirmation emails.
     */
    private function assertConfirmed(BoatBooking $booking): void
    {
        abort_unless($this->stateService->hasStatus($booking, 'confirmed'), 422);
    }

    /**
     * Redirect to the booking details page, optionally refreshing history after a queued email.
     */
    private function redirectToShow(
        BoatBooking $booking,
        string $message,
        string $type = 'success',
        bool $refreshHistory = false,
    ): RedirectResponse {
        if ($refreshHistory) {
            Inertia::flash('refresh_history', true);
        }

        return $this->redirectWithToast(
            'bookings.show',
            $message,
            $type,
            ['booking' => $booking->id],
        );
    }
}
