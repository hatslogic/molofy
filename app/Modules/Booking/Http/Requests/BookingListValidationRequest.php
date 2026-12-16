<?php

namespace App\Modules\Booking\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingListValidationRequest extends FormRequest
{
    /**
     * Authorization is handled by the route permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'departure_from' => ['nullable', 'date_format:Y-m-d'],
            'departure_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:departure_from'],
            'booking_status' => ['nullable', Rule::in(config('booking.statuses'))],
            'payment_status' => ['nullable', Rule::in(config('booking.payment_statuses'))],
            'entry_status' => ['nullable', Rule::in(config('booking.entry_statuses'))],
            'unresolved_payment' => ['nullable', 'boolean'],
        ];
    }
}
