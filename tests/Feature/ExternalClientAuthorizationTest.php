<?php

use App\Models\AuditLog;
use App\Models\ExternalClient;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected away from every external client route', function () {
    $externalClient = ExternalClient::factory()->create();
    $archived = ExternalClient::factory()->archived()->create();

    $this->get(route('external-clients.index'))->assertRedirect(route('login'));
    $this->post(route('external-clients.store'), ['name' => 'Client externe'])->assertRedirect(route('login'));
    $this->patch(route('external-clients.update', $externalClient), ['name' => 'X'])->assertRedirect(route('login'));
    $this->post(route('external-clients.archive', $externalClient))->assertRedirect(route('login'));
    $this->post(route('external-clients.restore', $archived))->assertRedirect(route('login'));
});

test('inactive users lose access to external clients', function () {
    $inactiveAdmin = User::factory()->admin()->inactive()->create();
    $externalClient = ExternalClient::factory()->create(['name' => 'Client externe']);

    $this->actingAs($inactiveAdmin)
        ->get(route('external-clients.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($inactiveAdmin)
        ->patch(route('external-clients.update', $externalClient), ['name' => 'Renommé'])
        ->assertRedirect(route('login'));

    expect($externalClient->fresh()->name)->toBe('Client externe');
});

test('users without a role cannot reach external clients', function () {
    $user = User::factory()->create();
    $externalClient = ExternalClient::factory()->create();
    $archived = ExternalClient::factory()->archived()->create();

    $this->actingAs($user)->get(route('external-clients.index'))->assertForbidden();
    $this->actingAs($user)->post(route('external-clients.store'), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->patch(route('external-clients.update', $externalClient), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->post(route('external-clients.archive', $externalClient))->assertForbidden();
    $this->actingAs($user)->post(route('external-clients.restore', $archived))->assertForbidden();
});

test('an admin can perform every external client mutation', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('external-clients.store'), ['name' => 'Client externe'])
        ->assertRedirect(route('external-clients.index'));

    $externalClient = ExternalClient::query()->where('name', 'Client externe')->firstOrFail();

    $this->actingAs($admin)
        ->patch(route('external-clients.update', $externalClient), ['name' => 'Client externe v2'])
        ->assertRedirect(route('external-clients.index'));

    $this->actingAs($admin)
        ->post(route('external-clients.archive', $externalClient))
        ->assertRedirect(route('external-clients.index'));

    expect($externalClient->fresh()->deleted_at)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('external-clients.restore', $externalClient->id))
        ->assertRedirect(route('external-clients.index'));

    expect($externalClient->fresh()->deleted_at)->toBeNull()
        ->and($externalClient->fresh()->name)->toBe('Client externe v2');
});

test('a commercial cannot mutate external clients through any endpoint', function () {
    $commercial = User::factory()->commercial()->create();
    $externalClient = ExternalClient::factory()->create(['name' => 'Client externe']);
    $archived = ExternalClient::factory()->archived()->create(['name' => 'Archivé externe']);

    $this->actingAs($commercial)
        ->post(route('external-clients.store'), ['name' => 'Interdit'])
        ->assertForbidden();

    $this->actingAs($commercial)
        ->patch(route('external-clients.update', $externalClient), ['name' => 'Interdit'])
        ->assertForbidden();

    $this->actingAs($commercial)
        ->post(route('external-clients.archive', $externalClient))
        ->assertForbidden();

    $this->actingAs($commercial)
        ->post(route('external-clients.restore', $archived))
        ->assertForbidden();

    // A commercial submitting the mutation directly must change nothing at all.
    expect(ExternalClient::query()->where('name', 'Interdit')->exists())->toBeFalse()
        ->and($externalClient->fresh()->name)->toBe('Client externe')
        ->and($externalClient->fresh()->deleted_at)->toBeNull()
        ->and($archived->fresh()->deleted_at)->not->toBeNull();
});

test('a commercial attempting to restore a current external client is still forbidden', function () {
    $commercial = User::factory()->commercial()->create();
    $externalClient = ExternalClient::factory()->create();

    $this->actingAs($commercial)
        ->post(route('external-clients.restore', $externalClient->id))
        ->assertForbidden();

    expect($externalClient->fresh()->deleted_at)->toBeNull();
});

test('a commercial is forbidden on archived targets exactly as on current ones', function () {
    $commercial = User::factory()->commercial()->create();
    $current = ExternalClient::factory()->create(['name' => 'Externe courant']);
    $archived = ExternalClient::factory()->archived()->create(['name' => 'Externe archivé']);

    // Lifecycle state must never be disclosed through a differing status code:
    // an unauthorized actor gets 403 whether the target is current or archived.
    $this->actingAs($commercial)->patch(route('external-clients.update', $current), ['name' => 'X'])->assertForbidden();
    $this->actingAs($commercial)->patch(route('external-clients.update', $archived->id), ['name' => 'X'])->assertForbidden();
    $this->actingAs($commercial)->post(route('external-clients.archive', $current))->assertForbidden();
    $this->actingAs($commercial)->post(route('external-clients.archive', $archived->id))->assertForbidden();
    $this->actingAs($commercial)->post(route('external-clients.restore', $current->id))->assertForbidden();
    $this->actingAs($commercial)->post(route('external-clients.restore', $archived->id))->assertForbidden();

    expect($current->fresh()->name)->toBe('Externe courant')
        ->and($current->fresh()->deleted_at)->toBeNull()
        ->and(ExternalClient::withTrashed()->find($archived->id)->name)->toBe('Externe archivé')
        ->and(ExternalClient::withTrashed()->find($archived->id)->deleted_at)->not->toBeNull();
});

test('a null role user is forbidden on archived targets exactly as on current ones', function () {
    $user = User::factory()->create();
    $current = ExternalClient::factory()->create();
    $archived = ExternalClient::factory()->archived()->create();

    $this->actingAs($user)->patch(route('external-clients.update', $current), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->patch(route('external-clients.update', $archived->id), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->post(route('external-clients.archive', $current))->assertForbidden();
    $this->actingAs($user)->post(route('external-clients.archive', $archived->id))->assertForbidden();
    $this->actingAs($user)->post(route('external-clients.restore', $current->id))->assertForbidden();
    $this->actingAs($user)->post(route('external-clients.restore', $archived->id))->assertForbidden();
});

test('an admin cannot update an archived external client', function () {
    $admin = User::factory()->admin()->create();
    $archived = ExternalClient::factory()->archived()->create(['name' => 'Externe archivé']);
    $originalUpdatedAt = $archived->updated_at;

    $this->travel(1)->minute();

    $this->actingAs($admin)
        ->patch(route('external-clients.update', $archived->id), ['name' => 'Renommé'])
        ->assertNotFound();

    $fresh = ExternalClient::withTrashed()->find($archived->id);

    expect($fresh->name)->toBe('Externe archivé')
        ->and($fresh->deleted_at)->not->toBeNull()
        ->and($fresh->updated_at->equalTo($originalUpdatedAt))->toBeTrue()
        ->and(AuditLog::query()->where('event', 'external_client.updated')->count())->toBe(0);
});

test('an admin cannot archive an already archived external client', function () {
    $admin = User::factory()->admin()->create();
    $archived = ExternalClient::factory()->archived()->create(['name' => 'Externe archivé']);
    $originalUpdatedAt = $archived->updated_at;
    $originalDeletedAt = $archived->deleted_at;

    $this->travel(1)->minute();

    $this->actingAs($admin)
        ->post(route('external-clients.archive', $archived->id))
        ->assertNotFound();

    $fresh = ExternalClient::withTrashed()->find($archived->id);

    expect($fresh->deleted_at->equalTo($originalDeletedAt))->toBeTrue()
        ->and($fresh->updated_at->equalTo($originalUpdatedAt))->toBeTrue()
        ->and(AuditLog::query()->where('event', 'external_client.archived')->count())->toBe(0);
});

test('failed authorization never writes an audit event', function () {
    $commercial = User::factory()->commercial()->create();
    $nullRole = User::factory()->create();
    $current = ExternalClient::factory()->create();
    $archived = ExternalClient::factory()->archived()->create();

    foreach ([$commercial, $nullRole] as $actor) {
        $this->actingAs($actor)->post(route('external-clients.store'), ['name' => 'Interdit']);
        $this->actingAs($actor)->patch(route('external-clients.update', $current), ['name' => 'Interdit']);
        $this->actingAs($actor)->patch(route('external-clients.update', $archived->id), ['name' => 'Interdit']);
        $this->actingAs($actor)->post(route('external-clients.archive', $current));
        $this->actingAs($actor)->post(route('external-clients.archive', $archived->id));
        $this->actingAs($actor)->post(route('external-clients.restore', $archived->id));
    }

    expect(AuditLog::query()->where('event', 'like', 'external_client.%')->count())->toBe(0);
});

test('validation failure never writes an audit event', function () {
    $admin = User::factory()->admin()->create();
    $current = ExternalClient::factory()->create(['name' => 'Nom initial']);

    $this->actingAs($admin)->post(route('external-clients.store'), ['name' => '']);
    $this->actingAs($admin)->post(route('external-clients.store'), ['name' => str_repeat('a', 256)]);
    $this->actingAs($admin)->patch(route('external-clients.update', $current), ['name' => '']);

    expect(AuditLog::query()->where('event', 'like', 'external_client.%')->count())->toBe(0)
        ->and($current->fresh()->name)->toBe('Nom initial')
        ->and(ExternalClient::query()->count())->toBe(1);
});

test('the commercial read surface never exposes management affordances', function () {
    $commercial = User::factory()->commercial()->create();
    ExternalClient::factory()->create();

    $response = $this->actingAs($commercial)->get(route('external-clients.index'));

    $response->assertOk();
    expect($response->viewData('page')['props']['canManageExternalClients'])->toBeFalse();
});
