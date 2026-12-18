<?php

namespace App\Modules\Website\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartWebsiteBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for starting the booking wizard.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'boat' => ['required', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:100'],
            'children' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }

    /**
     * Custom messages for starting the booking wizard.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'boat.required' => __('Please choose a boat before continuing.'),
            'date.date_format' => __('Please choose a valid date.'),
        ];
    }

    /**
     * Normalize optional date and guest counts before validation.
     */
    protected function prepareForValidation(): void
    {
        $date = $this->input('date');
        $adults = $this->input('adults');
        $children = $this->input('children');

        $this->merge([
            'date' => $date === null || $date === '' ? null : $date,
            'adults' => $adults === null || $adults === '' ? null : $this->integer('adults'),
            'children' => $children === null || $children === '' ? null : $this->integer('children'),
        ]);
    }

    /**
     * Draft values stored in the wizard session.
     *
     * @return array{boat: string, date: string|null, adults: int, children: int}
     */
    public function draftData(): array
    {
        $date = $this->validated('date');

        return [
            'boat' => (string) $this->validated('boat'),
            'date' => is_string($date) && $date !== '' ? $date : null,
            'adults' => max(1, (int) ($this->validated('adults') ?? 1)),
            'children' => max(0, (int) ($this->validated('children') ?? 0)),
        ];
    }
}
