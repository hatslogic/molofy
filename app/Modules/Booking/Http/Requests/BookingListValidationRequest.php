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
     * Turn CSV / scalar multi-filters into arrays before validation.
     */
    protected function prepareForValidation(): void
    {
        foreach (['experience', 'provider', 'booking_status', 'payment_status', 'entry_status'] as $key) {
            $value = $this->input($key);

            if (! $this->exists($key) || is_array($value)) {
                continue;
            }

            $this->merge([$key => array_values(array_filter(array_map('trim', explode(',', (string) $value))))]);
        }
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
            'experience' => ['nullable', 'array'],
            'experience.*' => ['integer'],
            'provider' => ['nullable', 'array'],
            'provider.*' => ['integer'],
            'booking_status' => ['nullable', 'array'],
            'booking_status.*' => [Rule::in(config('booking.statuses'))],
            'payment_status' => ['nullable', 'array'],
            'payment_status.*' => [Rule::in(config('booking.payment_statuses'))],
            'entry_status' => ['nullable', 'array'],
            'entry_status.*' => [Rule::in(config('booking.entry_statuses'))],
            'unresolved_payment' => ['nullable', 'boolean'],
        ];
    }
}
