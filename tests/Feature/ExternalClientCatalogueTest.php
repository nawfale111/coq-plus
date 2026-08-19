<?php

use App\Models\AuditLog;
use App\Models\ExternalClient;
use App\Models\User;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withoutVite();
});

function externalClientProps(TestResponse $response): array
{
    return $response->viewData('page')['props'];
}

test('both internal sales roles can list external clients', function () {
    ExternalClient::factory()->create(['name' => 'Client externe partagé']);

    foreach ([User::factory()->admin()->create(), User::factory()->commercial()->create()] as $actor) {
        $response = $this->actingAs($actor)->get(route('external-clients.index'));

        $response->assertOk();
        expect(collect(externalClientProps($response)['externalClients']['data'])->pluck('name'))
            ->toContain('Client externe partagé');
    }
});

test('external clients can be searched by name', function () {
    $commercial = User::factory()->commercial()->create();

    ExternalClient::factory()->create(['name' => 'Boulangerie Atlas']);
    ExternalClient::factory()->create(['name' => 'Épicerie Rif']);

    $response = $this->actingAs($commercial)
        ->get(route('external-clients.index', ['search' => 'Atlas']));

    $response->assertOk();
    $names = collect(externalClientProps($response)['externalClients']['data'])->pluck('name');

    expect($names)->toContain('Boulangerie Atlas')
        ->and($names)->not->toContain('Épicerie Rif');
});

test('search wildcards are escaped rather than matching everything', function () {
    $admin = User::factory()->admin()->create();

    ExternalClient::factory()->create(['name' => 'Client 100% Bio']);
    ExternalClient::factory()->create(['name' => 'Autre client']);

    // `%` and `_` must never widen the result set. Whether an escaped wildcard
    // additionally matches the literal character is driver dependent (MySQL
    // treats `\` as the LIKE escape, SQLite does not), so this asserts only the
    // property that holds on both: no indiscriminate match.
    foreach (['%', '_', '%%'] as $wildcardSearch) {
        $response = $this->actingAs($admin)
            ->get(route('external-clients.index', ['search' => $wildcardSearch]));

        $response->assertOk();

        expect(collect(externalClientProps($response)['externalClients']['data'])->pluck('name'))
            ->not->toContain('Autre client');
    }
});

test('both roles can read archived external clients through the lifecycle filter', function () {
    ExternalClient::factory()->create(['name' => 'Externe courant']);
    ExternalClient::factory()->archived()->create(['name' => 'Externe archivé']);

    foreach ([User::factory()->admin()->create(), User::factory()->commercial()->create()] as $actor) {
        $current = $this->actingAs($actor)->get(route('external-clients.index'));
        expect(collect(externalClientProps($current)['externalClients']['data'])->pluck('name'))
            ->toContain('Externe courant')
            ->not->toContain('Externe archivé');

        $archived = $this->actingAs($actor)
            ->get(route('external-clients.index', ['lifecycle' => 'archived']));
        expect(collect(externalClientProps($archived)['externalClients']['data'])->pluck('name'))
            ->toContain('Externe archivé')
            ->not->toContain('Externe courant');

        $all = $this->actingAs($actor)
            ->get(route('external-clients.index', ['lifecycle' => 'all']));
        expect(collect(externalClientProps($all)['externalClients']['data'])->pluck('name'))
            ->toContain('Externe courant')
            ->toContain('Externe archivé');
    }
});

test('external clients can be sorted by allow listed columns', function () {
    $commercial = User::factory()->commercial()->create();

    ExternalClient::factory()->create(['name' => 'Bravo']);
    ExternalClient::factory()->create(['name' => 'Alpha']);

    $ascending = $this->actingAs($commercial)
        ->get(route('external-clients.index', ['sort' => 'name', 'direction' => 'asc']));
    expect(collect(externalClientProps($ascending)['externalClients']['data'])->pluck('name')->first())
        ->toBe('Alpha');

    $descending = $this->actingAs($commercial)
        ->get(route('external-clients.index', ['sort' => 'name', 'direction' => 'desc']));
    expect(collect(externalClientProps($descending)['externalClients']['data'])->pluck('name')->first())
        ->toBe('Bravo');

    $this->actingAs($commercial)
        ->get(route('external-clients.index', ['sort' => 'created_at', 'direction' => 'desc']))
        ->assertOk();
});

test('unsupported filter and sort input is rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('external-clients.index', ['sort' => 'id']))
        ->assertSessionHasErrors('sort');

    $this->actingAs($admin)
        ->get(route('external-clients.index', ['direction' => 'sideways']))
        ->assertSessionHasErrors('direction');

    $this->actingAs($admin)
        ->get(route('external-clients.index', ['lifecycle' => 'deleted']))
        ->assertSessionHasErrors('lifecycle');
});

