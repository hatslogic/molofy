<?php

namespace App\Modules\Provider\Http\Requests;

use App\Modules\Boat\Models\Boat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProviderBoatValidationRequest extends FormRequest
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
        /** @var Boat $boat */
        $boat = $this->route('boat');
        $belongsToBoat = Rule::exists('boat_experiences', 'id')->where('boat_id', $boat->id);

        return [
            'online_seat_limit' => ['required', 'integer', 'min:0', 'max:'.$boat->max_capacity],
            'experiences' => ['present', 'array'],
            'experiences.*.id' => ['required', 'integer', 'distinct', $belongsToBoat],
            'experiences.*.default_departure_time' => ['present', 'nullable', 'date_format:H:i'],
            'experiences.*.default_return_time' => ['present', 'nullable', 'date_format:H:i', 'after:experiences.*.default_departure_time'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'experiences.*.default_return_time.after' => __('The return time must be after the departure time.'),
        ];
    }
}
