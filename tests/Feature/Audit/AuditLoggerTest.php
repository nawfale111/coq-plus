<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit\AuditDataSanitizer;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use InvalidArgumentException;

test('audit events can be recorded with actor auditable and request context', function () {
    $actor = User::factory()->admin()->create();
    $target = User::factory()->commercial()->create();
    $request = Request::create('/admin/users', 'PATCH', [], [], [], [
        'REMOTE_ADDR' => '203.0.113.10',
        'HTTP_USER_AGENT' => 'Audit Test Agent',
    ]);

    $auditLog = app(AuditLogger::class)->record(
        event: 'internal_user.role_changed',
        actor: $actor,
        auditable: $target,
        beforeData: ['role' => UserRole::COMMERCIAL, 'name' => 'Before'],
        afterData: ['role' => UserRole::ADMIN, 'name' => 'After'],
        metadata: ['reason' => 'test'],
        request: $request,
    );

    expect($auditLog->exists)->toBeTrue()
        ->and($auditLog->actor->is($actor))->toBeTrue()
        ->and($auditLog->auditable->is($target))->toBeTrue()
        ->and($auditLog->event)->toBe('internal_user.role_changed')
        ->and($auditLog->before_data)->toMatchArray(['role' => 'COMMERCIAL', 'name' => 'Before'])
        ->and($auditLog->after_data)->toMatchArray(['role' => 'ADMIN', 'name' => 'After'])
        ->and($auditLog->metadata)->toMatchArray(['reason' => 'test'])
        ->and($auditLog->ip_address)->toBe('203.0.113.10')
        ->and($auditLog->user_agent)->toBe('Audit Test Agent');
});

test('audit logger supports system events without an actor', function () {
    $auditLog = app(AuditLogger::class)->record(
        event: 'system.checked',
        metadata: ['safe' => true],
    );

    expect($auditLog->actor_user_id)->toBeNull()
        ->and($auditLog->auditable_type)->toBeNull()
        ->and($auditLog->auditable_id)->toBeNull()
        ->and($auditLog->metadata)->toMatchArray(['safe' => true]);
});

test('audit data sanitization redacts sensitive values recursively', function () {
    $sanitized = app(AuditDataSanitizer::class)->sanitize([
        'name' => 'Safe User',
        'password' => 'plain-secret',
        'password_confirmation' => 'plain-secret',
        'remember_token' => 'remember-secret',
        'two_factor_secret' => '2fa-secret',
        'two_factor_recovery_codes' => ['code-1'],
        'passkey_credential' => ['id' => 'credential-id'],
        'nested' => [
            'api_key' => 'api-secret',
            'safe' => 'visible',
        ],
    ]);

    expect($sanitized)->toMatchArray([
        'name' => 'Safe User',
        'password' => AuditDataSanitizer::REDACTED,
        'password_confirmation' => AuditDataSanitizer::REDACTED,
        'remember_token' => AuditDataSanitizer::REDACTED,
        'two_factor_secret' => AuditDataSanitizer::REDACTED,
        'two_factor_recovery_codes' => AuditDataSanitizer::REDACTED,
        'passkey_credential' => AuditDataSanitizer::REDACTED,
        'nested' => [
            'api_key' => AuditDataSanitizer::REDACTED,
            'safe' => 'visible',
        ],
    ]);
});

test('audit records are append oriented by application convention', function () {
    $auditLog = app(AuditLogger::class)->record(
        event: 'system.checked',
        metadata: ['safe' => true],
    );

    $updateResult = $auditLog->update(['event' => 'system.changed']);
    $deleteResult = $auditLog->delete();

    expect($updateResult)->toBeFalse()
        ->and($deleteResult)->toBeFalse()
        ->and($auditLog->refresh()->event)->toBe('system.checked')
        ->and(AuditLog::query()->count())->toBe(1);
});

test('audit events must not be blank', function () {
    expect(fn () => app(AuditLogger::class)->record(event: '   '))
        ->toThrow(InvalidArgumentException::class);
});
