<?php

use App\Modules\Auth\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

test('inactive users cannot authenticate using the login screen', function () {
    $user = User::factory()->inactive()->create();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);

    $this->assertGuest();
});

test('inactive authenticated users are logged out on the next request', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);

    $this->assertGuest();
});

test('inactive users cannot complete a passkey login', function () {
    $user = User::factory()->inactive()->create();
    $passkey = new Passkey;
    $passkey->setRelation('user', $user);

    expect(Passkeys::allowsLogin(Request::create('/passkeys/login', 'POST'), $passkey))->toBeFalse();
});

test('inactive users cannot request a password reset link', function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());

    Notification::fake();

    $user = User::factory()->inactive()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors();

    Notification::assertNotSentTo($user, ResetPassword::class);
});

test('inactive users cannot complete a password reset', function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());

    $user = User::factory()->inactive()->create();
    $token = Password::broker()->createToken($user);

    $this->from(route('password.reset', $token))
        ->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertSessionHasErrors(['email' => trans('passwords.token')]);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
