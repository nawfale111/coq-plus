<?php

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Passkeys\Passkeys;

beforeEach(function () {
    $this->withoutVite();
});

test('web responses include baseline security headers', function () {
    $this->get(route('home'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
});

test('user serialization hides authentication secrets', function () {
    $user = User::factory()->withTwoFactor()->create([
        'remember_token' => 'remember-token',
    ]);

    $serialized = $user->fresh()->toArray();

    expect($serialized)->not->toHaveKeys([
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ]);
});

test('passkey login authorization rejects inactive users', function () {
    $activeUser = User::factory()->create();
    $inactiveUser = User::factory()->inactive()->create();

    $activePasskey = $activeUser->passkeys()->create([
        'name' => 'Active Passkey',
        'credential_id' => 'active-passkey',
        'credential' => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
    ]);

    $inactivePasskey = $inactiveUser->passkeys()->create([
        'name' => 'Inactive Passkey',
        'credential_id' => 'inactive-passkey',
        'credential' => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
    ]);

    $request = Request::create('/passkeys/login', 'POST');

    expect(Passkeys::allowsLogin($request, $activePasskey))->toBeTrue()
        ->and(Passkeys::allowsLogin($request, $inactivePasskey))->toBeFalse();
});
