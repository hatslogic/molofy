<?php

namespace App\Modules\Experience\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CloseDepartureRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Departures Edit is enforced by route middleware. Cancelling bookings
     * also requires the Bookings Cancel permission.
     */
    public function authorize(): bool
    {
        if (! $this->boolean('cancel_bookings')) {
            return true;
        }

        return $this->user()?->can('Bookings Cancel') ?? false;
    }

    /**
     * Get the validation rules for closing a departure.
     *
     * The closure reason is required so the history shows why the departure was closed.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cancel_bookings' => ['required', 'boolean'],
            'closure_reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
