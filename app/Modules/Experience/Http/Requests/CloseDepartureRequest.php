<?php

namespace App\Modules\Experience\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CloseDepartureRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool Always true; access is limited by route middleware.
     */
    public function authorize(): bool
    {
        return true;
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
