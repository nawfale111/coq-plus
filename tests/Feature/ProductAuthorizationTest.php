<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;

test('admin product mutation routes require authentication', function () {
    $product = Product::factory()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->post(route('admin.products.store'), validProductPayload($category, $unit))
        ->assertRedirect(route('login'));
    $this->patch(route('admin.products.update', $product), validProductPayload($category, $unit))
        ->assertRedirect(route('login'));
    $this->post(route('admin.products.deactivate', $product))
        ->assertRedirect(route('login'));
    $this->post(route('admin.products.reactivate', $product))
        ->assertRedirect(route('login'));
    $this->post(route('admin.products.archive', $product))
        ->assertRedirect(route('login'));
    $this->get(route('admin.products.price-history', $product))
        ->assertRedirect(route('login'));
});

test('commercial users cannot mutate product catalogue data', function () {
    $commercial = User::factory()->commercial()->create();
    $product = Product::factory()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->actingAs($commercial)
        ->post(route('admin.products.store'), validProductPayload($category, $unit))
        ->assertForbidden();
    $this->actingAs($commercial)
        ->patch(route('admin.products.update', $product), validProductPayload($category, $unit))
        ->assertForbidden();
    $this->actingAs($commercial)
        ->post(route('admin.products.deactivate', $product))
        ->assertForbidden();
    $this->actingAs($commercial)
        ->post(route('admin.products.archive', $product))
        ->assertForbidden();
    $this->actingAs($commercial)
        ->get(route('admin.products.price-history', $product))
        ->assertForbidden();
});

test('users without roles cannot mutate product catalogue data', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.products.store'), validProductPayload($category, $unit))
        ->assertForbidden();
    $this->actingAs($user)
        ->patch(route('admin.products.update', $product), validProductPayload($category, $unit))
        ->assertForbidden();
    $this->actingAs($user)
        ->get(route('admin.products.price-history', $product))
        ->assertForbidden();
});

test('admin-only category and product unit mutations deny commercial users', function () {
    $commercial = User::factory()->commercial()->create();
    $category = Category::factory()->create();
    $unit = ProductUnit::factory()->create();

    $this->actingAs($commercial)
        ->post(route('admin.categories.store'), ['name' => 'Nouveau'])
        ->assertForbidden();
    $this->actingAs($commercial)
        ->post(route('admin.categories.archive', $category))
        ->assertForbidden();
    $this->actingAs($commercial)
        ->post(route('admin.product-units.store'), ['name' => 'Caisse'])
        ->assertForbidden();
    $this->actingAs($commercial)
        ->post(route('admin.product-units.archive', $unit))
        ->assertForbidden();
});
