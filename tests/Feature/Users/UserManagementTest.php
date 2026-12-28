<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passkeys\Passkey;
use RuntimeException;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

/**
 * Create a verified platform admin with the platform_admin role.
 */
function makePlatformAdmin(array $attributes = []): User
{
    $user = User::factory()->create([
        'is_platform_admin' => true,
        'email_verified_at' => now(),
        ...$attributes,
    ]);

    $user->syncRoles(['platform_admin']);

    return $user;
}

describe('users index', function () {
    test('guests are redirected to login', function () {
        $this->get(route('users.index'))
            ->assertRedirect(route('login'));
    });

    test('users without permission are forbidden', function () {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('users.index'))
            ->assertForbidden();
    });

    test('platform admins can view the paginated list', function () {
        $admin = makePlatformAdmin();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Index')
                ->missing('users'));
    });

    test('platform admins can search users case-insensitively', function () {
        $admin = makePlatformAdmin([
            'first_name' => 'Keeper',
            'email' => 'keeper@example.com',
        ]);

        makePlatformAdmin([
            'first_name' => 'Molofy',
            'last_name' => 'Admin',
            'email' => 'molofy@example.com',
        ]);

        makePlatformAdmin([
            'first_name' => 'Other',
            'email' => 'other@example.com',
        ]);

        $this->actingAs($admin)
            ->post(route('users.filter'), ['search' => 'Molof'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.first_name', 'Molofy')
                ->where('users.data.0.email', 'molofy@example.com'));
    });

    test('platform admins can filter users by status', function () {
        $admin = makePlatformAdmin([
            'email' => 'active-admin@example.com',
            'is_active' => true,
        ]);

        makePlatformAdmin([
            'email' => 'inactive@example.com',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('users.filter'), ['status' => '0'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.email', 'inactive@example.com')
                ->where('users.data.0.is_active', false));

        $this->actingAs($admin)
            ->post(route('users.filter'), ['status' => '1'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.email', 'active-admin@example.com')
                ->where('users.data.0.is_active', true));
    });

    test('platform admins can sort users by first name', function () {
        $admin = makePlatformAdmin(['first_name' => 'Bravo']);

        makePlatformAdmin(['first_name' => 'Alpha']);
        makePlatformAdmin(['first_name' => 'Charlie']);

        $this->actingAs($admin)
            ->post(route('users.filter'), ['sort_by' => 'first_name', 'sort_order' => 'asc'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.first_name', 'Alpha')
                ->where('users.data.1.first_name', 'Bravo')
                ->where('users.data.2.first_name', 'Charlie'));
    });

    test('filter excludes non-platform-admin users', function () {
        $admin = makePlatformAdmin(['email' => 'admin@example.com']);
        User::factory()->create([
            'is_platform_admin' => false,
            'email' => 'customer@example.com',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('users.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.email', 'admin@example.com'));
    });

    test('filter rejects invalid list filters', function (array $payload, string $error) {
        $this->actingAs(makePlatformAdmin())
            ->from(route('users.index'))
            ->post(route('users.filter'), $payload)
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors($error);
    })->with([
        'unknown status' => [['status' => 'abc'], 'status'],
        'unknown sort column' => [['sort_by' => 'non_existent_column'], 'sort_by'],
        'unknown sort order' => [['sort_order' => 'sideways'], 'sort_order'],
        'search over 100 characters' => [['search' => str_repeat('a', 101)], 'search'],
        'page size below the minimum' => [['per_page' => 1], 'per_page'],
        'page size above the maximum' => [['per_page' => 100], 'per_page'],
    ]);

    test('platform admins can search users by phone', function () {
        $admin = makePlatformAdmin(['phone' => '+49111111111']);
        makePlatformAdmin([
            'email' => 'phone-match@example.com',
            'phone' => '+49987654321',
        ]);

        $this->actingAs($admin)
            ->post(route('users.filter'), ['search' => '987654'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.email', 'phone-match@example.com'));
    });
});

describe('users create', function () {
    test('platform admins can visit the create page', function () {
        $admin = makePlatformAdmin();

        $this->actingAs($admin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Create'));
    });

    test('users without permission cannot create a user', function () {
        Notification::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('users.store'), [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'email' => 'ada@example.com',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'email' => 'ada@example.com',
        ]);

        Notification::assertNothingSent();
    });

    test('platform admins can create a user and send a password reset email', function () {
        Notification::fake();

        $admin = makePlatformAdmin();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'email' => 'ada@example.com',
                'phone' => '+49123456789',
                'is_active' => true,
            ])
            ->assertRedirect(route('users.index'));

        $created = User::query()->where('email', 'ada@example.com')->first();

        expect($created)->not->toBeNull()
            ->and($created->first_name)->toBe('Ada')
            ->and($created->last_name)->toBe('Lovelace')
            ->and($created->phone)->toBe('+49123456789')
            ->and($created->is_active)->toBeTrue()
            ->and($created->is_platform_admin)->toBeTrue()
            ->and($created->hasRole('platform_admin'))->toBeTrue()
            ->and($created->email_verified_at)->not->toBeNull();

        Notification::assertSentTo($created, ResetPassword::class);
    });

    test('creating a user requires first name, last name and email', function () {
        Notification::fake();

        $admin = makePlatformAdmin();

        $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'first_name' => '',
                'last_name' => '',
                'email' => '',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['first_name', 'last_name', 'email']);

        Notification::assertNothingSent();
    });

    test('creating a user rejects a duplicate email', function () {
        Notification::fake();

        $admin = makePlatformAdmin([
            'email' => 'taken@example.com',
        ]);

        $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'email' => 'TAKEN@EXAMPLE.COM',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['email']);

        Notification::assertNothingSent();
    });
});

describe('users edit', function () {
    test('platform admins can visit the edit page with user props', function () {
        $admin = makePlatformAdmin();
        $user = makePlatformAdmin([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+49123456789',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Edit')
                ->where('user.id', $user->id)
                ->where('user.first_name', 'Ada')
                ->where('user.last_name', 'Lovelace')
                ->where('user.email', 'ada@example.com')
                ->where('user.phone', '+49123456789')
                ->where('user.is_active', true)
                ->has('user.roles'));
    });

    test('platform admins can update a user', function () {
        Notification::fake();

        $admin = makePlatformAdmin();
        $user = makePlatformAdmin([
            'first_name' => 'Old',
            'last_name' => 'Name',
            'email' => 'old@example.com',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'first_name' => 'New',
                'last_name' => 'Name',
                'email' => 'new@example.com',
                'phone' => null,
                'is_active' => false,
            ])
            ->assertRedirect(route('users.index'));

        $user->refresh();

        expect($user->first_name)->toBe('New')
            ->and($user->email)->toBe('new@example.com')
            ->and($user->phone)->toBeNull()
            ->and($user->is_active)->toBeFalse()
            ->and($user->email_verified_at)->toBeNull()
            ->and($user->hasRole('platform_admin'))->toBeTrue();

        Notification::assertSentTo($user, VerifyEmail::class);
    });

    test('deactivating a user revokes sessions, passkeys, and the remember token', function () {
        $admin = makePlatformAdmin();
        $user = makePlatformAdmin([
            'email' => 'revoke@example.com',
            'is_active' => true,
        ]);

        DB::table('sessions')->insert([
            'id' => 'inactive-user-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $passkey = new Passkey;
        $passkey->forceFill([
            'user_id' => $user->id,
            'name' => 'Laptop',
            'credential_id' => Str::random(32),
            'credential' => ['type' => 'public-key'],
        ])->save();

        $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'is_active' => false,
            ])
            ->assertRedirect(route('users.index'));

        $user->refresh();

        expect($user->is_active)->toBeFalse()
            ->and($user->remember_token)->toBeNull();

        $this->assertDatabaseMissing('sessions', [
            'id' => 'inactive-user-session',
        ]);
        $this->assertDatabaseMissing('passkeys', [
            'user_id' => $user->id,
        ]);
    });

    test('platform admins cannot deactivate themselves', function () {
        $admin = makePlatformAdmin([
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('users.update', $admin), [
                'first_name' => $admin->first_name,
                'last_name' => $admin->last_name,
                'email' => $admin->email,
                'is_active' => false,
            ])
            ->assertForbidden();

        expect($admin->refresh()->is_active)->toBeTrue();
    });

    test('non-platform-admin users cannot be edited or deleted via user management', function () {
        $admin = makePlatformAdmin();
        $customer = User::factory()->create([
            'is_platform_admin' => false,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('users.edit', $customer))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('users.update', $customer), [
                'first_name' => 'Customer',
                'last_name' => 'User',
                'email' => $customer->email,
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete(route('users.destroy', $customer))
            ->assertNotFound();
    });

    test('a failed verification email rolls back the user email change', function () {
        $admin = makePlatformAdmin();
        $user = makePlatformAdmin([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
        ]);
        $verifiedAt = $user->email_verified_at;

        mock(Dispatcher::class, function ($mock): void {
            $mock->shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));
        });

        $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'email' => 'ada.updated@example.com',
                'is_active' => true,
            ])
            ->assertServerError();

        $user->refresh();

        expect($user->email)->toBe('ada@example.com')
            ->and($user->email_verified_at?->eq($verifiedAt))->toBeTrue();
    });

    test('updating a user keeps email verification when the email is unchanged', function () {
        $admin = makePlatformAdmin();
        $user = makePlatformAdmin([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
        ]);

        $verifiedAt = $user->email_verified_at;

        $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'first_name' => 'Augusta',
                'last_name' => 'Lovelace',
                'email' => 'ada@example.com',
                'is_active' => true,
            ])
            ->assertRedirect(route('users.index'));

        expect($user->refresh()->email_verified_at?->eq($verifiedAt))->toBeTrue();
    });

    test('updating a user rejects another user\'s email', function () {
        $admin = makePlatformAdmin();
        makePlatformAdmin([
            'email' => 'taken@example.com',
        ]);
        $user = makePlatformAdmin([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
        ]);

        $this->actingAs($admin)
            ->from(route('users.edit', $user))
            ->put(route('users.update', $user), [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'email' => 'TAKEN@EXAMPLE.COM',
                'is_active' => true,
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasErrors(['email']);

        expect($user->refresh()->email)->toBe('ada@example.com');
    });

    test('users without permission cannot update a user', function () {
        $actor = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user = makePlatformAdmin([
            'email' => 'target@example.com',
            'first_name' => 'Target',
        ]);

        $this->actingAs($actor)
            ->put(route('users.update', $user), [
                'first_name' => 'Changed',
                'last_name' => 'User',
                'email' => 'changed@example.com',
            ])
            ->assertForbidden();

        expect($user->refresh()->first_name)->toBe('Target');
    });
});

describe('users destroy', function () {
    test('platform admins can delete another user', function () {
        $admin = makePlatformAdmin();
        $user = makePlatformAdmin([
            'email' => 'delete-me@example.com',
        ]);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    });

    test('platform admins cannot delete themselves', function () {
        $admin = makePlatformAdmin();

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
        ]);
    });
});

test('permission seeder assigns user permissions to platform admin role', function () {
    $role = Role::query()->where('name', 'platform_admin')->first();

    expect($role)->not->toBeNull()
        ->and($role->hasPermissionTo('Users View'))->toBeTrue()
        ->and($role->hasPermissionTo('Users Create'))->toBeTrue()
        ->and($role->hasPermissionTo('Users Edit'))->toBeTrue();
});
