<?php

namespace App\Modules\Dashboard\Http\Requests;

use App\Modules\Dashboard\Repositories\DashboardRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDashboardBookingsRequest extends FormRequest
{
    /**
     * Determine whether the user may make this request.
     */
    public function authorize(): bool
    {
        return true; // Enforced by route permission middleware.
    }

    /**
     * Validation rules.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'departure_from' => ['required', 'date_format:Y-m-d'],
            'departure_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:departure_from'],
            'provider' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'sort_by' => ['nullable', Rule::in(DashboardRepository::SORTABLE)],
            'per_page' => ['nullable', 'integer', 'between:5,50'],
        ];
    }

    /**
     * Readable names for the date filters.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'departure_from' => __('Date From'),
            'departure_to' => __('Date To'),
        ];
    }
}
