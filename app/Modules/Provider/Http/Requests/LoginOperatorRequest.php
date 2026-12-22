<?php

namespace App\Modules\Provider\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validate the operator portal PIN login payload.
 */
class LoginOperatorRequest extends FormRequest
{
    /**
     * Authorize the request.
     */
    public function authorize(): bool
    {
        // Public scan-link entry; access is resolved by scan key.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $digits = max(1, (int) config('molofy.provider_pin_length'));

        return [
            'pin' => ['required', 'string', 'digits:'.$digits],
        ];
    }
}
