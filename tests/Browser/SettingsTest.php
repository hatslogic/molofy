<?php

use App\Modules\Auth\Models\User;

it('renders settings pages inside the app layout', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $page = visit(route('profile.edit'));

    $page->assertSee(config('app.name'))
        ->assertSee('Einstellungen')
        ->assertSee('Profile')
        ->assertNoJavaScriptErrors();
});

it('may update the profile from settings', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $page = visit(route('profile.edit'));

    $page->fill('first_name', 'Taylor')
        ->fill('last_name', 'Otwell')
        ->fill('phone', '+39 333 1234567')
        ->click('@update-profile-button')
        ->assertPathIs('/settings/profile')
        ->assertNoJavaScriptErrors();

    expect($user->fresh()?->name)->toBe('Taylor Otwell');
    expect($user->fresh()?->phone)->toBe('+39 333 1234567');
});
