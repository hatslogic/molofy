<?php

namespace App\Modules\Provider\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProviderListRequest extends FormRequest
{
    /**
     * Authorization is handled by the route permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for the providers list filters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:5,50'],
        ];
    }
}
