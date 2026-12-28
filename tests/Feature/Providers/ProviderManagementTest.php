<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Boat\Models\BoatType;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Notifications\ProviderScanAccessNotification;
use App\Modules\Provider\Services\ProviderScanAccessService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

/**
 * Create a verified platform admin with the platform_admin role.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeProviderAdmin(array $attributes = []): User
{
    $user = User::factory()->create([
        'is_platform_admin' => true,
        'email_verified_at' => now(),
        ...$attributes,
    ]);

    $user->syncRoles(['platform_admin']);

    return $user;
}

/**
 * Create a verified user without any permission.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeUnprivilegedUser(array $attributes = []): User
{
    return User::factory()->create([
        'email_verified_at' => now(),
        ...$attributes,
    ]);
}

/**
 * Create a provider with scan access credentials issued from a known token and PIN.
 */
function makeProviderWithScanAccess(string $token = 'known-token', string $pin = '123456'): Provider
{
    $provider = Provider::factory()->create();

    BoatProviderScanAccess::query()->create([
        'provider_id' => $provider->id,
        'scan_link' => "http://molofy.test/old/{$token}",
        'pin_encrypted' => $pin,
        'is_active' => true,
        'credential_version' => 1,
    ]);

    return $provider;
}

/**
 * Create a provider boat with two experiences.
 *
 * @return array{0: Provider, 1: Boat, 2: BoatExperience, 3: BoatExperience}
 */
function makeProviderBoat(): array
{
    $provider = Provider::factory()->create();
    $boat = Boat::factory()->for($provider)->create(['max_capacity' => 20, 'online_seat_limit' => 10]);
    $first = BoatExperience::factory()->for($boat)->create();
    $second = BoatExperience::factory()->for($boat)->create();

    return [$provider, $boat, $first, $second];
}

/**
 * Build a valid boat update payload for the given experiences.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function boatPayload(BoatExperience $first, BoatExperience $second, array $overrides = []): array
{
    return [
        'online_seat_limit' => 15,
        'experiences' => [
            ['id' => $first->id, 'default_departure_time' => '10:00', 'default_return_time' => '14:00'],
            ['id' => $second->id, 'default_departure_time' => '15:00', 'default_return_time' => '18:00'],
        ],
        ...$overrides,
    ];
}

/**
 * Read the Inertia toast flashed by a write request.
 *
 * @return array{type: string, message: string}
 */
function providerToast(): array
{
    return session(SessionKey::FLASH_DATA)['toast'];
}

