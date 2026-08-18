<?php

use App\Models\StandardClient;
use App\Models\User;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->withoutVite();
});

test('an admin must select an existing commercial owner', function () {
    $admin = User::factory()->admin()->create();
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($admin)
        ->post(route('standard-clients.store'), [
            'name' => 'Client valide',
            'commercial_id' => $commercial->id,
        ])
        ->assertRedirect(route('standard-clients.index'));

    expect(StandardClient::query()->where('name', 'Client valide')->first()?->commercial_id)
        ->toBe($commercial->id);
});

test('an admin cannot assign a non commercial owner', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $roleless = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('standard-clients.store'), [
            'name' => 'Client admin owner',
            'commercial_id' => $otherAdmin->id,
        ])
        ->assertSessionHasErrors('commercial_id');

    $this->actingAs($admin)
        ->post(route('standard-clients.store'), [
            'name' => 'Client sans role',
            'commercial_id' => $roleless->id,
        ])
        ->assertSessionHasErrors('commercial_id');

    $this->actingAs($admin)
        ->post(route('standard-clients.store'), [
            'name' => 'Client inexistant',
            'commercial_id' => 999999,
        ])
        ->assertSessionHasErrors('commercial_id');

    expect(StandardClient::query()->count())->toBe(0);
});

test('an admin must provide an owner', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('standard-clients.store'), ['name' => 'Client sans owner'])
        ->assertSessionHasErrors('commercial_id');

    expect(StandardClient::query()->count())->toBe(0);
});

test('a commercial creating a client receives self ownership', function () {
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($commercial)
        ->post(route('standard-clients.store'), ['name' => 'Mon client'])
        ->assertRedirect(route('standard-clients.index'));

    expect(StandardClient::query()->where('name', 'Mon client')->first()?->commercial_id)
        ->toBe($commercial->id);
});

test('a forged commercial id is ignored for commercial created clients', function () {
    $commercial = User::factory()->commercial()->create();
    $victim = User::factory()->commercial()->create();

    $this->actingAs($commercial)
        ->post(route('standard-clients.store'), [
            'name' => 'Client détourné',
            'commercial_id' => $victim->id,
        ])
        ->assertRedirect(route('standard-clients.index'));

    $created = StandardClient::query()->where('name', 'Client détourné')->first();

    expect($created?->commercial_id)->toBe($commercial->id)
        ->and($created?->commercial_id)->not->toBe($victim->id);
});

test('ownership cannot be changed through the update payload', function () {
    $commercial = User::factory()->commercial()->create();
    $otherCommercial = User::factory()->commercial()->create();
    $standardClient = StandardClient::factory()->ownedBy($commercial)->create();

    $this->actingAs($commercial)
        ->patch(route('standard-clients.update', $standardClient), [
            'name' => 'Nom mis à jour',
            'commercial_id' => $otherCommercial->id,
        ])
        ->assertRedirect(route('standard-clients.index'));

    expect($standardClient->fresh()->commercial_id)->toBe($commercial->id)
        ->and($standardClient->fresh()->name)->toBe('Nom mis à jour');
});

test('an admin cannot change ownership through the update payload', function () {
    $admin = User::factory()->admin()->create();
    $commercial = User::factory()->commercial()->create();
    $otherCommercial = User::factory()->commercial()->create();
    $standardClient = StandardClient::factory()->ownedBy($commercial)->create();

    $this->actingAs($admin)
        ->patch(route('standard-clients.update', $standardClient), [
            'name' => 'Nom admin',
            'commercial_id' => $otherCommercial->id,
        ])
        ->assertRedirect(route('standard-clients.index'));

    expect($standardClient->fresh()->commercial_id)->toBe($commercial->id);
});

test('the owner foreign key prevents destructive owner deletion', function () {
    $commercial = User::factory()->commercial()->create();
    StandardClient::factory()->ownedBy($commercial)->create();

    expect(fn () => $commercial->delete())->toThrow(QueryException::class);
});

test('an inactive commercial keeps ownership of existing clients', function () {
    $commercial = User::factory()->commercial()->create();
    $standardClient = StandardClient::factory()->ownedBy($commercial)->create();

    $commercial->forceFill(['is_active' => false])->save();

    expect($standardClient->fresh()->commercial_id)->toBe($commercial->id)
        ->and($standardClient->fresh()->deleted_at)->toBeNull();

    $admin = User::factory()->admin()->create();
    $response = $this->actingAs($admin)->get(route('standard-clients.index'));

    $response->assertOk();
    expect(collect($response->viewData('page')['props']['standardClients']['data'])->pluck('id'))
        ->toContain($standardClient->id);
});
