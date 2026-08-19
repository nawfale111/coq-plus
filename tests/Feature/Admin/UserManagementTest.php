<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guest cannot access admin user management', function () {
    $target = User::factory()->commercial()->create();

    $this->get(route('admin.users.index'))
        ->assertRedirect(route('login'));
    $this->post(route('admin.users.store'), validUserPayload())
        ->assertRedirect(route('login'));
    $this->patch(route('admin.users.update', $target), updateUserPayload())
        ->assertRedirect(route('login'));
    $this->post(route('admin.users.deactivate', $target))
        ->assertRedirect(route('login'));
    $this->post(route('admin.users.reactivate', $target))
        ->assertRedirect(route('login'));
});

test('commercial users cannot access admin user management', function () {
    $commercial = User::factory()->commercial()->create();
    $target = User::factory()->commercial()->create();

    $this->actingAs($commercial)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($commercial)->post(route('admin.users.store'), validUserPayload())->assertForbidden();
    $this->actingAs($commercial)->patch(route('admin.users.update', $target), updateUserPayload())->assertForbidden();
    $this->actingAs($commercial)->post(route('admin.users.deactivate', $target))->assertForbidden();
    $this->actingAs($commercial)->post(route('admin.users.reactivate', $target))->assertForbidden();
});

test('users without a role cannot access admin user management', function () {
    $user = User::factory()->create();
    $target = User::factory()->commercial()->create();

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.users.store'), validUserPayload())->assertForbidden();
    $this->actingAs($user)->patch(route('admin.users.update', $target), updateUserPayload())->assertForbidden();
    $this->actingAs($user)->post(route('admin.users.deactivate', $target))->assertForbidden();
    $this->actingAs($user)->post(route('admin.users.reactivate', $target))->assertForbidden();
});

test('inactive admins cannot continue using admin user management', function () {
    $admin = User::factory()->admin()->inactive()->create();

    $response = $this
        ->actingAs($admin)
        ->withSession(['retained' => 'value'])
        ->get(route('admin.users.index'));

    $response
        ->assertRedirect(route('login'))
        ->assertSessionMissing('retained');

    $this->assertGuest();
});

test('user id manipulation cannot bypass admin-only user management authorization', function () {
    $commercial = User::factory()->commercial()->create();
    $target = User::factory()->admin()->create([
        'name' => 'Target Admin',
        'email' => 'target-admin@example.com',
    ]);
    $password = $target->password;

    $this->actingAs($commercial)
        ->patch(route('admin.users.update', $target), updateUserPayload([
            'name' => 'Changed Name',
            'email' => 'changed-admin@example.com',
            'role' => UserRole::COMMERCIAL->value,
        ]))
        ->assertForbidden();

    $this->actingAs($commercial)
        ->post(route('admin.users.deactivate', $target))
        ->assertForbidden();

    $this->actingAs($commercial)
        ->post(route('admin.users.reactivate', $target))
        ->assertForbidden();

    $target->refresh();

    expect($target->name)->toBe('Target Admin')
        ->and($target->email)->toBe('target-admin@example.com')
        ->and($target->role)->toBe(UserRole::ADMIN)
        ->and($target->isActive())->toBeTrue()
        ->and($target->password)->toBe($password);
});

test('admin can list users without exposing sensitive account data', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin User']);
    $commercial = User::factory()->commercial()->inactive()->create(['name' => 'Commercial User']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users', 2)
            ->where('users.0.id', $admin->id)
            ->where('users.0.name', 'Admin User')
            ->where('users.0.email', $admin->email)
            ->where('users.0.role', UserRole::ADMIN->value)
            ->where('users.0.is_active', true)
            ->where('users.1.id', $commercial->id)
            ->where('users.1.role', UserRole::COMMERCIAL->value)
            ->where('users.1.is_active', false)
            ->missing('users.0.password')
            ->missing('users.0.two_factor_secret')
            ->missing('users.0.two_factor_recovery_codes')
            ->missing('users.0.remember_token')
            ->missing('users.0.passkeys')
            ->missing('users.0.credential')
        );
});

test('admin can create a commercial user', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.store'), validUserPayload([
        'email' => 'commercial@example.com',
        'is_active' => false,
        'role' => UserRole::COMMERCIAL->value,
    ]));

    $response->assertRedirect(route('admin.users.index'));

    $user = User::query()->where('email', 'commercial@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::COMMERCIAL)
        ->and($user->isActive())->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeTrue();

    $auditLog = AuditLog::query()
        ->where('event', 'internal_user.created')
        ->where('actor_user_id', $admin->id)
        ->where('auditable_type', $user->getMorphClass())
        ->where('auditable_id', $user->id)
        ->firstOrFail();

    expect($auditLog->after_data)->toMatchArray([
        'email' => 'commercial@example.com',
        'role' => UserRole::COMMERCIAL->value,
        'is_active' => true,
    ])->not->toHaveKey('password');
});

test('admin can create an admin user', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.store'), validUserPayload([
        'email' => 'second-admin@example.com',
        'role' => UserRole::ADMIN->value,
    ]));

    $response->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'second-admin@example.com')->firstOrFail();

    expect($created->role)->toBe(UserRole::ADMIN)
        ->and($created->isActive())->toBeTrue();
});

test('admin user creation requires an explicit valid role', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), collect(validUserPayload())->except('role')->all())
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), validUserPayload(['role' => 'MANAGER']))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('role');
});

test('admin user creation rejects duplicate email and requires password confirmation', function () {
    $admin = User::factory()->admin()->create();
    $existing = User::factory()->commercial()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), validUserPayload(['email' => $existing->email]))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('email');

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), collect(validUserPayload())->except('password_confirmation')->all())
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('password');
});

