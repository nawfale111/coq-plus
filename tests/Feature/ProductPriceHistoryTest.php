<?php

use App\Actions\Products\ProductPriceHistoryRecorder;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('creating a product creates the initial price history and audit entry transactionally', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), validProductPayload($category, $unit, [
            'name' => 'Produit initial',
            'reference_price' => '42.10',
        ]))
        ->assertRedirect(route('products.index'));

    $product = Product::query()->where('name', 'Produit initial')->firstOrFail();

    expect($product->reference_price)->toBe('42.10');

    $history = ProductPriceHistory::query()->whereBelongsTo($product)->firstOrFail();

    expect($history->reference_price)->toBe('42.10')
        ->and($history->actor_user_id)->toBe($admin->id)
        ->and($history->effective_at)->not->toBeNull();

    $auditLog = AuditLog::query()
        ->where('event', 'product.created')
        ->where('actor_user_id', $admin->id)
        ->where('auditable_id', $product->id)
        ->firstOrFail();

    expect($auditLog->after_data)->toMatchArray([
        'name' => 'Produit initial',
        'reference_price' => '42.10',
    ]);
});

test('initial product creation rolls back if price history persistence fails', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->mock(ProductPriceHistoryRecorder::class, function ($mock): void {
        $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('history failed'));
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($admin)->post(route('admin.products.store'), validProductPayload($category, $unit, [
        'name' => 'Produit rollback',
        'reference_price' => '42.10',
    ])))->toThrow(RuntimeException::class, 'history failed');

    expect(Product::query()->where('name', 'Produit rollback')->exists())->toBeFalse()
        ->and(ProductPriceHistory::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('event', 'product.created')->exists())->toBeFalse();
});

test('changing reference price updates current product price and appends immutable history', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['reference_price' => '10.00']);
    ProductPriceHistory::factory()->create([
        'product_id' => $product->id,
        'actor_user_id' => $admin->id,
        'reference_price' => '10.00',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.products.update', $product), validProductPayload($product->category, $product->unit, [
            'name' => $product->name,
            'reference_price' => '12.25',
        ]))
        ->assertRedirect(route('products.index'));

    $product->refresh();

    expect($product->reference_price)->toBe('12.25')
        ->and(ProductPriceHistory::query()->whereBelongsTo($product)->count())->toBe(2);

    $latest = ProductPriceHistory::query()->whereBelongsTo($product)->latest('id')->firstOrFail();

    expect($latest->reference_price)->toBe('12.25')
        ->and($latest->actor_user_id)->toBe($admin->id);

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'product.reference_price_changed',
        'auditable_id' => $product->id,
    ]);
});

test('price change rolls back if price history persistence fails after current price mutation', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['reference_price' => '10.00']);
    ProductPriceHistory::factory()->create([
        'product_id' => $product->id,
        'actor_user_id' => $admin->id,
        'reference_price' => '10.00',
    ]);

    $this->mock(ProductPriceHistoryRecorder::class, function ($mock): void {
        $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('history failed'));
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($admin)->patch(route('admin.products.update', $product), validProductPayload($product->category, $product->unit, [
        'reference_price' => '12.25',
    ])))->toThrow(RuntimeException::class, 'history failed');

    expect($product->refresh()->reference_price)->toBe('10.00')
        ->and(ProductPriceHistory::query()->whereBelongsTo($product)->count())->toBe(1)
        ->and(AuditLog::query()->where('event', 'product.reference_price_changed')->exists())->toBeFalse();
});

test('updating a product without effective price change does not add history', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['reference_price' => '10.00']);
    ProductPriceHistory::factory()->create([
        'product_id' => $product->id,
        'reference_price' => '10.00',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.products.update', $product), validProductPayload($product->category, $product->unit, [
            'name' => 'Même prix',
            'reference_price' => '10',
        ]))
        ->assertRedirect(route('products.index'));

    expect(ProductPriceHistory::query()->whereBelongsTo($product)->count())->toBe(1)
        ->and($product->refresh()->reference_price)->toBe('10.00');

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'product.updated',
        'auditable_id' => $product->id,
    ]);
});

test('product price validation rejects zero negative and over-precision values', function (string $invalidPrice) {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->actingAs($admin)
        ->from(route('products.index'))
        ->post(route('admin.products.store'), validProductPayload($category, $unit, [
            'reference_price' => $invalidPrice,
        ]))
        ->assertRedirect(route('products.index'))
        ->assertSessionHasErrors('reference_price');

    expect(Product::query()->count())->toBe(0)
        ->and(ProductPriceHistory::query()->count())->toBe(0);
})->with(['0', '0.00', '-1.00', '10.999', '10000000000000.00']);

test('price history entries cannot be mutated or deleted through ordinary eloquent flows', function () {
    $history = ProductPriceHistory::factory()->create(['reference_price' => '10.00']);

    expect($history->update(['reference_price' => '12.00']))->toBeFalse()
        ->and($history->delete())->toBeFalse()
        ->and($history->refresh()->reference_price)->toBe('10.00');
});

test('admin can view product price history', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['name' => 'Produit historique', 'reference_price' => '10.00']);
    ProductPriceHistory::factory()->create([
        'product_id' => $product->id,
        'actor_user_id' => $admin->id,
        'reference_price' => '10.00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.products.price-history', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/price-history')
            ->where('product.name', 'Produit historique')
            ->has('histories', 1)
            ->where('histories.0.reference_price', '10.00')
            ->where('histories.0.actor_name', $admin->name)
        );
});

test('database rejects products referencing missing category or unit records', function () {
    expect(fn () => DB::table('products')->insert([
        'category_id' => 999999,
        'product_unit_id' => 999999,
        'name' => 'Invalid FK',
        'reference_price' => '10.00',
        'is_active' => true,
        'suivi_stock' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('mysql positive price checks reject non-positive product and history prices', function () {
    if (DB::getDriverName() !== 'mysql') {
        $this->markTestSkipped('MySQL CHECK constraints are verified through the local MySQL integration path.');
    }

    $product = Product::factory()->create();

    expect(fn () => DB::table('products')->insert([
        'category_id' => $product->category_id,
        'product_unit_id' => $product->product_unit_id,
        'name' => 'Invalid price',
        'reference_price' => '0.00',
        'is_active' => true,
        'suivi_stock' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('product_price_histories')->insert([
        'product_id' => $product->id,
        'actor_user_id' => null,
        'reference_price' => '0.00',
        'effective_at' => now(),
        'created_at' => now(),
    ]))->toThrow(QueryException::class);
});
