<?php

namespace App\Modules\Provider\Http\Requests;

use App\Modules\Boat\Models\Boat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestroyBoatSeasonalPriceRequest extends FormRequest
{
    /**
     * Authorization is handled by the route permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for deleting a recurring month price set.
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
        ];
    }
}
