<?php

use App\Modules\Auth\Models\User;
use App\Modules\Setting\Models\PlatformSetting;
use App\Modules\Setting\Services\PlatformSettingService;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

/**
 * Use English text, seed permissions, and create an authorized user.
 */
beforeEach(function () {
    app()->setLocale('en');
    $this->seed(PermissionSeeder::class);
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(['Settings View', 'Settings Edit']);
});

/**
 * Seed booking lock keys without writing activity history.
 */
function seedBookingLock(
    int $daysBefore = 0,
    string $lockTime = '00:00',
    string $timezone = 'Europe/Rome',
    ?int $updatedBy = null,
): void {
    $values = [
        PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE => $daysBefore,
        PlatformSetting::BOOKING_CUTOFF_TIME => $lockTime,
        PlatformSetting::BOOKING_CUTOFF_TIMEZONE => $timezone,
    ];

    PlatformSetting::withoutEvents(function () use ($values, $updatedBy): void {
        foreach ($values as $key => $value) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'updated_by' => $updatedBy, 'updated_at' => now()],
            );
        }
    });
}

/**
 * Read a platform setting value by key.
 */
function platformValue(string $key): mixed
{
    return PlatformSetting::query()->where('key', $key)->first()?->value;
}

/**
 * Guests go to login and nothing is saved.
 */
test('guests cannot access booking lock settings', function () {
    seedBookingLock();

    $this->get(route('booking-lock-settings.edit'))->assertRedirect(route('login'));
    $this->put(route('booking-lock-settings.update'), [
        'lock_days_before' => 2,
        'lock_time' => '12:00',
        'timezone' => 'Europe/Rome',
    ])->assertRedirect(route('login'));

    expect(platformValue(PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE))->toBe(0)
        ->and(platformValue(PlatformSetting::BOOKING_CUTOFF_TIME))->toBe('00:00');
});

/**
 * Users without Settings View or Settings Edit permissions receive 403.
 */
test('users without settings permissions are forbidden', function () {
    seedBookingLock();

    $unauthorized = User::factory()->create();

    $this->actingAs($unauthorized)
        ->get(route('booking-lock-settings.edit'))
        ->assertForbidden();

    $this->actingAs($unauthorized)
        ->put(route('booking-lock-settings.update'), [
            'lock_days_before' => 2,
            'lock_time' => '12:00',
            'timezone' => 'Europe/Rome',
        ])
        ->assertForbidden();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('Settings View');

    $this->actingAs($viewer)
        ->get(route('booking-lock-settings.edit'))
        ->assertOk();

    $this->actingAs($viewer)
        ->put(route('booking-lock-settings.update'), [
            'lock_days_before' => 2,
            'lock_time' => '12:00',
            'timezone' => 'Europe/Rome',
        ])
        ->assertForbidden();

    expect(platformValue(PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE))->toBe(0);
});

/**
 * The page returns the active lock and who last changed it.
 */
test('the page shows the active setting', function () {
    seedBookingLock(updatedBy: $this->user->id);

    $this->actingAs($this->user)
        ->get(route('booking-lock-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('booking-lock-settings/Index')
            ->where('setting.lock_days_before', 0)
            ->where('setting.lock_time', '00:00')
            ->where('setting.timezone', 'Europe/Rome')
            ->where('setting.updated_by_name', $this->user->name)
        );
});

/**
 * Saving updates platform keys, records activity, and flashes a success toast.
 */
test('saving updates the active setting', function () {
    seedBookingLock();

    $this->actingAs($this->user)
        ->put(route('booking-lock-settings.update'), [
            'lock_days_before' => 2,
            'lock_time' => '06:30',
            'timezone' => 'Europe/Berlin',
        ])
        ->assertRedirect(route('booking-lock-settings.edit'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Booking lock settings saved.'])
        ->assertSessionHasNoErrors();

    expect(platformValue(PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE))->toBe(2)
        ->and(platformValue(PlatformSetting::BOOKING_CUTOFF_TIME))->toBe('06:30')
        ->and(platformValue(PlatformSetting::BOOKING_CUTOFF_TIMEZONE))->toBe('Europe/Berlin')
        ->and(PlatformSetting::query()->where('key', PlatformSetting::BOOKING_CUTOFF_TIME)->value('updated_by'))->toBe($this->user->id)
        ->and(Activity::query()->where('subject_type', PlatformSetting::class)->where('event', 'updated')->count())->toBe(3);
});

/**
 * Invalid values are rejected and nothing changes.
 */
test('invalid values are rejected', function (array $payload, string $errorKey) {
    seedBookingLock();

    $this->actingAs($this->user)
        ->put(route('booking-lock-settings.update'), $payload)
        ->assertSessionHasErrors($errorKey);

    expect(platformValue(PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE))->toBe(0)
        ->and(platformValue(PlatformSetting::BOOKING_CUTOFF_TIME))->toBe('00:00')
        ->and(platformValue(PlatformSetting::BOOKING_CUTOFF_TIMEZONE))->toBe('Europe/Rome');
})->with([
    'missing days' => [['lock_days_before' => '', 'lock_time' => '00:00', 'timezone' => 'Europe/Rome'], 'lock_days_before'],
    'negative days' => [['lock_days_before' => -1, 'lock_time' => '00:00', 'timezone' => 'Europe/Rome'], 'lock_days_before'],
    'missing time' => [['lock_days_before' => 0, 'lock_time' => '', 'timezone' => 'Europe/Rome'], 'lock_time'],
    'bad time' => [['lock_days_before' => 0, 'lock_time' => '25:00', 'timezone' => 'Europe/Rome'], 'lock_time'],
    'bad timezone' => [['lock_days_before' => 0, 'lock_time' => '00:00', 'timezone' => 'Not/AZone'], 'timezone'],
]);

/**
 * Cutoff uses days before departure day at the lock time.
 */
test('isDepartureBookable applies days and lock time', function (int $days, string $bookableAt, string $lockedAt) {
    seedBookingLock($days, '00:00', 'Europe/Rome');

    $service = new PlatformSettingService;
    $departure = Carbon::parse('2026-12-16 09:00:00', 'Europe/Rome');

    expect($service->isDepartureBookable($departure, Carbon::parse($bookableAt, 'Europe/Rome')))->toBeTrue()
        ->and($service->isDepartureBookable($departure, Carbon::parse($lockedAt, 'Europe/Rome')))->toBeFalse();
})->with([
    'same day' => [0, '2026-12-15 23:59:00', '2026-12-16 00:00:00'],
    'two days before' => [2, '2026-12-13 23:59:00', '2026-12-14 00:00:00'],
]);
