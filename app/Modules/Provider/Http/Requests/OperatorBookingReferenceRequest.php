<?php

namespace App\Modules\Provider\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validate a booking reference (or QR payload) submitted by the operator portal.
 */
class OperatorBookingReferenceRequest extends FormRequest
{
    /**
     * Authorize the request.
     */
    public function authorize(): bool
    {
        // Enforced by operator portal session middleware.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'booking_reference' => ['required', 'string', 'max:255'],
        ];
    }
}
