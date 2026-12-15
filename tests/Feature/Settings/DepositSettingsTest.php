<?php

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Setting\Models\BoatDepositSetting;
use Database\Seeders\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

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
 * Build a valid update payload with optional overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function depositRequest(array $overrides = []): array
{
    return array_merge(['target' => 'global', 'rule_type' => 'percentage', 'value' => '15'], $overrides);
}

/**
 * Guests go to login and unverified users are redirected; nothing is saved.
 */
test('guests and unverified users cannot access deposit settings', function () {
    $this->get(route('deposit-settings.edit'))->assertRedirect(route('login'));
    $this->put(route('deposit-settings.update'), depositRequest())->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('deposit-settings.edit'))
        ->assertRedirect();

    expect(BoatDepositSetting::query()->count())->toBe(0);
});

/**
 * Users without Settings View or Settings Edit permissions receive 403 and nothing is saved.
 */
test('users without settings permissions are forbidden from viewing or updating deposit settings', function () {
    $unauthorized = User::factory()->create();

    $this->actingAs($unauthorized)
        ->get(route('deposit-settings.edit'))
        ->assertForbidden();

    $this->actingAs($unauthorized)
        ->put(route('deposit-settings.update'), depositRequest())
        ->assertForbidden();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('Settings View');

    $this->actingAs($viewer)
        ->get(route('deposit-settings.edit'))
        ->assertOk();

    $this->actingAs($viewer)
        ->put(route('deposit-settings.update'), depositRequest())
        ->assertForbidden();

    expect(BoatDepositSetting::query()->count())->toBe(0);
});

/**
 * The page shows global, boat and experience targets with their active values and hides closed settings.
 */
