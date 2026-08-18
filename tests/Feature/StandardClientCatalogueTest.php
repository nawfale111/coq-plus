<?php

use App\Models\AuditLog;
use App\Models\StandardClient;
use App\Models\User;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withoutVite();
});

function standardClientProps(TestResponse $response): array
{
    return $response->viewData('page')['props'];
}

test('an admin sees every commercial standard client', function () {
    $admin = User::factory()->admin()->create();
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercialA)->create(['name' => 'Client A']);
    StandardClient::factory()->ownedBy($commercialB)->create(['name' => 'Client B']);

    $response = $this->actingAs($admin)->get(route('standard-clients.index'));

    $response->assertOk();
    $props = standardClientProps($response);

    expect(collect($props['standardClients']['data'])->pluck('name'))
        ->toContain('Client A')
        ->toContain('Client B')
        ->and($props['isAdmin'])->toBeTrue();
});

test('an admin can filter standard clients by commercial', function () {
    $admin = User::factory()->admin()->create();
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercialA)->create(['name' => 'Client A']);
    StandardClient::factory()->ownedBy($commercialB)->create(['name' => 'Client B']);

    $response = $this->actingAs($admin)
        ->get(route('standard-clients.index', ['commercial' => $commercialA->id]));

    $response->assertOk();
    $names = collect(standardClientProps($response)['standardClients']['data'])->pluck('name');

    expect($names)->toContain('Client A')
        ->and($names)->not->toContain('Client B');
});

test('an admin sees archived clients from several commercials in the archived list', function () {
    $admin = User::factory()->admin()->create();
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercialA)->archived()->create(['name' => 'Archivé de A']);
    StandardClient::factory()->ownedBy($commercialB)->archived()->create(['name' => 'Archivé de B']);
    StandardClient::factory()->ownedBy($commercialA)->create(['name' => 'Courant de A']);

    $response = $this->actingAs($admin)
        ->get(route('standard-clients.index', ['lifecycle' => 'archived']));

    $response->assertOk();
    $names = collect(standardClientProps($response)['standardClients']['data'])->pluck('name');

    expect($names)->toContain('Archivé de A')
        ->toContain('Archivé de B')
        ->and($names)->not->toContain('Courant de A');
});

test('a commercial cannot widen scope with an owner filter', function () {
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercialA)->create(['name' => 'Client A']);
    StandardClient::factory()->ownedBy($commercialB)->create(['name' => 'Client B']);

    $response = $this->actingAs($commercialA)
        ->get(route('standard-clients.index', ['commercial' => $commercialB->id]));

    $response->assertOk();
    $names = collect(standardClientProps($response)['standardClients']['data'])->pluck('name');

    expect($names)->toContain('Client A')
        ->and($names)->not->toContain('Client B');
});

test('a commercial cannot widen scope with lifecycle or pagination parameters', function () {
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercialA)->create(['name' => 'Client A']);
    StandardClient::factory()->ownedBy($commercialB)->create(['name' => 'Client B']);
    StandardClient::factory()->ownedBy($commercialB)->archived()->create(['name' => 'Archivé de B']);

    foreach (['all', 'archived', 'current'] as $lifecycle) {
        $response = $this->actingAs($commercialA)
            ->get(route('standard-clients.index', ['lifecycle' => $lifecycle, 'page' => 1]));

        $response->assertOk();
        $names = collect(standardClientProps($response)['standardClients']['data'])->pluck('name');

        expect($names)->not->toContain('Client B')
            ->and($names)->not->toContain('Archivé de B');
    }
});

test('a commercial sees only their own archived clients', function () {
    $commercial = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Client courant']);
    StandardClient::factory()->ownedBy($commercial)->archived()->create(['name' => 'Client archivé']);

    $current = $this->actingAs($commercial)->get(route('standard-clients.index'));
    expect(collect(standardClientProps($current)['standardClients']['data'])->pluck('name'))
        ->toContain('Client courant')
        ->not->toContain('Client archivé');

    $archived = $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['lifecycle' => 'archived']));
    expect(collect(standardClientProps($archived)['standardClients']['data'])->pluck('name'))
        ->toContain('Client archivé')
        ->not->toContain('Client courant');
});

test('standard clients can be searched by name within scope', function () {
    $commercial = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Boulangerie Atlas']);
    StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Épicerie Rif']);

    $response = $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['search' => 'Atlas']));

    $response->assertOk();
    $names = collect(standardClientProps($response)['standardClients']['data'])->pluck('name');

    expect($names)->toContain('Boulangerie Atlas')
        ->and($names)->not->toContain('Épicerie Rif');
});

test('search cannot widen ownership scope to another commercial client', function () {
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercialA)->create(['name' => 'Client de A']);
    StandardClient::factory()->ownedBy($commercialB)->create(['name' => 'Quincaillerie Zenata Exclusive']);

    $response = $this->actingAs($commercialA)
        ->get(route('standard-clients.index', ['search' => 'Quincaillerie Zenata Exclusive']));

    $response->assertOk();

    $rows = collect(standardClientProps($response)['standardClients']['data']);

    // The echoed `filters.search` prop repeats the caller's own query, so the
    // leak assertion is scoped to the result payload rather than the whole page.
    expect($rows)->toBeEmpty()
        ->and($rows->pluck('commercial_id')->unique()->diff([$commercialA->id]))->toBeEmpty()
        ->and(json_encode(standardClientProps($response)['standardClients']))
        ->not->toContain('Quincaillerie Zenata Exclusive');
});

