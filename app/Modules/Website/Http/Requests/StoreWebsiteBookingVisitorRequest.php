<?php

namespace App\Modules\Website\Http\Requests;

use App\Modules\Booking\Services\WebsiteBookingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebsiteBookingVisitorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for the visitor details step.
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
            'firstName' => ['required', 'string', 'max:100'],
            'lastName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'street' => ['required', 'string', 'max:255'],
            'postalCity' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', Rule::in(array_keys(WebsiteBookingService::COUNTRY_CODES))],
            'referral' => ['required', 'string', Rule::in($this->referrals())],
            'requests' => ['nullable', 'string', 'max:500'],
            'newsletter' => ['sometimes', 'boolean'],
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
            'firstName' => __('first name'),
            'lastName' => __('last name'),
            'email' => __('email'),
            'phone' => __('phone'),
            'street' => __('street'),
            'postalCity' => __('postcode and city'),
            'country' => __('country'),
            'referral' => __('referral source'),
            'requests' => __('special requests'),
        ];
    }

    /**
     * Custom messages for visitor details validation.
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
            'firstName.required' => __('Please enter your first name.'),
            'lastName.required' => __('Please enter your last name.'),
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'phone.required' => __('Please enter your phone number.'),
            'street.required' => __('Please enter your street and house number.'),
            'postalCity.required' => __('Please enter your postcode and city.'),
            'country.required' => __('Please choose your country.'),
            'country.in' => __('Please choose a valid country.'),
            'referral.required' => __('Please tell us how you heard about us.'),
            'referral.in' => __('Please choose a valid referral source.'),
        ];
    }

    /**
     * Normalize checkbox and guest counts before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'newsletter' => $this->boolean('newsletter'),
            'adults' => $this->integer('adults'),
            'children' => $this->integer('children'),
        ]);
    }

    /**
     * Visitor payload stored in session after validation.
     *
     * @return array{
     *     firstName: string,
     *     lastName: string,
     *     email: string,
     *     phone: string,
     *     street: string,
     *     postalCity: string,
     *     country: string,
     *     referral: string,
     *     requests: string|null,
     *     newsletter: bool
     * }
     */
    public function visitorData(): array
    {
        /** @var array{
         *     firstName: string,
         *     lastName: string,
         *     email: string,
         *     phone: string,
         *     street: string,
         *     postalCity: string,
         *     country: string,
         *     referral: string,
         *     requests?: string|null,
         *     newsletter?: bool
         * } $validated
         */
        $validated = $this->safe()->only([
            'firstName',
            'lastName',
            'email',
            'phone',
            'street',
            'postalCity',
            'country',
            'referral',
            'requests',
            'newsletter',
        ]);

        return [
            'firstName' => $validated['firstName'],
            'lastName' => $validated['lastName'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'street' => $validated['street'],
            'postalCity' => $validated['postalCity'],
            'country' => $validated['country'],
            'referral' => $validated['referral'],
            'requests' => filled($validated['requests'] ?? null) ? (string) $validated['requests'] : null,
            'newsletter' => (bool) ($validated['newsletter'] ?? false),
        ];
    }

    /**
     * Draft values preserved in the wizard session.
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

    /**
     * Allowed referral sources for the visitor form.
     *
     * @return list<string>
     */
    private function referrals(): array
    {
        return [
            'Google search',
            'Instagram',
            'Facebook',
            'TikTok',
            'Friends or family',
            'Hotel or holiday rental',
            'Travel blog or magazine',
            'I have booked with MOLOFY before',
            'Other',
        ];
    }
}
