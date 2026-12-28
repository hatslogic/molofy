<?php

namespace App\Modules\Provider\Http\Requests;

use App\Modules\Boat\Models\Boat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBoatTimesRequest extends FormRequest
{
    /**
     * Authorization is handled by the route permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for one experience schedule and the boat online limit.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Boat $boat */
        $boat = $this->route('boat');

        return [
            'experience_id' => [
                'required',
                'integer',
                Rule::exists('boat_experiences', 'id')->where('boat_id', $boat->id),
            ],
            'online_seat_limit' => ['required', 'integer', 'min:0', 'max:'.$boat->max_capacity],
            'default_departure_time' => ['present', 'nullable', 'date_format:H:i'],
            'default_return_time' => ['present', 'nullable', 'date_format:H:i', 'after:default_departure_time'],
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
            'default_return_time.after' => __('The return time must be after the departure time.'),
        ];
    }
}
