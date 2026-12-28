<?php

namespace App\Modules\Provider\Http\Requests;

use App\Modules\Boat\Models\Boat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBoatSeasonalPriceRequest extends FormRequest
{
    /**
     * Authorization is handled by the route permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for updating a recurring month price set.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Boat $boat */
        $boat = $this->route('boat');
        $experienceId = $this->integer('experience_id');

        return [
            'experience_id' => [
                'required',
                'integer',
                Rule::exists('boat_experiences', 'id')->where('boat_id', $boat->id),
            ],
            'prices' => ['required', 'array', 'min:1'],
            'prices.*.category_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('boat_experience_categories', 'id')->where('experience_id', $experienceId),
            ],
            'prices.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
