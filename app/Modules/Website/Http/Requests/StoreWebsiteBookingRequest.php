<?php

namespace App\Modules\Website\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWebsiteBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for confirming a website booking.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'boat' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'adults' => ['required', 'integer', 'min:1', 'max:100'],
            'children' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }

    /**
     * Custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'boat' => __('boat'),
            'date' => __('date'),
            'adults' => __('adults'),
            'children' => __('children'),
        ];
    }

    /**
     * Custom messages for draft and confirmation validation.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'boat.required' => __('Please choose a boat before continuing.'),
            'date.required' => __('Please choose a date before continuing.'),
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
        $this->merge([
            'adults' => $this->integer('adults'),
            'children' => $this->integer('children'),
        ]);
    }

    /**
     * Draft values used with the session visitor to create the booking.
     *
     * @return array{boat: string, date: string, adults: int, children: int}
     */
    public function draftData(): array
    {
        return [
            'boat' => (string) $this->validated('boat'),
            'date' => (string) $this->validated('date'),
            'adults' => (int) $this->validated('adults'),
            'children' => (int) $this->validated('children'),
        ];
    }
}