test('the page lists targets and returns only active settings', function () {
    $boat = Boat::factory()->create();
    $experience = BoatExperience::factory()->for($boat)->create();

    BoatDepositSetting::query()->create([
        'scope_type' => 'global', 'rule_type' => 'percentage', 'percentage' => 15, 'effective_from' => now(),
    ]);
    BoatDepositSetting::query()->create([
        'scope_type' => 'boat', 'boat_id' => $boat->id, 'rule_type' => 'fixed_per_seat', 'fixed_amount' => 12.5, 'effective_from' => now(),
    ]);
    BoatDepositSetting::query()->create([
        'scope_type' => 'experience', 'experience_id' => $experience->id, 'rule_type' => 'percentage', 'percentage' => 30,
        'effective_from' => now()->subDays(2), 'effective_to' => now()->subDay(),
    ]);

    $this->actingAs($this->user)
        ->get(route('deposit-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('deposit-settings/Index')
            ->has('targets', 3)
            ->where('targets.0.value', 'global')
            ->where('targets.1.value', 'boat-'.$boat->id)
            ->where('targets.1.label', 'Demo boat')
            ->where('targets.2.value', 'experience-'.$experience->id)
            ->where('targets.2.label', 'Demo trip')
            ->where('selectedTarget', 'global')
            ->has('settingsByTarget', 2)
            ->where('settingsByTarget.global.value', '15.00')
            ->where('settingsByTarget.boat-'.$boat->id.'.value', '12.50')
            ->where('settingsByTarget.global.updated_by_name', null)
        );
});

/**
 * A percentage or fixed-per-seat deposit saves for global, boat and experience, and the page returns the new value.
 */
test('a deposit can be saved for each target type', function (string $rule, string $value, string $column) {
    $boat = Boat::factory()->create();
    $experience = BoatExperience::factory()->create();

    foreach (['global', 'boat-'.$boat->id, 'experience-'.$experience->id] as $target) {
        $this->actingAs($this->user)
            ->put(route('deposit-settings.update'), depositRequest(['target' => $target, 'rule_type' => $rule, 'value' => $value]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedTarget', $target)
                ->hasFlash('toast', ['type' => 'success', 'message' => 'Deposit settings saved.'])
                ->where('settingsByTarget.'.$target.'.rule_type', $rule)
                ->where('settingsByTarget.'.$target.'.value', number_format((float) $value, 2, '.', ''))
                ->where('settingsByTarget.'.$target.'.updated_by_name', $this->user->name)
                ->whereType('settingsByTarget.'.$target.'.updated_at', 'string')
            );
    }

    expect(BoatDepositSetting::query()->count())->toBe(3)
        ->and(BoatDepositSetting::query()->whereNotNull($column)->count())->toBe(3)
        ->and(BoatDepositSetting::query()->where('boat_id', $boat->id)->exists())->toBeTrue()
        ->and(BoatDepositSetting::query()->where('experience_id', $experience->id)->exists())->toBeTrue()
        ->and(BoatDepositSetting::query()->where('updated_by', $this->user->id)->count())->toBe(3);
})->with([
    'percentage' => ['percentage', '20', 'percentage'],
    'fixed per seat' => ['fixed_per_seat', '12.50', 'fixed_amount'],
]);

/**
 * A target written as "boat:ID" is accepted the same as "boat-ID".
 */
test('the colon target format is accepted', function () {
    $boat = Boat::factory()->create();

    $this->actingAs($this->user)
        ->put(route('deposit-settings.update'), depositRequest(['target' => 'boat:'.$boat->id]))
        ->assertOk();

    expect(BoatDepositSetting::query()->sole()->boat_id)->toBe($boat->id);
});

/**
 * Saving the same target twice keeps one row with the latest value.
 */
test('saving twice updates the same row', function () {
    $this->actingAs($this->user);

    $this->put(route('deposit-settings.update'), depositRequest(['value' => '15']));
    $this->put(route('deposit-settings.update'), depositRequest(['value' => '20']));

    expect(BoatDepositSetting::query()->sole()->percentage)->toEqual('20.00');
});

/**
 * The edge values 0% and 100% are allowed, and a fixed amount may be above 100.
 */
test('valid boundary values are accepted', function (string $rule, string $value) {
    $this->actingAs($this->user)
        ->put(route('deposit-settings.update'), depositRequest(['rule_type' => $rule, 'value' => $value]))
        ->assertOk()
        ->assertSessionHasNoErrors();
})->with([
    'zero percent' => ['percentage', '0'],
    'hundred percent' => ['percentage', '100'],
    'fixed above 100' => ['fixed_per_seat', '250'],
]);

/**
 * Missing or wrong fields (rule, value, target, unknown boat or experience) show an error and save nothing.
 */
test('invalid input is rejected and nothing is saved', function (array $overrides, string $errorField) {
    $this->actingAs($this->user)
        ->put(route('deposit-settings.update'), depositRequest($overrides))
        ->assertSessionHasErrors($errorField);

    expect(BoatDepositSetting::query()->count())->toBe(0);
})->with([
    'missing target' => [['target' => ''], 'target'],
    'missing rule type' => [['rule_type' => ''], 'rule_type'],
    'missing value' => [['value' => ''], 'value'],
    'unknown rule type' => [['rule_type' => 'flat'], 'rule_type'],
    'non numeric value' => [['value' => 'abc'], 'value'],
    'negative value' => [['value' => '-1'], 'value'],
    'percentage above 100' => [['value' => '100.01'], 'value'],
    'bad target format' => [['target' => 'ship-1'], 'target'],
    'missing boat' => [['target' => 'boat-999999'], 'target'],
    'missing experience' => [['target' => 'experience-999999'], 'target'],
]);

/**
 * Saving adds a "created" activity log entry that records who made the change.
 */
test('saving writes an activity log entry with the acting user', function () {
    $this->actingAs($this->user)->put(route('deposit-settings.update'), depositRequest());

    $activity = Activity::query()->where('log_name', 'boat_deposit_setting')->sole();

    expect($activity->event)->toBe('created')
        ->and($activity->causer_id)->toBe($this->user->id);
});
