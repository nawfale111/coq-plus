<?php

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\ProductUnit;
use App\Models\User;

test('categories and product units do not require unique names', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Poulet']);
    $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Poulet']);
    $this->actingAs($admin)->post(route('admin.product-units.store'), ['name' => 'Kg']);
    $this->actingAs($admin)->post(route('admin.product-units.store'), ['name' => 'Kg']);

    expect(Category::query()->where('name', 'Poulet')->count())->toBe(2)
        ->and(ProductUnit::query()->where('name', 'Kg')->count())->toBe(2);
});

test('category and product unit create and update operations are audited', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Ancienne catégorie']);
    $unit = ProductUnit::factory()->create(['name' => 'Ancienne unité']);

    $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Nouvelle catégorie']);
    $this->actingAs($admin)->patch(route('admin.categories.update', $category), ['name' => 'Catégorie modifiée']);
    $this->actingAs($admin)->post(route('admin.product-units.store'), ['name' => 'Nouvelle unité']);
    $this->actingAs($admin)->patch(route('admin.product-units.update', $unit), ['name' => 'Unité modifiée']);

    foreach (['category.created', 'category.updated', 'product_unit.created', 'product_unit.updated'] as $event) {
        $this->assertDatabaseHas('audit_logs', [
            'event' => $event,
            'actor_user_id' => $admin->id,
        ]);
    }
});

test('admin cannot archive a category while non-archived products depend on it', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    Product::factory()->inactive()->create(['category_id' => $category->id]);

    $this->actingAs($admin)
        ->from(route('products.index'))
        ->post(route('admin.categories.archive', $category))
        ->assertRedirect(route('products.index'))
        ->assertSessionHasErrors('category');

    expect($category->refresh()->trashed())->toBeFalse();
});

test('admin can archive a category when dependencies are archived or unrelated', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $unrelatedCategory = Category::factory()->create();

    $archivedProduct = Product::factory()->create(['category_id' => $category->id]);
    $archivedProduct->delete();
    Product::factory()->create(['category_id' => $unrelatedCategory->id]);

    $this->actingAs($admin)
        ->post(route('admin.categories.archive', $category))
        ->assertRedirect(route('products.index'));

    expect($category->refresh()->trashed())->toBeTrue();
});

test('admin cannot archive a product unit while non-archived products depend on it', function () {
    $admin = User::factory()->admin()->create();
    $unit = ProductUnit::factory()->create();

    Product::factory()->inactive()->create(['product_unit_id' => $unit->id]);

    $this->actingAs($admin)
        ->from(route('products.index'))
        ->post(route('admin.product-units.archive', $unit))
        ->assertRedirect(route('products.index'))
        ->assertSessionHasErrors('product_unit');

    expect($unit->refresh()->trashed())->toBeFalse();
});

test('admin can archive a product unit when dependencies are archived or unrelated', function () {
    $admin = User::factory()->admin()->create();
    $unit = ProductUnit::factory()->create();
    $unrelatedUnit = ProductUnit::factory()->create();

    $archivedProduct = Product::factory()->create(['product_unit_id' => $unit->id]);
    $archivedProduct->delete();
    Product::factory()->create(['product_unit_id' => $unrelatedUnit->id]);

    $this->actingAs($admin)
        ->post(route('admin.product-units.archive', $unit))
        ->assertRedirect(route('products.index'));

    expect($unit->refresh()->trashed())->toBeTrue();
});

test('unused categories and product units can be archived and restored with audit events', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->actingAs($admin)->post(route('admin.categories.archive', $category))->assertRedirect(route('products.index'));
    $this->actingAs($admin)->post(route('admin.product-units.archive', $unit))->assertRedirect(route('products.index'));

    expect($category->refresh()->trashed())->toBeTrue()
        ->and($unit->refresh()->trashed())->toBeTrue();

    $this->actingAs($admin)->post(route('admin.categories.restore', $category->id))->assertRedirect(route('products.index'));
    $this->actingAs($admin)->post(route('admin.product-units.restore', $unit->id))->assertRedirect(route('products.index'));

    expect($category->refresh()->trashed())->toBeFalse()
        ->and($unit->refresh()->trashed())->toBeFalse();

    foreach (['category.archived', 'category.restored', 'product_unit.archived', 'product_unit.restored'] as $event) {
        $this->assertDatabaseHas('audit_logs', [
            'event' => $event,
            'actor_user_id' => $admin->id,
        ]);
    }
});

test('product archival preserves product and price history records', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $history = ProductPriceHistory::factory()->create(['product_id' => $product->id]);

    $this->actingAs($admin)
        ->post(route('admin.products.archive', $product))
        ->assertRedirect(route('products.index'));

    expect($product->refresh()->trashed())->toBeTrue()
        ->and(ProductPriceHistory::query()->whereKey($history->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.products.restore', $product->id))
        ->assertRedirect(route('products.index'));

    expect($product->refresh()->trashed())->toBeFalse();

    $events = AuditLog::query()
        ->where('auditable_id', $product->id)
        ->pluck('event')
        ->all();

    expect($events)->toContain('product.archived')
        ->and($events)->toContain('product.restored');
});

test('product deactivate and reactivate operations are audited without archiving', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['is_active' => true]);

    $this->actingAs($admin)->post(route('admin.products.deactivate', $product))->assertRedirect(route('products.index'));

    expect($product->refresh()->is_active)->toBeFalse()
        ->and($product->trashed())->toBeFalse();

    $this->actingAs($admin)->post(route('admin.products.reactivate', $product))->assertRedirect(route('products.index'));

    expect($product->refresh()->is_active)->toBeTrue()
        ->and($product->trashed())->toBeFalse();

    foreach (['product.deactivated', 'product.reactivated'] as $event) {
        $this->assertDatabaseHas('audit_logs', [
            'event' => $event,
            'actor_user_id' => $admin->id,
            'auditable_id' => $product->id,
        ]);
    }
});
