<?php

namespace App\Modules\Setting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBoatBookingLockSettingRequest extends FormRequest
{
    /**
     * Access is limited by route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lock_days_before' => ['required', 'integer', 'min:0', 'max:365'],
            'lock_time' => ['required', 'date_format:H:i'],
            'timezone' => ['required', 'timezone:all'],
        ];
    }

    /**
     * Validated booking lock fields for persistence.
     *
     * @return array{lock_days_before: int, lock_time: string, timezone: string}
     */
    public function lockData(): array
    {
        return [
            'lock_days_before' => (int) $this->validated('lock_days_before'),
            'lock_time' => (string) $this->validated('lock_time'),
            'timezone' => (string) $this->validated('timezone'),
        ];
    }
}
