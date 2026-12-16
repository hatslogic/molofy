<?php

namespace App\Modules\Booking\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingCancelValidationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Enforced by route permission middleware.
        return true;
    }

    /**
     * Default a missing cancellation type to a full cancellation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'cancellation_type' => $this->input('cancellation_type', 'full'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cancellation_type' => ['required', Rule::in(['full', 'partial'])],
            'cancellation_source' => ['required', Rule::in(['guest', 'provider', 'weather', 'no_show', 'other'])],
            'reason' => ['required', 'string', 'max:1000'],
            'items' => ['required_if:cancellation_type,partial', 'array'],
            'items.*.id' => ['required_with:items', 'integer'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:0'],
        ];
    }
}
