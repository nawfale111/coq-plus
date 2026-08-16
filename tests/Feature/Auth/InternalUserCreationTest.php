<?php

use App\Actions\Users\CreateInternalUser;
use App\Enums\UserRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

test('internal user creation requires an explicit valid role and creates an active user', function () {
    $user = app(CreateInternalUser::class)->create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => UserRole::ADMIN->value,
    ]);

    expect($user->role)->toBe(UserRole::ADMIN)
        ->and($user->isActive())->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

test('internal user creation rejects arbitrary role strings', function () {
    expect(fn () => app(CreateInternalUser::class)->create([
        'name' => 'Invalid Role User',
        'email' => 'invalid-internal-role@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'MANAGER',
    ]))->toThrow(ValidationException::class);

    $this->assertDatabaseMissing('users', [
        'email' => 'invalid-internal-role@example.com',
    ]);
});