test('standard clients can be sorted by allow listed columns', function () {
    $commercial = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Bravo']);
    StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Alpha']);

    $ascending = $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['sort' => 'name', 'direction' => 'asc']));
    expect(collect(standardClientProps($ascending)['standardClients']['data'])->pluck('name')->first())
        ->toBe('Alpha');

    $descending = $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['sort' => 'name', 'direction' => 'desc']));
    expect(collect(standardClientProps($descending)['standardClients']['data'])->pluck('name')->first())
        ->toBe('Bravo');

    $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['sort' => 'created_at', 'direction' => 'desc']))
        ->assertOk();
});

test('unsupported sort and filter input is rejected', function () {
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['sort' => 'commercial_id']))
        ->assertSessionHasErrors('sort');

    $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['direction' => 'sideways']))
        ->assertSessionHasErrors('direction');

    $this->actingAs($commercial)
        ->get(route('standard-clients.index', ['lifecycle' => 'deleted']))
        ->assertSessionHasErrors('lifecycle');
});

test('archiving preserves the row and restoring returns the same record', function () {
    $commercial = User::factory()->commercial()->create();
    $standardClient = StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Client durable']);
    $originalId = $standardClient->id;

    $this->actingAs($commercial)
        ->post(route('standard-clients.archive', $standardClient))
        ->assertRedirect(route('standard-clients.index'));

    expect(StandardClient::withTrashed()->find($originalId))->not->toBeNull()
        ->and(StandardClient::withTrashed()->find($originalId)->deleted_at)->not->toBeNull()
        ->and(StandardClient::find($originalId))->toBeNull();

    $this->actingAs($commercial)
        ->post(route('standard-clients.restore', $originalId))
        ->assertRedirect(route('standard-clients.index'));

    $restored = StandardClient::find($originalId);

    expect($restored)->not->toBeNull()
        ->and($restored->id)->toBe($originalId)
        ->and($restored->name)->toBe('Client durable')
        ->and($restored->commercial_id)->toBe($commercial->id);
});

test('restoring a current standard client is rejected without touching the record', function () {
    $commercial = User::factory()->commercial()->create();
    $admin = User::factory()->admin()->create();
    $standardClient = StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Client courant']);

    $originalUpdatedAt = $standardClient->updated_at;

    $this->travel(1)->minute();

    $this->actingAs($commercial)
        ->post(route('standard-clients.restore', $standardClient->id))
        ->assertNotFound();

    $this->actingAs($admin)
        ->post(route('standard-clients.restore', $standardClient->id))
        ->assertNotFound();

    $fresh = $standardClient->fresh();

    expect($fresh->deleted_at)->toBeNull()
        ->and($fresh->name)->toBe('Client courant')
        ->and($fresh->commercial_id)->toBe($commercial->id)
        ->and($fresh->updated_at->equalTo($originalUpdatedAt))->toBeTrue();

    expect(AuditLog::query()->where('event', 'standard_client.restored')->count())->toBe(0);
});

test('no force delete route is exposed for standard clients', function () {
    $commercial = User::factory()->commercial()->create();
    $standardClient = StandardClient::factory()->ownedBy($commercial)->create();

    $this->actingAs($commercial)
        ->delete('/standard-clients/'.$standardClient->id)
        ->assertMethodNotAllowed();

    expect(StandardClient::find($standardClient->id))->not->toBeNull();
});

test('standard client lifecycle writes audit events', function () {
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($commercial)->post(route('standard-clients.store'), ['name' => 'Client audité']);
    $standardClient = StandardClient::query()->where('name', 'Client audité')->firstOrFail();

    $this->actingAs($commercial)->patch(route('standard-clients.update', $standardClient), ['name' => 'Client audité v2']);
    $this->actingAs($commercial)->post(route('standard-clients.archive', $standardClient));
    $this->actingAs($commercial)->post(route('standard-clients.restore', $standardClient->id));

    $events = AuditLog::query()
        ->where('auditable_type', $standardClient->getMorphClass())
        ->where('auditable_id', $standardClient->id)
        ->orderBy('id')
        ->get();

    expect($events->pluck('event')->all())->toBe([
        'standard_client.created',
        'standard_client.updated',
        'standard_client.archived',
        'standard_client.restored',
    ]);

    $created = $events->firstWhere('event', 'standard_client.created');
    expect($created->actor_user_id)->toBe($commercial->id)
        ->and($created->after_data['name'])->toBe('Client audité')
        ->and($created->after_data['commercial_id'])->toBe($commercial->id);

    $updated = $events->firstWhere('event', 'standard_client.updated');
    expect($updated->before_data['name'])->toBe('Client audité')
        ->and($updated->after_data['name'])->toBe('Client audité v2');

    $archived = $events->firstWhere('event', 'standard_client.archived');
    expect($archived->before_data['deleted_at'])->toBeNull()
        ->and($archived->after_data['deleted_at'])->not->toBeNull();

    $restored = $events->firstWhere('event', 'standard_client.restored');
    expect($restored->after_data['deleted_at'])->toBeNull();
});

test('a commercial does not receive administration props', function () {
    $commercial = User::factory()->commercial()->create();
    StandardClient::factory()->ownedBy($commercial)->create();

    $response = $this->actingAs($commercial)->get(route('standard-clients.index'));

    $props = standardClientProps($response);

    expect($props['isAdmin'])->toBeFalse()
        ->and($props['commercials'])->toBe([]);
});
