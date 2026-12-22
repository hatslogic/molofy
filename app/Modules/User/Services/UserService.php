<?php

namespace App\Modules\User\Services;

use App\Modules\Auth\Models\User;
use App\Modules\User\Http\Resources\UserResource;
use App\Modules\User\Repositories\UserRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for managing platform admin users.
 */
class UserService
{
    /**
     * The admin role name.
     */
    private const ADMIN_ROLE = 'platform_admin';

    /**
     * Create a new user service instance.
     */
    public function __construct(private readonly UserRepository $users) {}

    /**
     * Paginate users for the admin index as frontend-ready arrays.
     *
     * @param  array{search?: string, status?: string, sort_by?: string, sort_order?: string, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->users
            ->paginate($filters)
            ->through(fn (User $user): array => UserResource::make($user)->toArray(request()));
    }

    /**
     * Create a platform admin and email them a password reset link.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = $this->users->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'password' => Str::password(32), // Placeholder; the user sets their own via the email.
                'is_platform_admin' => true,
                'preferred_language' => config('app.locale', 'de'),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([self::ADMIN_ROLE]);

            $this->sendPasswordSetupLink($user);

            return $user;
        });
    }

    /**
     * Update a user, resetting email verification if the email changed.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $emailChanged = strcasecmp((string) $data['email'], $user->email) !== 0;
            $isActive = (bool) ($data['is_active'] ?? $user->is_active);
            $wasActive = (bool) $user->is_active;

            if (! $isActive && Auth::id() === $user->id) {
                throw ValidationException::withMessages([
                    'is_active' => __('You cannot deactivate your own account.'),
                ]);
            }

            $this->users->update($user, [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $isActive,
                'is_platform_admin' => true,
                'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
            ]);

            if ($wasActive && ! $isActive) {
                $user->forceFill(['remember_token' => null])->save();

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->delete();
                }
            }

            $user->syncRoles([self::ADMIN_ROLE]);

            if ($emailChanged) {
                $user->sendEmailVerificationNotification();
            }

            return $user;
        });
    }

    /**
     * Permanently delete the given user.
     */
    public function delete(User $user): void
    {
        $this->users->delete($user);
    }

    /**
     * Send the password reset link, or fail the transaction with a form error.
     */
    private function sendPasswordSetupLink(User $user): void
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
    }
}
