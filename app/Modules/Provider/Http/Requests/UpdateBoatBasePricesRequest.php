<?php

namespace App\Modules\Provider\Http\Requests;

use App\Modules\Boat\Models\Boat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBoatBasePricesRequest extends FormRequest
{
    /**
     * Authorization is handled by the route permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for category base prices on one experience.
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
            'categories' => ['required', 'array', 'min:1'],
            'categories.*.id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('boat_experience_categories', 'id')->where('experience_id', $experienceId),
            ],
            'categories.*.base_price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