test('admin can update another users name email and role', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->commercial()->create();
    $password = $user->password;
    $originalEmail = $user->email;

    $response = $this->actingAs($admin)->patch(route('admin.users.update', $user), updateUserPayload([
        'name' => 'Updated User',
        'email' => 'updated@example.com',
        'is_active' => false,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
        'role' => UserRole::ADMIN->value,
    ]));

    $response->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect($user->name)->toBe('Updated User')
        ->and($user->email)->toBe('updated@example.com')
        ->and($user->role)->toBe(UserRole::ADMIN)
        ->and($user->isActive())->toBeTrue()
        ->and($user->password)->toBe($password);

    $auditLog = AuditLog::query()
        ->where('event', 'internal_user.role_changed')
        ->where('actor_user_id', $admin->id)
        ->where('auditable_id', $user->id)
        ->firstOrFail();

    expect($auditLog->before_data)->toMatchArray([
        'email' => $originalEmail,
        'role' => UserRole::COMMERCIAL->value,
    ])->not->toHaveKey('password')
        ->and($auditLog->after_data)->toMatchArray([
            'email' => 'updated@example.com',
            'role' => UserRole::ADMIN->value,
        ])->not->toHaveKey('password');
});

test('admin user update rejects invalid role and duplicate email', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->commercial()->create();
    $existing = User::factory()->commercial()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->patch(route('admin.users.update', $target), updateUserPayload(['role' => 'MANAGER']))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->patch(route('admin.users.update', $target), updateUserPayload(['email' => $existing->email]))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('email');
});

test('admin can deactivate another user without deleting them', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->commercial()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.deactivate', $user));

    $response->assertRedirect(route('admin.users.index'));

    expect($user->refresh()->isActive())->toBeFalse()
        ->and($user->fresh())->not->toBeNull();

    $auditLog = AuditLog::query()
        ->where('event', 'internal_user.deactivated')
        ->where('actor_user_id', $admin->id)
        ->where('auditable_id', $user->id)
        ->firstOrFail();

    expect($auditLog->before_data)->toMatchArray(['is_active' => true])
        ->and($auditLog->after_data)->toMatchArray(['is_active' => false]);

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('admin cannot deactivate themselves', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.deactivate', $admin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('user');

    expect($admin->refresh()->isActive())->toBeTrue();
});

test('admin can reactivate another user', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->commercial()->inactive()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.reactivate', $user));

    $response->assertRedirect(route('admin.users.index'));
    expect($user->refresh()->isActive())->toBeTrue();

    $auditLog = AuditLog::query()
        ->where('event', 'internal_user.reactivated')
        ->where('actor_user_id', $admin->id)
        ->where('auditable_id', $user->id)
        ->firstOrFail();

    expect($auditLog->before_data)->toMatchArray(['is_active' => false])
        ->and($auditLog->after_data)->toMatchArray(['is_active' => true]);

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('admin cannot remove their own admin role through user update', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->patch(route('admin.users.update', $admin), updateUserPayload([
            'name' => 'Still Admin',
            'email' => 'still-admin@example.com',
            'role' => UserRole::COMMERCIAL->value,
        ]))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('role');

    $admin->refresh();

    expect($admin->name)->toBe($admin->getOriginal('name'))
        ->and($admin->email)->not->toBe('still-admin@example.com')
        ->and($admin->role)->toBe(UserRole::ADMIN);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
test('a commercial created through user administration becomes selectable as a standard client owner', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), validUserPayload([
            'name' => 'Nouveau Commercial',
            'email' => 'nouveau.commercial@example.com',
            'role' => UserRole::COMMERCIAL->value,
        ]))
        ->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'nouveau.commercial@example.com')->firstOrFail();

    // The operational reason this screen exists: a freshly created commercial
    // must immediately be assignable as a standard client owner.
    $this->actingAs($admin)
        ->get(route('standard-clients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('isAdmin', true)
            ->has('commercials', 1)
            ->where('commercials.0.id', $created->id)
            ->where('commercials.0.name', 'Nouveau Commercial')
        );

    $this->actingAs($admin)
        ->post(route('standard-clients.store'), [
            'name' => 'Client du nouveau commercial',
            'commercial_id' => $created->id,
        ])
        ->assertRedirect(route('standard-clients.index'));

    $this->assertDatabaseHas('standard_clients', [
        'name' => 'Client du nouveau commercial',
        'commercial_id' => $created->id,
    ]);
});

test('an admin created through user administration is never offered as a standard client owner', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), validUserPayload([
            'email' => 'second.admin@example.com',
            'role' => UserRole::ADMIN->value,
        ]))
        ->assertRedirect(route('admin.users.index'));

    $secondAdmin = User::query()->where('email', 'second.admin@example.com')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('standard-clients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('commercials', 0));

    $this->actingAs($admin)
        ->post(route('standard-clients.store'), [
            'name' => 'Client interdit',
            'commercial_id' => $secondAdmin->id,
        ])
        ->assertSessionHasErrors('commercial_id');

    $this->assertDatabaseMissing('standard_clients', ['name' => 'Client interdit']);
});

function validUserPayload(array $overrides = []): array
{
    return [
        'name' => 'Managed User',
        'email' => 'managed-user@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => UserRole::COMMERCIAL->value,
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function updateUserPayload(array $overrides = []): array
{
    return [
        'name' => 'Managed User',
        'email' => 'managed-user@example.com',
        'role' => UserRole::COMMERCIAL->value,
        ...$overrides,
    ];
}
