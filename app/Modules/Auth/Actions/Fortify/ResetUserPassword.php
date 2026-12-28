<?php

namespace App\Modules\Auth\Actions\Fortify;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Concerns\PasswordValidationRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => [trans('passwords.token')],
            ]);
        }

        $user->forceFill([
            'password' => $input['password'],
        ])->save();
    }
}
