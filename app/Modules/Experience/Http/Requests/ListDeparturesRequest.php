<?php

namespace App\Modules\Experience\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDeparturesRequest extends FormRequest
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
     * Get the validation rules for the departures filters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'boat' => ['nullable', 'integer', Rule::exists('boats', 'id')],
            'experience' => [
                'nullable',
                'integer',
                Rule::exists('boat_experiences', 'id')->where('boat_id', $this->integer('boat')),
            ],
            'month' => ['nullable', 'date_format:Y-m'],
            'view' => ['nullable', Rule::in(['calendar', 'list'])],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
