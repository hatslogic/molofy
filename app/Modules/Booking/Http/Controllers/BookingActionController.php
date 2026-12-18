<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Modules\Booking\Http\Requests\BookingCancelValidationRequest;
use App\Modules\Booking\Http\Requests\BookingContactValidationRequest;
use App\Modules\Booking\Http\Requests\BookingMoveValidationRequest;
use App\Modules\Booking\Http\Requests\BookingNoteValidationRequest;
use App\Modules\Booking\Http\Requests\BookingReasonValidationRequest;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingCancellationService;
use App\Modules\Booking\Services\BookingMoveService;
use App\Modules\Booking\Services\BookingNotificationService;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Booking\Services\BookingStateService;
use App\Modules\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingActionController extends Controller
{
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
    public function updateContact(BookingContactValidationRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->bookingService->updateContact($booking, $request->validated());

        return $this->redirectWithToast(
            'bookings.show',
            __('Guest contact details updated successfully.'),
            parameters: ['booking' => $booking->id],
        );
    }

    /**
     * Move the booking to another departure of the same experience.
     */
    public function move(BookingMoveValidationRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->moveService->move(
            $booking,
            $request->integer('departure_id'),
            $request->string('reason')->toString(),
            $request->user(),
            $request->string('note')->toString() ?: null,
        );

        if ($request->boolean('notify_guest') && ! $this->notificationService->resendConfirmation($booking->refresh(), 'first')) {
            return $this->redirectWithToast(
                'bookings.show',
                __('Booking moved successfully, but the email could not be sent.'),
                'error',
                ['booking' => $booking->id],
            );
        }

        return $this->redirectWithToast(
            'bookings.show',
            __('Booking moved successfully.'),
            parameters: ['booking' => $booking->id],
        );
    }

    /**
     * Send the guest the first or second confirmation again.
     */
    public function resendConfirmation(Request $request, BoatBooking $booking): RedirectResponse
    {
        $this->assertConfirmed($booking);
        $type = $request->validate(['type' => ['required', 'in:first,second']])['type'];
        $sent = $this->notificationService->resendConfirmation($booking, $type);

        return $this->redirectWithToast(
            'bookings.show',
            $sent ? __('Confirmation email sent.') : __('The email could not be sent.'),
            $sent ? 'success' : 'error',
            ['booking' => $booking->id],
        );
    }

    /**
     * Send the operator the booking email again.
     */
    public function resendOperatorEmail(BoatBooking $booking): RedirectResponse
    {
        $this->assertConfirmed($booking);
        $sent = $this->notificationService->resendOperatorEmail($booking);

        return $this->redirectWithToast(
            'bookings.show',
            $sent ? __('Booking email sent to the operator.') : __('The email could not be sent.'),
            $sent ? 'success' : 'error',
            ['booking' => $booking->id],
        );
    }

    /**
     * Add an internal note to the booking.
     */
    public function storeNote(BookingNoteValidationRequest $request, BoatBooking $booking): RedirectResponse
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
    public function cancelCheckIn(BookingReasonValidationRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->bookingService->cancelCheckIn(
            $booking,
            $request->user(),
            $request->string('reason')->toString(),
            $request->string('note')->toString() ?: null,
        );

        return $this->redirectWithToast(
            'bookings.show',
            __('Check-in cancelled successfully.'),
            parameters: ['booking' => $booking->id],
        );
    }

    /**
     * Cancel the booking and queue its refund.
     */
    public function cancel(BookingCancelValidationRequest $request, BoatBooking $booking): RedirectResponse
    {
        $this->cancellationService->cancel($booking, $request->validated(), $request->user());

        return $this->redirectWithToast(
            'bookings.show',
            __('Booking cancelled successfully.'),
            parameters: ['booking' => $booking->id],
        );
    }

    /**
     * Ensure the booking is in a status that allows confirmation emails.
     */
    private function assertConfirmed(BoatBooking $booking): void
    {
        abort_unless($this->stateService->hasStatus($booking, 'confirmed'), 422);
    }
}
