<?php

namespace App\Modules\Experience\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartureSeatLimitRequest extends FormRequest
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
     * Get the validation rules for the assigned places.
     *
     * The sold, reserved and boat capacity limits are checked in the service under a lock.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'seat_limit' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * Get the attribute names used in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'seat_limit' => __('Assigned places'),
        ];
    }
}
