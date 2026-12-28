<?php

use App\Modules\Auth\Models\User;
use Carbon\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('inertia shares german as default locale alongside supported locales', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'de')
            ->has('locales', 3)
            ->where('currency.code', 'EUR')
            ->where('currency.symbol', '€')
            ->where('currency.decimals', 2)
            ->where('currency.display_decimals', 0)
            ->missing('translations')
        );
});

test('guests can switch locale to italian or english and it persists via session and cookie', function () {
    $response = $this->post(route('locale.update'), [
        'locale' => 'it',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('locale', 'it');
    $response->assertPlainCookie('locale', 'it');

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'it')
        );
});

test('authenticated users persist their locale preference on the user model', function () {
    $user = User::factory()->create(['locale' => 'de']);

    $this->actingAs($user)
        ->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect();

    expect($user->fresh()->locale)->toBe('en');

    $this->actingAs($user->fresh())
        ->withHeaders(['Accept-Language' => 'it-IT,it;q=0.9'])
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
        );
});

test('default locale falls back to german even when accept-language header is present', function () {
    $this->withHeaders(['Accept-Language' => 'it-IT,it;q=0.9,en;q=0.8'])
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'de')
        );
});

test('unsupported locales are rejected', function () {
    $this->post(route('locale.update'), [
        'locale' => 'xx',
    ])->assertSessionHasErrors('locale');
});

test('missing or empty locale is rejected without altering existing preference', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->post(route('locale.update'), [])
        ->assertSessionHasErrors('locale');

    $this->actingAs($user)
        ->post(route('locale.update'), ['locale' => ''])
        ->assertSessionHasErrors('locale');

    expect($user->fresh()->locale)->toBe('en');
});

test('guests resolve locale from unencrypted cookie when no session locale is set', function () {
    $this->withUnencryptedCookie('locale', 'en')
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
        );
});

test('user locale takes precedence over session and cookie locales', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->withSession(['locale' => 'it'])
        ->withUnencryptedCookie('locale', 'de')
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
        );
});

test('session locale takes precedence over cookie locale for guests', function () {
    $this->withSession(['locale' => 'it'])
        ->withUnencryptedCookie('locale', 'en')
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'it')
        );
});

test('invalid session locale is ignored in favor of valid cookie locale', function () {
    $this->withSession(['locale' => 'xx'])
        ->withUnencryptedCookie('locale', 'en')
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
        );
});

test('invalid session and cookie locales fall back to default locale', function () {
    $this->withSession(['locale' => 'xx'])
        ->withUnencryptedCookie('locale', 'yy')
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'de')
        );
});

test('switching locale updates app and carbon locales', function () {
    $this->withSession(['locale' => 'it'])
        ->get(route('home'))
        ->assertOk();

    expect(app()->getLocale())->toBe('it')
        ->and(Carbon::getLocale())->toBe('it');
});
