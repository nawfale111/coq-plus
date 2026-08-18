<?php

use App\Models\StandardClient;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected away from every standard client route', function () {
    $standardClient = StandardClient::factory()->create();
    $archived = StandardClient::factory()->archived()->create();

    $this->get(route('standard-clients.index'))->assertRedirect(route('login'));
    $this->post(route('standard-clients.store'), ['name' => 'Client test'])->assertRedirect(route('login'));
    $this->patch(route('standard-clients.update', $standardClient), ['name' => 'Client test'])->assertRedirect(route('login'));
    $this->post(route('standard-clients.archive', $standardClient))->assertRedirect(route('login'));
    $this->post(route('standard-clients.restore', $archived))->assertRedirect(route('login'));
});

test('inactive users lose access to standard clients', function () {
    $inactiveCommercial = User::factory()->commercial()->inactive()->create();
    $standardClient = StandardClient::factory()->ownedBy($inactiveCommercial)->create();

    $this->actingAs($inactiveCommercial)
        ->get(route('standard-clients.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($inactiveCommercial)
        ->patch(route('standard-clients.update', $standardClient), ['name' => 'Renommé'])
        ->assertRedirect(route('login'));

    expect($standardClient->fresh()->name)->not->toBe('Renommé');
});

test('users without a role cannot reach standard clients', function () {
    $user = User::factory()->create();
    $standardClient = StandardClient::factory()->create();
    $archived = StandardClient::factory()->archived()->create();

    $this->actingAs($user)->get(route('standard-clients.index'))->assertForbidden();
    $this->actingAs($user)->post(route('standard-clients.store'), ['name' => 'Client test'])->assertForbidden();
    $this->actingAs($user)->patch(route('standard-clients.update', $standardClient), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->post(route('standard-clients.archive', $standardClient))->assertForbidden();
    $this->actingAs($user)->post(route('standard-clients.restore', $archived))->assertForbidden();
});

test('a commercial cannot view another commercial client through the list', function () {
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    StandardClient::factory()->ownedBy($commercialA)->create(['name' => 'Client de A']);
    StandardClient::factory()->ownedBy($commercialB)->create(['name' => 'Client de B']);

    $response = $this->actingAs($commercialA)->get(route('standard-clients.index'));

    $response->assertOk();
    $names = collect($response->viewData('page')['props']['standardClients']['data'])->pluck('name');

    expect($names)->toContain('Client de A')
        ->and($names)->not->toContain('Client de B');
});

test('a commercial receives 403 when operating on another commercial client', function () {
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    $clientOfB = StandardClient::factory()->ownedBy($commercialB)->create(['name' => 'Client de B']);
    $archivedClientOfB = StandardClient::factory()->ownedBy($commercialB)->archived()->create(['name' => 'Archivé de B']);

    $this->actingAs($commercialA)
        ->patch(route('standard-clients.update', $clientOfB), ['name' => 'Détourné'])
        ->assertForbidden();

    $this->actingAs($commercialA)
        ->post(route('standard-clients.archive', $clientOfB))
        ->assertForbidden();

    $this->actingAs($commercialA)
        ->post(route('standard-clients.restore', $archivedClientOfB))
        ->assertForbidden();

    expect($clientOfB->fresh()->name)->toBe('Client de B')
        ->and($clientOfB->fresh()->deleted_at)->toBeNull()
        ->and($archivedClientOfB->fresh()->deleted_at)->not->toBeNull();
});

test('forbidden responses do not leak the other commercial client data', function () {
    $commercialA = User::factory()->commercial()->create();
    $commercialB = User::factory()->commercial()->create();

    $clientOfB = StandardClient::factory()->ownedBy($commercialB)->create([
        'name' => 'Client confidentiel de B',
    ]);

    $response = $this->actingAs($commercialA)
        ->patch(route('standard-clients.update', $clientOfB), ['name' => 'Détourné']);

    $response->assertForbidden();
    expect($response->getContent())->not->toContain('Client confidentiel de B');
});

test('an admin can operate on any commercial client', function () {
    $admin = User::factory()->admin()->create();
    $commercial = User::factory()->commercial()->create();
    $standardClient = StandardClient::factory()->ownedBy($commercial)->create();

    $this->actingAs($admin)
        ->patch(route('standard-clients.update', $standardClient), ['name' => 'Renommé par admin'])
        ->assertRedirect(route('standard-clients.index'));

    $this->actingAs($admin)
        ->post(route('standard-clients.archive', $standardClient))
        ->assertRedirect(route('standard-clients.index'));

    expect($standardClient->fresh()->name)->toBe('Renommé par admin')
        ->and($standardClient->fresh()->deleted_at)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('standard-clients.restore', $standardClient))
        ->assertRedirect(route('standard-clients.index'));

    expect($standardClient->fresh()->deleted_at)->toBeNull();
});
