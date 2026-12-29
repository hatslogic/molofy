<?php

namespace App\Modules\Website\Http\Requests;

use App\Modules\Booking\Services\WebsiteBookingService;
use App\Modules\Website\Services\Captcha;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebsiteBookingVisitorRequest extends FormRequest
{
    /**
     * Letters, marks, spaces, apostrophes, hyphens, and dots only.
     */
    private const NAME_PATTERN = '/^[\pL\pM\s\'’\-.]+$/u';

    /**
     * Optional leading plus, then digits and common phone separators.
     */
    private const PHONE_PATTERN = '/^\+?[0-9\s()\/-]{6,20}$/';

    /**
     * ASCII control characters, including CR and LF.
     */
    private const CONTROL_CHARACTERS = '/[\x00-\x1F\x7F]/';

    /**
     * ASCII control characters except tab, LF, and CR.
     */
    private const CONTROL_CHARACTERS_EXCEPT_WHITESPACE = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/';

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
            'firstName' => ['required', 'string', 'max:100', 'regex:'.self::NAME_PATTERN],
            'lastName' => ['required', 'string', 'max:100', 'regex:'.self::NAME_PATTERN],
            'email' => ['required', 'email:rfc,strict', 'max:255'],
            'phone' => ['required', 'string', 'max:40', 'regex:'.self::PHONE_PATTERN],
            'street' => ['required', 'string', 'max:255', 'not_regex:'.self::CONTROL_CHARACTERS],
            'postalCity' => ['required', 'string', 'max:255', 'not_regex:'.self::CONTROL_CHARACTERS],
            'country' => ['required', 'string', Rule::in(array_keys(WebsiteBookingService::COUNTRY_CODES))],
            'referral' => ['required', 'string', Rule::in($this->referrals())],
            'requests' => ['nullable', 'string', 'max:500', 'not_regex:'.self::CONTROL_CHARACTERS_EXCEPT_WHITESPACE],
            'newsletter' => ['sometimes', 'boolean'],
            'captcha' => ['nullable', 'string'],
        ];
    }

    /**
     * Check the captcha.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! app(Captcha::class)->verify($this->string('captcha')->toString(), $this->ip())) {
                    $validator->errors()->add('captcha', __('Please complete the security check.'));
                }
            },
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
            'firstName.regex' => __('Please enter a valid first name.'),
            'lastName.required' => __('Please enter your last name.'),
            'lastName.regex' => __('Please enter a valid last name.'),
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'phone.required' => __('Please enter your phone number.'),
            'phone.regex' => __('Enter a valid phone number.'),
            'street.required' => __('Please enter your street and house number.'),
            'street.not_regex' => __('Please enter a valid street and house number.'),
            'postalCity.required' => __('Please enter your postcode and city.'),
            'postalCity.not_regex' => __('Please enter a valid postcode and city.'),
            'requests.not_regex' => __('Please enter valid special requests.'),
            'country.required' => __('Please choose your country.'),
            'country.in' => __('Please choose a valid country.'),
            'referral.required' => __('Please tell us how you heard about us.'),
            'referral.in' => __('Please choose a valid referral source.'),
        ];
    }

    /**
     * Normalize checkbox, guest counts, and visitor text before validation.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [
            'newsletter' => $this->boolean('newsletter'),
            'adults' => $this->integer('adults'),
            'children' => $this->integer('children'),
        ];

        foreach (['firstName', 'lastName', 'phone', 'street', 'postalCity'] as $field) {
            if (is_string($this->input($field))) {
                $normalized[$field] = $this->collapsedWhitespace($this->input($field));
            }
        }

        if (is_string($this->input('email'))) {
            $normalized['email'] = mb_strtolower(trim($this->input('email')));
        }

        if (is_string($this->input('requests'))) {
            $normalized['requests'] = trim($this->input('requests'));
        }

        $this->merge($normalized);
    }

    /**
     * Trim a text value and collapse internal whitespace.
     */
    private function collapsedWhitespace(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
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
