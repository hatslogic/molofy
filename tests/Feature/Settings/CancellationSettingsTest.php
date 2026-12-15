<?php

use App\Modules\Auth\Models\User;
use App\Modules\Setting\Models\BoatCancellationSetting;
use App\Modules\Setting\Services\BoatCancellationSettingService;
use Database\Seeders\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Use English text and create a user to log in with before each test.
 */
beforeEach(function () {
    app()->setLocale('en');
    $this->seed(PermissionSeeder::class);
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(['Settings View', 'Settings Edit']);
});

/**
 * Create the open-ended global setting that the seeder normally provides.
 */
function globalCancellationSetting(int $hours = 24): BoatCancellationSetting
{
    return BoatCancellationSetting::query()->create([
        'scope_type' => 'global',
        'free_cancellation_hours' => $hours,
        'effective_from' => now()->subYear(),
    ]);
}

/**
 * Guests go to login and nothing is saved.
 */
test('guests cannot access cancellation settings', function () {
    globalCancellationSetting();

    $this->get(route('cancellation-settings.edit'))->assertRedirect(route('login'));
    $this->put(route('cancellation-settings.update'), ['free_cancellation_hours' => 48])->assertRedirect(route('login'));

    expect(BoatCancellationSetting::query()->sole()->free_cancellation_hours)->toBe(24);
});

/**
 * Users without Settings View or Settings Edit permissions receive 403 and nothing is saved.
 */
test('users without settings permissions are forbidden from viewing or updating cancellation settings', function () {
    globalCancellationSetting();

    $unauthorized = User::factory()->create();

    $this->actingAs($unauthorized)
        ->get(route('cancellation-settings.edit'))
        ->assertForbidden();

    $this->actingAs($unauthorized)
        ->put(route('cancellation-settings.update'), ['free_cancellation_hours' => 48])
        ->assertForbidden();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('Settings View');

    $this->actingAs($viewer)
        ->get(route('cancellation-settings.edit'))
        ->assertOk();

    $this->actingAs($viewer)
        ->put(route('cancellation-settings.update'), ['free_cancellation_hours' => 48])
        ->assertForbidden();

    expect(BoatCancellationSetting::query()->sole()->free_cancellation_hours)->toBe(24);
});

/**
 * The page returns the active hours and who last changed them.
 */
test('the page shows the active setting', function () {
    globalCancellationSetting()->update(['updated_by' => $this->user->id]);

    $this->actingAs($this->user)
        ->get(route('cancellation-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cancellation-settings/Index')
            ->where('setting.free_cancellation_hours', 24)
            ->where('setting.updated_by_name', $this->user->name)
        );
});

/**
 * A setting nobody has edited yet (for example the seeded one) still returns its update time, with no editor name.
 */
test('the page returns the update time when no user has edited the setting', function () {
    globalCancellationSetting();

    $this->actingAs($this->user)
        ->get(route('cancellation-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('setting.updated_by_name', null)
            ->whereType('setting.updated_at', 'string')
        );
});

/**
 * Saving updates the active row, records the user and flashes a success toast.
 */
test('saving updates the active setting', function () {
    globalCancellationSetting();

    $this->actingAs($this->user)
        ->put(route('cancellation-settings.update'), ['free_cancellation_hours' => 48])
        ->assertRedirect(route('cancellation-settings.edit'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Cancellation settings saved.'])
        ->assertSessionHasNoErrors();

    $setting = BoatCancellationSetting::query()->sole();

    expect($setting->free_cancellation_hours)->toBe(48)
        ->and($setting->updated_by)->toBe($this->user->id);
});

/**
 * Zero hours is allowed, and a missing global row is created on first save.
 */
test('zero hours is accepted and the setting is created when missing', function () {
    $this->actingAs($this->user)
        ->put(route('cancellation-settings.update'), ['free_cancellation_hours' => 0])
        ->assertSessionHasNoErrors();

    expect(BoatCancellationSetting::query()->sole()->free_cancellation_hours)->toBe(0);
});

/**
 * Missing, non-numeric, decimal, negative or too large values are rejected and nothing changes.
 */
test('invalid hours are rejected', function (mixed $hours) {
    globalCancellationSetting();

    $this->actingAs($this->user)
        ->put(route('cancellation-settings.update'), ['free_cancellation_hours' => $hours])
        ->assertSessionHasErrors('free_cancellation_hours');

    expect(BoatCancellationSetting::query()->sole()->free_cancellation_hours)->toBe(24);
})->with([
    'missing' => [''],
    'text' => ['abc'],
    'decimal' => ['1.5'],
    'negative' => ['-1'],
    'too large' => ['8761'],
]);

/**
 * The service only touches the open-ended global row and ignores closed ones.
 */
test('the service ignores closed settings', function () {
    $closed = globalCancellationSetting(12);
    $closed->update(['effective_to' => now()->subDay()]);

    $service = new BoatCancellationSettingService;

    expect($service->current())->toBeNull();

    $service->save(36, $this->user);

    expect($closed->refresh()->free_cancellation_hours)->toBe(12)
        ->and($service->current()?->free_cancellation_hours)->toBe(36);
});
