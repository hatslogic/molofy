<?php

use App\Modules\Auth\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertOk();

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('the reset link form answers the same for known, throttled and unknown addresses', function () {
    Notification::fake();

    $user = User::factory()->create();

    foreach ([$user->email, $user->email, 'unknown@example.com'] as $email) {
        $this->post(route('password.email'), ['email' => $email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans('passwords.sent'));
    }

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

test('resetting a password signs out sessions from before the reset', function () {
    Notification::fake();

    $user = User::factory()->create();
    $oldHash = Auth::guard()->hashPasswordForCookie($user->getAuthPassword());

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user): bool {
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasNoErrors();

        return true;
    });

    Auth::forgetGuards();

    $this->actingAs($user->fresh())
        ->withSession(['password_hash_web' => $oldHash])
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('resetting a password does not reveal whether the address exists', function () {
    foreach ([User::factory()->create()->email, 'unknown@example.com'] as $email) {
        $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasErrors(['email' => trans('passwords.token')]);
    }
});