describe('providers index', function () {
    test('guests are redirected to login', function () {
        $this->get(route('providers.index'))
            ->assertRedirect(route('login'));

        $this->post(route('providers.filter'))
            ->assertRedirect(route('login'));
    });

    test('unverified users are redirected to the email verification prompt', function () {
        $user = User::factory()->unverified()->create(['is_platform_admin' => true]);
        $user->syncRoles(['platform_admin']);

        $this->actingAs($user)
            ->get(route('providers.index'))
            ->assertRedirect(route('verification.notice'));
    });

    test('users without permission are forbidden', function () {
        $user = makeUnprivilegedUser();

        $this->actingAs($user)->get(route('providers.index'))->assertForbidden();
        $this->actingAs($user)->post(route('providers.filter'))->assertForbidden();
    });

    test('platform admins see the page shell without the list', function () {
        $this->actingAs(makeProviderAdmin())
            ->get(route('providers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('providers/Index')
                ->missing('providers'));
    });

    test('filter returns the paginated providers list ordered by company name', function () {
        Provider::factory()->create(['company_name' => 'Bravo']);
        Provider::factory()->create(['company_name' => 'Alpha']);
        Provider::factory()->create(['company_name' => 'Charlie']);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('providers/Index')
                ->has('providers.data', 3)
                ->where('providers.total', 3)
                ->where('providers.data.0.company_name', 'Alpha')
                ->where('providers.data.1.company_name', 'Bravo')
                ->where('providers.data.2.company_name', 'Charlie'));
    });

    test('filter finds providers by :dataset', function (string $field, string $value, string $search) {
        Provider::factory()->create([
            'company_name' => $field === 'company_name' ? $value : 'Match Operator',
            'provider_code' => $field === 'provider_code' ? $value : 'PRV-MATCH1',
            'contact_person' => $field === 'contact_person' ? $value : 'Match Person',
            'email' => $field === 'email' ? $value : 'match@example.test',
            'phone' => $field === 'phone' ? $value : '+39111111111',
        ]);
        Provider::factory()->create([
            'company_name' => 'Other Operator',
            'provider_code' => 'PRV-OTHER1',
            'contact_person' => 'Other Person',
            'email' => 'other@example.test',
            'phone' => '+39000000000',
        ]);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'), ['search' => $search])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('providers.data', 1)
                ->where('providers.data.0.company_name', $field === 'company_name' ? $value : 'Match Operator'));
    })->with([
        'company name' => ['company_name', 'Blue Wave Charter', 'blue wave'],
        'provider code' => ['provider_code', 'PRV-WAVE01', 'wave01'],
        'contact person' => ['contact_person', 'Lucia Marino', 'lucia'],
        'email' => ['email', 'blue@example.test', 'BLUE@EXAMPLE'],
        'phone' => ['phone', '+39987654321', '987654'],
    ]);

    test('filter returns an empty list when nothing matches the search', function () {
        Provider::factory()->create(['company_name' => 'Blue Wave Charter']);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'), ['search' => 'no-such-operator'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('providers.data', 0)
                ->where('providers.total', 0));
    });

    test('filter paginates with the requested page size', function () {
        Provider::factory()->count(7)->create();

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'), ['per_page' => 5])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('providers.data', 5)
                ->where('providers.total', 7)
                ->where('providers.per_page', 5));
    });

    test('filter rejects invalid list filters', function (array $payload, string $error) {
        $this->actingAs(makeProviderAdmin())
            ->from(route('providers.index'))
            ->post(route('providers.filter'), $payload)
            ->assertRedirect(route('providers.index'))
            ->assertSessionHasErrors($error);
    })->with([
        'search over 100 characters' => [['search' => str_repeat('a', 101)], 'search'],
        'page size below the minimum' => [['per_page' => 1], 'per_page'],
        'page size above the maximum' => [['per_page' => 100], 'per_page'],
    ]);

    test('filter returns the second page of providers', function () {
        Provider::factory()->create(['company_name' => 'Alpha']);
        Provider::factory()->create(['company_name' => 'Bravo']);
        Provider::factory()->create(['company_name' => 'Charlie']);
        Provider::factory()->create(['company_name' => 'Delta']);
        Provider::factory()->create(['company_name' => 'Echo']);
        Provider::factory()->create(['company_name' => 'Foxtrot']);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'), ['per_page' => 5, 'page' => 2])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('providers.data', 1)
                ->where('providers.current_page', 2)
                ->where('providers.data.0.company_name', 'Foxtrot'));
    });

    test('each provider card carries boats, experiences, contacts and payment methods', function () {
        $type = BoatType::factory()->create([
            'name' => ['de' => 'Katamaran', 'en' => 'Catamaran', 'it' => 'Catamarano'],
        ]);
        $provider = Provider::factory()->create([
            'contact_person' => 'Lucia Marino',
            'email' => 'lucia@example.test',
            'phone' => '+39123456789',
            'accepted_payment_methods' => ['card', 'cash'],
        ]);
        $boat = Boat::factory()->for($provider)->create([
            'boat_type_id' => $type->id,
            'max_capacity' => 300,
            'online_seat_limit' => 40,
            'is_active' => true,
        ]);
        $later = BoatExperience::factory()->for($boat)->create([
            'sort_order' => 2,
            'default_departure_time' => '14:00:00',
            'default_return_time' => '18:00:00',
        ]);
        $earlier = BoatExperience::factory()->for($boat)->create([
            'sort_order' => 1,
            'default_departure_time' => '09:00:00',
            'default_return_time' => '16:30:00',
        ]);

        $this->actingAs(makeProviderAdmin(['locale' => 'en']))
            ->post(route('providers.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('providers.data.0.contact_person', 'Lucia Marino')
                ->where('providers.data.0.email', 'lucia@example.test')
                ->where('providers.data.0.phone', '+39123456789')
                ->where('providers.data.0.accepted_payment_methods', ['card', 'cash'])
                ->where('providers.data.0.boats_count', 1)
                ->where('providers.data.0.experiences_count', 2)
                ->where('providers.data.0.boats.0.id', $boat->id)
                ->where('providers.data.0.boats.0.boat_type', 'Catamaran')
                ->where('providers.data.0.boats.0.max_capacity', 300)
                ->where('providers.data.0.boats.0.online_seat_limit', 40)
                ->where('providers.data.0.boats.0.is_active', true)
                ->where('providers.data.0.boats.0.experiences.0.id', $earlier->id)
                ->where('providers.data.0.boats.0.experiences.0.default_departure_time', '09:00')
                ->where('providers.data.0.boats.0.experiences.0.default_return_time', '16:30')
                ->where('providers.data.0.boats.0.experiences.1.id', $later->id)
                ->where('providers.data.0.boats.0.experiences.1.default_departure_time', '14:00')
                ->where('providers.data.0.boats.0.experiences.1.default_return_time', '18:00'));
    });

    test('providers without scan access have an empty scan state', function () {
        Provider::factory()->create();

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('providers.data.0.scan_access', null));
    });

    test('admins who can edit receive the scan link and PIN', function () {
        makeProviderWithScanAccess('visible-token', '654321');

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('providers.data.0.scan_access.pin', '654321')
                ->where('providers.data.0.scan_access.scan_link', 'http://molofy.test/old/visible-token'));
    });

    test('users who can only view providers never receive the link or PIN', function () {
        makeProviderWithScanAccess();
        $viewer = makeUnprivilegedUser();
        $viewer->givePermissionTo('Providers View');

        $this->actingAs($viewer)
            ->post(route('providers.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('providers.data.0.scan_access.pin', null)
                ->where('providers.data.0.scan_access.scan_link', null));
    });

    test('credential secrets are never sent to the frontend', function () {
        $provider = makeProviderWithScanAccess();
        $storedPin = (string) DB::table('boat_provider_scan_access')
            ->where('provider_id', $provider->id)
            ->value('pin_encrypted');

        $response = $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'))
            ->assertOk();

        $payload = json_encode($response->viewData('page')['props']['providers']);

        expect($payload)
            ->not->toContain('pin_encrypted')
            ->not->toContain('scan_token')
            ->not->toContain($storedPin);
    });

    test('legacy access without a stored PIN returns no PIN', function () {
        $provider = makeProviderWithScanAccess();
        $provider->scanAccess()->update(['pin_encrypted' => null]);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('providers.data.0.scan_access.pin', null)
                ->where('providers.data.0.scan_access.scan_link', 'http://molofy.test/old/known-token'));
    });
});

