<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests cannot access the product catalogue', function () {
    $this->get(route('products.index'))
        ->assertRedirect(route('login'));
});

test('users without roles cannot access the product catalogue', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('products.index'))
        ->assertForbidden();
});

test('commercial users can read active catalogue products', function () {
    $commercial = User::factory()->commercial()->create();
    $category = Category::factory()->create(['name' => 'Poulet']);
    $unit = ProductUnit::factory()->create(['name' => 'Kg']);
    $activeProduct = Product::factory()->create([
        'category_id' => $category->id,
        'product_unit_id' => $unit->id,
        'name' => 'Poulet entier',
        'reference_price' => '25.50',
        'is_active' => true,
        'suivi_stock' => true,
    ]);
    Product::factory()->inactive()->create([
        'category_id' => $category->id,
        'product_unit_id' => $unit->id,
        'name' => 'Produit inactif',
    ]);

    $this->actingAs($commercial)
        ->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->where('canManageProducts', false)
            ->has('products.data', 1)
            ->where('products.data.0.id', $activeProduct->id)
            ->where('products.data.0.name', 'Poulet entier')
            ->where('products.data.0.reference_price', '25.50')
            ->where('products.data.0.is_active', true)
            ->has('categories', 1)
            ->has('productUnits', 1)
            ->where('adminCategories', [])
            ->where('adminProductUnits', [])
        );
});

test('commercial catalogue reads do not expose inactive products through filters', function () {
    $commercial = User::factory()->commercial()->create();

    Product::factory()->inactive()->create(['name' => 'Masqué']);

    $this->actingAs($commercial)
        ->get(route('products.index', ['status' => 'all']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 0)
            ->where('filters.status', 'active')
        );
});

test('commercial catalogue reads do not expose archived products through query manipulation', function () {
    $commercial = User::factory()->commercial()->create();
    $archivedProduct = Product::factory()->create([
        'name' => 'Produit archivé',
        'is_active' => true,
    ]);
    $archivedProduct->delete();

    foreach (['archived', 'all'] as $lifecycle) {
        $this->actingAs($commercial)
            ->get(route('products.index', ['lifecycle' => $lifecycle, 'status' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 0)
                ->where('filters.lifecycle', 'current')
                ->where('filters.status', 'active')
            );
    }
});

test('admins can read inactive products when explicitly filtered', function () {
    $admin = User::factory()->admin()->create();
    $inactiveProduct = Product::factory()->inactive()->create(['name' => 'Archive commerciale']);

    $this->actingAs($admin)
        ->get(route('products.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageProducts', true)
            ->has('products.data', 1)
            ->where('products.data.0.id', $inactiveProduct->id)
            ->where('products.data.0.is_active', false)
        );
});

test('admins can include and restore archived products through the catalogue', function () {
    $admin = User::factory()->admin()->create();
    $archivedProduct = Product::factory()->create(['name' => 'Produit restaurable']);
    $archivedProduct->delete();

    $this->actingAs($admin)
        ->get(route('products.index', ['lifecycle' => 'archived']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $archivedProduct->id)
            ->whereNot('products.data.0.deleted_at', null)
            ->where('filters.lifecycle', 'archived')
        );

    $this->actingAs($admin)
        ->post(route('admin.products.restore', $archivedProduct->id))
        ->assertRedirect(route('products.index'));

    expect($archivedProduct->refresh()->trashed())->toBeFalse();
});

test('catalogue filters are validated', function () {
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($commercial)
        ->get(route('products.index', ['stock' => 'invalid']))
        ->assertSessionHasErrors('stock');
});

test('catalogue price filters support minimum maximum and bounded ranges', function () {
    $commercial = User::factory()->commercial()->create();

    Product::factory()->create(['name' => 'Bas', 'reference_price' => '10.00']);
    Product::factory()->create(['name' => 'Milieu', 'reference_price' => '20.00']);
    Product::factory()->create(['name' => 'Haut', 'reference_price' => '30.00']);

    $this->actingAs($commercial)
        ->get(route('products.index', ['min_price' => '20']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 2)
            ->where('filters.min_price', '20.00')
        );

    $this->actingAs($commercial)
        ->get(route('products.index', ['max_price' => '20.00']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 2));

    $this->actingAs($commercial)
        ->get(route('products.index', ['min_price' => '11.00', 'max_price' => '29.00']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Milieu')
        );
});

test('catalogue price filters reject invalid ranges and decimals', function (array $filters, string $errorKey) {
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($commercial)
        ->get(route('products.index', $filters))
        ->assertSessionHasErrors($errorKey);
})->with([
    'minimum greater than maximum' => [['min_price' => '20.00', 'max_price' => '10.00'], 'min_price'],
    'invalid minimum decimal' => [['min_price' => '0.00'], 'min_price'],
    'over-precision maximum decimal' => [['max_price' => '10.999'], 'max_price'],
]);

test('catalogue sorting supports explicit safe fields and directions', function () {
    $commercial = User::factory()->commercial()->create();

    Product::factory()->create([
        'name' => 'B Produit',
        'reference_price' => '10.00',
        'created_at' => now()->subDays(2),
    ]);
    Product::factory()->create([
        'name' => 'A Produit',
        'reference_price' => '20.00',
        'created_at' => now()->subDay(),
    ]);
    Product::factory()->create([
        'name' => 'C Produit',
        'reference_price' => '30.00',
        'created_at' => now(),
    ]);

    $this->actingAs($commercial)
        ->get(route('products.index', ['sort' => 'name', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('products.data.0.name', 'A Produit'));

    $this->actingAs($commercial)
        ->get(route('products.index', ['sort' => 'reference_price', 'direction' => 'desc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('products.data.0.name', 'C Produit'));

    $this->actingAs($commercial)
        ->get(route('products.index', ['sort' => 'created_at', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('products.data.0.name', 'B Produit'));
});

test('catalogue sorting rejects unsupported fields and directions', function (array $filters, string $errorKey) {
    $commercial = User::factory()->commercial()->create();

    $this->actingAs($commercial)
        ->get(route('products.index', $filters))
        ->assertSessionHasErrors($errorKey);
})->with([
    'unsupported sort field' => [['sort' => 'deleted_at'], 'sort'],
    'unsupported direction' => [['direction' => 'drop table products'], 'direction'],
]);
