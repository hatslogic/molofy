<?php

namespace App\Modules\Website\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuoteWebsiteBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for a live website booking quote.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'boat' => ['required', 'string', 'max:255'],
            'adults' => ['required', 'integer', 'min:1', 'max:100'],
            'children' => ['required', 'integer', 'min:0', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Custom messages for quote validation.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'boat.required' => __('Please choose a boat before continuing.'),
            'date.date_format' => __('Please choose a valid date.'),
            'adults.required' => __('Please choose how many adults are joining.'),
            'adults.min' => __('At least one adult is required.'),
            'children.required' => __('Please choose how many children are joining.'),
        ];
    }

    /**
     * Normalize guest counts before validation.
     */
    protected function prepareForValidation(): void
    {
        $date = $this->input('date');

        $this->merge([
            'date' => $date === null || $date === '' ? null : $date,
            'adults' => $this->integer('adults'),
            'children' => $this->filled('children') ? $this->integer('children') : 0,
        ]);
    }

    /**
     * Quote inputs used to price a booking without creating a hold.
     *
     * @return array{boat: string, adults: int, children: int, date: string|null}
     */
    public function quoteData(): array
    {
        $date = $this->validated('date');

        return [
            'boat' => (string) $this->validated('boat'),
            'adults' => (int) $this->validated('adults'),
            'children' => (int) $this->validated('children'),
            'date' => is_string($date) ? $date : null,
        ];
    }
}
