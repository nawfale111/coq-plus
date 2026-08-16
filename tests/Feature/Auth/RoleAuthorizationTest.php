<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

test('unauthenticated users cannot access protected authenticated functionality', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('active admin users pass the admin authorization rule', function () {
    $user = User::factory()->admin()->create();

    expect($user->isActive())->toBeTrue()
        ->and(Gate::forUser($user)->allows('admin-only'))->toBeTrue();
});

test('active commercial users fail the admin authorization rule', function () {
    $user = User::factory()->commercial()->create();

    expect($user->isActive())->toBeTrue()
        ->and(Gate::forUser($user)->allows('admin-only'))->toBeFalse();
});

test('users without a role fail the admin authorization rule', function () {
    $user = User::factory()->create();

    expect($user->role)->toBeNull()
        ->and(Gate::forUser($user)->allows('admin-only'))->toBeFalse();
});

test('user role is cast to the user role enum', function () {
    $user = User::factory()->commercial()->create();

    expect($user->refresh()->role)->toBe(UserRole::COMMERCIAL)
        ->and($user->isCommercial())->toBeTrue()
        ->and($user->isAdmin())->toBeFalse();
});

test('user factory role states assign explicit roles', function () {
    $admin = User::factory()->admin()->create();
    $commercial = User::factory()->commercial()->create();

    expect($admin->role)->toBe(UserRole::ADMIN)
        ->and($commercial->role)->toBe(UserRole::COMMERCIAL);
});

test('user factory activation states assign explicit activation values', function () {
    $active = User::factory()->active()->create();
    $inactive = User::factory()->inactive()->create();

    expect($active->is_active)->toBeTrue()
        ->and($active->isActive())->toBeTrue()
        ->and($inactive->is_active)->toBeFalse()
        ->and($inactive->isActive())->toBeFalse();
});

test('invalid user role values are rejected by database integrity', function () {
    expect(fn () => DB::table('users')->insert([
        'name' => 'Invalid Role',
        'email' => 'invalid-role@example.com',
        'email_verified_at' => now(),
        'password' => 'password',
        'role' => 'MANAGER',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