describe('boat updates', function () {
    test('guests are redirected to login', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();

        $this->put(route('providers.boats.update', [$provider, $boat]), boatPayload($first, $second))
            ->assertRedirect(route('login'));

        expect($boat->refresh()->online_seat_limit)->toBe(10);
    });

    test('users without Boats Edit are forbidden and nothing changes', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();
        $user = makeUnprivilegedUser();
        $user->givePermissionTo(['Providers View', 'Providers Edit']);

        $this->actingAs($user)
            ->put(route('providers.boats.update', [$provider, $boat]), boatPayload($first, $second))
            ->assertForbidden();

        expect($boat->refresh()->online_seat_limit)->toBe(10);
    });

    test('platform admins update the online limit and experience schedules', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();

        $this->actingAs(makeProviderAdmin())
            ->put(route('providers.boats.update', [$provider, $boat]), boatPayload($first, $second))
            ->assertRedirect(route('providers.index'));

        $this->assertDatabaseHas('boats', [
            'id' => $boat->id,
            'online_seat_limit' => 15,
        ]);
        $this->assertDatabaseHas('boat_experiences', [
            'id' => $first->id,
            'default_departure_time' => '10:00',
            'default_return_time' => '14:00',
        ]);
        $this->assertDatabaseHas('boat_experiences', [
            'id' => $second->id,
            'default_departure_time' => '15:00',
            'default_return_time' => '18:00',
        ]);

        expect(providerToast())
            ->toMatchArray([
                'type' => 'success',
                'message' => __('Boat updated successfully.'),
            ]);
    });

    test('experience times may be cleared', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();
        $payload = boatPayload($first, $second);
        $payload['experiences'][0]['default_departure_time'] = null;
        $payload['experiences'][0]['default_return_time'] = null;

        $this->actingAs(makeProviderAdmin())
            ->put(route('providers.boats.update', [$provider, $boat]), $payload)
            ->assertRedirect(route('providers.index'));

        expect($first->refresh()->default_departure_time)->toBeNull()
            ->and($first->default_return_time)->toBeNull();
    });

    test('the online limit may equal the boat capacity', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();

        $this->actingAs(makeProviderAdmin())
            ->put(route('providers.boats.update', [$provider, $boat]), boatPayload($first, $second, ['online_seat_limit' => 20]))
            ->assertRedirect(route('providers.index'));

        expect($boat->refresh()->online_seat_limit)->toBe(20);
    });

    test('a missing online seat limit is rejected', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();
        $payload = boatPayload($first, $second);
        unset($payload['online_seat_limit']);

        $this->actingAs(makeProviderAdmin())
            ->from(route('providers.index'))
            ->put(route('providers.boats.update', [$provider, $boat]), $payload)
            ->assertRedirect(route('providers.index'))
            ->assertSessionHasErrors('online_seat_limit');

        expect($boat->refresh()->online_seat_limit)->toBe(10);
    });

    test('the online limit cannot exceed the boat capacity', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();

        $this->actingAs(makeProviderAdmin())
            ->from(route('providers.index'))
            ->put(route('providers.boats.update', [$provider, $boat]), boatPayload($first, $second, ['online_seat_limit' => 21]))
            ->assertRedirect(route('providers.index'))
            ->assertSessionHasErrors('online_seat_limit');

        expect($boat->refresh()->online_seat_limit)->toBe(10);
    });

    test('the return time must be after the departure time', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();
        $payload = boatPayload($first, $second);
        $payload['experiences'][0]['default_return_time'] = '09:00';

        $this->actingAs(makeProviderAdmin())
            ->from(route('providers.index'))
            ->put(route('providers.boats.update', [$provider, $boat]), $payload)
            ->assertRedirect(route('providers.index'))
            ->assertSessionHasErrors([
                'experiences.0.default_return_time' => __('The return time must be after the departure time.'),
            ]);

        expect(substr((string) $first->refresh()->default_return_time, 0, 5))->toBe('12:00');
    });

    test('experiences of another boat are rejected', function () {
        [$provider, $boat, $first, $second] = makeProviderBoat();
        $foreign = BoatExperience::factory()->create();
        $payload = boatPayload($first, $second);
        $payload['experiences'][1]['id'] = $foreign->id;

        $this->actingAs(makeProviderAdmin())
            ->from(route('providers.index'))
            ->put(route('providers.boats.update', [$provider, $boat]), $payload)
            ->assertRedirect(route('providers.index'))
            ->assertSessionHasErrors('experiences.1.id');

        expect(substr((string) $foreign->refresh()->default_departure_time, 0, 5))->toBe('09:00')
            ->and($boat->refresh()->online_seat_limit)->toBe(10);
    });

    test('a boat of another provider is not found', function () {
        [, $boat, $first, $second] = makeProviderBoat();
        $other = Provider::factory()->create();

        $this->actingAs(makeProviderAdmin())
            ->put(route('providers.boats.update', [$other, $boat]), boatPayload($first, $second))
            ->assertNotFound();

        expect($boat->refresh()->online_seat_limit)->toBe(10);
    });
});

