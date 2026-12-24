<?php

namespace App\Modules\Provider\Http\Requests;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatExperienceSeason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBoatSeasonalPriceRequest extends FormRequest
{
    /**
     * Authorization is handled by the route permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for a new recurring month price set.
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
            'season_id' => ['required', 'integer', Rule::exists('boat_experience_seasons', 'id')],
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

    /**
     * Reject an invalid season or one that already has prices.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['experience_id', 'season_id'])) {
                    return;
                }

                $season = BoatExperienceSeason::query()->active()->find($this->integer('season_id'));

                if (! $season instanceof BoatExperienceSeason || ! $season->isMonth()) {
                    $validator->errors()->add('season_id', __('The selected season is invalid.'));

                    return;
                }

                if ($season->hasPrices($this->integer('experience_id'))) {
                    $validator->errors()->add('season_id', __('Seasonal prices already exist for this month.'));
                }
            },
        ];
    }
}
