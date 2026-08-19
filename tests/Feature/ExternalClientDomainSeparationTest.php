<?php

use App\Models\ExternalClient;
use App\Models\StandardClient;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->withoutVite();
});

test('external clients carry no ownership column', function () {
    $columns = Schema::getColumnListing('external_clients');

    expect($columns)->toEqualCanonicalizing([
        'id',
        'name',
        'created_at',
        'updated_at',
        'deleted_at',
    ]);

    foreach (['commercial_id', 'owner_id', 'assigned_to', 'created_by_user_id', 'is_active'] as $forbidden) {
        expect($columns)->not->toContain($forbidden);
    }
});

test('two different commercials see the very same shared external client', function () {
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    $shared = ExternalClient::factory()->create(['name' => 'Client externe partagé']);

    $seenBy = [];

    foreach ([$commercialA, $commercialB] as $commercial) {
        $response = $this->actingAs($commercial)->get(route('external-clients.index'));
        $response->assertOk();

        $seenBy[] = collect($response->viewData('page')['props']['externalClients']['data'])
            ->pluck('id')
            ->all();
    }

    // Global access is the approved model here: this is deliberately NOT the
    // owner-scoped behavior used by standard clients.
    expect($seenBy[0])->toContain($shared->id)
        ->and($seenBy[1])->toContain($shared->id)
        ->and($seenBy[0])->toBe($seenBy[1]);
});

test('a commercial sees external clients created by activity unrelated to them', function () {
    $admin = User::factory()->admin()->create();
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($admin)->post(route('external-clients.store'), ['name' => 'Créé par admin']);

    $response = $this->actingAs($commercial)->get(route('external-clients.index'));

    $response->assertOk();
    expect(collect($response->viewData('page')['props']['externalClients']['data'])->pluck('name'))
        ->toContain('Créé par admin');
});

test('the standard client endpoint never returns external clients', function () {
    $commercial = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Client standard']);
    ExternalClient::factory()->create(['name' => 'Client externe']);

    $response = $this->actingAs($commercial)->get(route('standard-clients.index'));

    $response->assertOk();
    expect(collect($response->viewData('page')['props']['standardClients']['data'])->pluck('name'))
        ->toContain('Client standard')
        ->not->toContain('Client externe');
});

test('the external client endpoint never returns standard clients', function () {
    $commercial = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercial)->create(['name' => 'Client standard']);
    ExternalClient::factory()->create(['name' => 'Client externe']);

    $response = $this->actingAs($commercial)->get(route('external-clients.index'));

    $response->assertOk();
    expect(collect($response->viewData('page')['props']['externalClients']['data'])->pluck('name'))
        ->toContain('Client externe')
        ->not->toContain('Client standard');
});

test('archiving an external client leaves standard clients untouched and vice versa', function () {
    $admin = User::factory()->admin()->create();
    $commercial = User::factory()->commercial()->create();

    $standardClient = StandardClient::factory()->ownedBy($commercial)->create();
    $externalClient = ExternalClient::factory()->create();

    $this->actingAs($admin)->post(route('external-clients.archive', $externalClient));

    expect($externalClient->fresh()->deleted_at)->not->toBeNull()
        ->and($standardClient->fresh()->deleted_at)->toBeNull();

    $this->actingAs($admin)->post(route('standard-clients.archive', $standardClient));

    expect($standardClient->fresh()->deleted_at)->not->toBeNull()
        ->and(ExternalClient::withTrashed()->find($externalClient->id))->not->toBeNull();
});

test('external clients are not resolved by the standard client policy', function () {
    $commercial = User::factory()->commercial()->create();
    $externalClient = ExternalClient::factory()->create();

    // A commercial has no ownership path into external clients: mutation is
    // administrator-only regardless of who created the record.
    expect($commercial->can('update', $externalClient))->toBeFalse()
        ->and($commercial->can('delete', $externalClient))->toBeFalse()
        ->and($commercial->can('restore', $externalClient))->toBeFalse()
        ->and($commercial->can('view', $externalClient))->toBeTrue()
        ->and($commercial->can('viewAny', ExternalClient::class))->toBeTrue();
});