describe('providers scan access regeneration', function () {
    afterEach(function (): void {
        Str::createRandomStringsNormally();
    });

    test('guests are redirected to login', function () {
        $provider = makeProviderWithScanAccess();

        $this->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('login'));

        expect($provider->scanAccess()->value('scan_link'))->toBe('http://molofy.test/old/known-token');
    });

    test('users without permission are forbidden and credentials stay unchanged', function () {
        Notification::fake();
        $provider = makeProviderWithScanAccess('old-token');

        $this->actingAs(makeUnprivilegedUser())
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertForbidden();

        expect($provider->scanAccess()->value('scan_link'))->toBe('http://molofy.test/old/old-token');
        Notification::assertNothingSent();
    });

    test('users who can view providers cannot regenerate scan access', function () {
        Notification::fake();
        $provider = makeProviderWithScanAccess('old-token');
        $viewer = makeUnprivilegedUser();
        $viewer->givePermissionTo('Providers View');

        $this->actingAs($viewer)
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertForbidden();

        expect($provider->scanAccess()->value('scan_link'))->toBe('http://molofy.test/old/old-token');
        Notification::assertNothingSent();
    });

    test('platform admins rotate credentials, email the provider and confirm delivery', function () {
        Notification::fake();
        $this->freezeTime();
        config(['molofy.provider_scan_path' => 'http://molofy.test/scan/providers']);
        Str::createRandomStringsUsing(fn (): string => 'AbC123');

        $provider = makeProviderWithScanAccess('old-token', '123456');
        $provider->update([
            'company_name' => 'Maddalena Sea Tours',
            'email' => 'operator@example.test',
            'contact_person' => 'Lucia Marino',
            'preferred_language' => 'it',
        ]);
        $admin = makeProviderAdmin();

        $this->actingAs($admin)
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('providers.index'));

        $access = $provider->scanAccess()->first();
        $storedPin = (string) DB::table('boat_provider_scan_access')
            ->where('provider_id', $provider->id)
            ->value('pin_encrypted');

        expect($access->scan_link)->toBe('http://molofy.test/scan/providers/mst-abc123')
            ->and($access->pin_encrypted)->toMatch('/^\d{6}$/')
            ->and($storedPin)->not->toBe($access->pin_encrypted)
            ->and($access->credential_version)->toBe(2)
            ->and($access->renewed_by)->toBe($admin->id)
            ->and($access->renewed_at?->format('Y-m-d H:i:s'))->toBe(now()->format('Y-m-d H:i:s'))
            ->and($access->is_active)->toBeTrue();

        expect(providerToast())
            ->toMatchArray([
                'type' => 'success',
                'message' => __('Scan link and PIN regenerated and emailed to the provider.'),
            ]);

        Notification::assertSentOnDemand(
            ProviderScanAccessNotification::class,
            fn (ProviderScanAccessNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === 'operator@example.test'
                && $notification->link === $access->scan_link
                && $notification->pin === $access->pin_encrypted
                && $notification->contactPerson === 'Lucia Marino'
                && $notification->locale === 'it',
        );
    });

    test('a failed email still keeps the new credentials and tells the admin to share them', function () {
        $provider = makeProviderWithScanAccess('old-token');
        $this->mock(MailFactory::class, function ($mock): void {
            $mock->shouldReceive('mailer')->andThrow(new RuntimeException('SMTP down'));
        });

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('providers.index'));

        $access = $provider->scanAccess()->first();

        expect($access->scan_link)->not->toBe('http://molofy.test/old/old-token')
            ->and($access->credential_version)->toBe(2)
            ->and($access->pin_encrypted)->toMatch('/^\d{6}$/');

        expect(providerToast())
            ->toMatchArray([
                'type' => 'success',
                'message' => __('Scan link and PIN regenerated, but the email could not be sent. Share them with the provider manually.'),
            ]);
    });

    test('the new link uses the configured scan path plus a unique operator key', function () {
        Notification::fake();
        config(['molofy.provider_scan_path' => 'http://molofy.test/scan/demo-scan-token-coast']);
        Str::createRandomStringsUsing(fn (): string => 'ZxY987');
        $provider = Provider::factory()->create(['company_name' => 'Maddalena Sea Tours']);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('providers.index'));

        expect($provider->scanAccess()->value('scan_link'))
            ->toBe('http://molofy.test/scan/demo-scan-token-coast/mst-zxy987');
    });

    test('a relative scan path is resolved against the app URL', function () {
        config(['molofy.provider_scan_path' => 'scan/providers', 'app.url' => 'http://molofy.test']);
        Str::createRandomStringsUsing(fn (): string => 'Qwe456');

        expect(app(ProviderScanAccessService::class)->buildScanLink('Abc Def'))
            ->toBe('http://molofy.test/scan/providers/ad-qwe456');
    });

    test('a company name without letters falls back to the op prefix', function () {
        Notification::fake();
        config(['molofy.provider_scan_path' => 'http://molofy.test/scan/providers']);
        Str::createRandomStringsUsing(fn (): string => 'Op0001');
        $provider = Provider::factory()->create(['company_name' => '!!!']);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('providers.index'));

        expect($provider->scanAccess()->value('scan_link'))
            ->toBe('http://molofy.test/scan/providers/op-op0001');
    });

    test('every operator receives a different link', function () {
        Notification::fake();
        $first = Provider::factory()->create(['company_name' => 'Same Name']);
        $second = Provider::factory()->create(['company_name' => 'Same Name']);
        $admin = makeProviderAdmin();

        $this->actingAs($admin)->post(route('providers.scan-access.regenerate', $first));
        $this->actingAs($admin)->post(route('providers.scan-access.regenerate', $second));

        expect($first->scanAccess()->value('scan_link'))->not->toBe($second->scanAccess()->value('scan_link'));
    });

    test('the PIN length follows the :dataset configuration', function (int $length) {
        Notification::fake();
        $provider = Provider::factory()->create();
        config(['molofy.provider_pin_length' => $length]);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('providers.index'));

        expect($provider->scanAccess()->first()->pin_encrypted)->toMatch('/^\d{'.$length.'}$/');
    })->with([
        'six digits' => [6],
        'eight digits' => [8],
    ]);

    test('regenerating issues access for providers that have none', function () {
        Notification::fake();
        $provider = Provider::factory()->create();

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('providers.index'));

        $access = $provider->scanAccess()->first();

        expect($access)->not->toBeNull()
            ->and($access->credential_version)->toBe(1)
            ->and($access->is_active)->toBeTrue();

        Notification::assertSentOnDemand(ProviderScanAccessNotification::class);
    });

    test('the credentials email escapes the contact person name', function () {
        Notification::fake();
        $provider = makeProviderWithScanAccess();
        $provider->update(['contact_person' => "O'Reilly <script>alert('xss')</script>"]);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.scan-access.regenerate', $provider))
            ->assertRedirect(route('providers.index'));

        Notification::assertSentOnDemand(
            ProviderScanAccessNotification::class,
            function (ProviderScanAccessNotification $notification, array $channels, object $notifiable): bool {
                $html = $notification->toMail($notifiable)->render();

                return str_contains($html, '&lt;script&gt;')
                    && ! str_contains($html, "<script>alert('xss')</script>");
            },
        );
    });

    test('scan access email is queued only when configured', function (bool $queue) {
        Queue::fake();
        Mail::fake();
        config(['molofy.queue_provider_scan_access' => $queue]);

        $this->actingAs(makeProviderAdmin())
            ->post(route('providers.scan-access.regenerate', makeProviderWithScanAccess()))
            ->assertRedirect(route('providers.index'));

        $queue
            ? Queue::assertPushed(SendQueuedNotifications::class)
            : Queue::assertNotPushed(SendQueuedNotifications::class);
    })->with([
        'sync' => [false],
        'queued' => [true],
    ]);
});

test('permission seeder assigns provider permissions to platform admin role', function () {
    $role = Role::query()->where('name', 'platform_admin')->first();

    expect($role)->not->toBeNull()
        ->and($role->hasPermissionTo('Providers View'))->toBeTrue()
        ->and($role->hasPermissionTo('Providers Edit'))->toBeTrue()
        ->and($role->hasPermissionTo('Boats Edit'))->toBeTrue()
        ->and($role->hasPermissionTo('Departures View'))->toBeTrue()
        ->and($role->hasPermissionTo('Operator Portal Access'))->toBeFalse();
});