test('external client name is validated on create and update', function () {
    $admin = User::factory()->admin()->create();
    $externalClient = ExternalClient::factory()->create(['name' => 'Nom initial']);

    $this->actingAs($admin)
        ->post(route('external-clients.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    $this->actingAs($admin)
        ->post(route('external-clients.store'), ['name' => str_repeat('a', 256)])
        ->assertSessionHasErrors('name');

    $this->actingAs($admin)
        ->patch(route('external-clients.update', $externalClient), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(ExternalClient::query()->count())->toBe(1)
        ->and($externalClient->fresh()->name)->toBe('Nom initial');
});

test('archiving preserves the row and restoring returns the same record', function () {
    $admin = User::factory()->admin()->create();
    $externalClient = ExternalClient::factory()->create(['name' => 'Externe durable']);
    $originalId = $externalClient->id;

    $this->actingAs($admin)
        ->post(route('external-clients.archive', $externalClient))
        ->assertRedirect(route('external-clients.index'));

    expect(ExternalClient::withTrashed()->find($originalId))->not->toBeNull()
        ->and(ExternalClient::find($originalId))->toBeNull();

    $this->actingAs($admin)
        ->post(route('external-clients.restore', $originalId))
        ->assertRedirect(route('external-clients.index'));

    $restored = ExternalClient::find($originalId);

    expect($restored)->not->toBeNull()
        ->and($restored->id)->toBe($originalId)
        ->and($restored->name)->toBe('Externe durable');
});

test('restoring a current external client is rejected without touching the record', function () {
    $admin = User::factory()->admin()->create();
    $externalClient = ExternalClient::factory()->create(['name' => 'Externe courant']);

    $originalUpdatedAt = $externalClient->updated_at;

    $this->travel(1)->minute();

    $this->actingAs($admin)
        ->post(route('external-clients.restore', $externalClient->id))
        ->assertNotFound();

    $fresh = $externalClient->fresh();

    expect($fresh->deleted_at)->toBeNull()
        ->and($fresh->name)->toBe('Externe courant')
        ->and($fresh->updated_at->equalTo($originalUpdatedAt))->toBeTrue();

    expect(AuditLog::query()->where('event', 'external_client.restored')->count())->toBe(0);
});

test('no force delete route is exposed for external clients', function () {
    $admin = User::factory()->admin()->create();
    $externalClient = ExternalClient::factory()->create();

    $this->actingAs($admin)
        ->delete('/external-clients/'.$externalClient->id)
        ->assertMethodNotAllowed();

    expect(ExternalClient::find($externalClient->id))->not->toBeNull();
});

test('external client lifecycle writes audit events', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('external-clients.store'), ['name' => 'Externe audité']);
    $externalClient = ExternalClient::query()->where('name', 'Externe audité')->firstOrFail();

    $this->actingAs($admin)->patch(route('external-clients.update', $externalClient), ['name' => 'Externe audité v2']);
    $this->actingAs($admin)->post(route('external-clients.archive', $externalClient));
    $this->actingAs($admin)->post(route('external-clients.restore', $externalClient->id));

    $events = AuditLog::query()
        ->where('auditable_type', $externalClient->getMorphClass())
        ->where('auditable_id', $externalClient->id)
        ->orderBy('id')
        ->get();

    expect($events->pluck('event')->all())->toBe([
        'external_client.created',
        'external_client.updated',
        'external_client.archived',
        'external_client.restored',
    ]);

    $created = $events->firstWhere('event', 'external_client.created');
    expect($created->actor_user_id)->toBe($admin->id)
        ->and($created->after_data['name'])->toBe('Externe audité');

    $updated = $events->firstWhere('event', 'external_client.updated');
    expect($updated->before_data['name'])->toBe('Externe audité')
        ->and($updated->after_data['name'])->toBe('Externe audité v2');

    $archived = $events->firstWhere('event', 'external_client.archived');
    expect($archived->before_data['deleted_at'])->toBeNull()
        ->and($archived->after_data['deleted_at'])->not->toBeNull();

    $restored = $events->firstWhere('event', 'external_client.restored');
    expect($restored->after_data['deleted_at'])->toBeNull();
});

test('no owner changed audit event exists for external clients', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('external-clients.store'), ['name' => 'Externe sans propriétaire']);
    $externalClient = ExternalClient::query()->where('name', 'Externe sans propriétaire')->firstOrFail();
    $this->actingAs($admin)->patch(route('external-clients.update', $externalClient), ['name' => 'Toujours sans propriétaire']);

    expect(AuditLog::query()->where('event', 'like', '%owner_changed%')->count())->toBe(0);
});
