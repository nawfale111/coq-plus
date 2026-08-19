<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductUnitController as AdminProductUnitController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ExternalClientController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StandardClientController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::get('products', [ProductController::class, 'index'])->name('products.index');

    Route::get('standard-clients', [StandardClientController::class, 'index'])->name('standard-clients.index');
    Route::post('standard-clients', [StandardClientController::class, 'store'])->name('standard-clients.store');
    Route::patch('standard-clients/{standardClient}', [StandardClientController::class, 'update'])->name('standard-clients.update');
    Route::post('standard-clients/{standardClient}/archive', [StandardClientController::class, 'archive'])->name('standard-clients.archive');
    Route::post('standard-clients/{standardClient}/restore', [StandardClientController::class, 'restore'])
        ->withTrashed()
        ->name('standard-clients.restore');

    Route::get('external-clients', [ExternalClientController::class, 'index'])->name('external-clients.index');
    Route::post('external-clients', [ExternalClientController::class, 'store'])->name('external-clients.store');
    // Archived records are resolved so authorization runs before lifecycle
    // state can be inferred from the response status.
    Route::patch('external-clients/{externalClient}', [ExternalClientController::class, 'update'])
        ->withTrashed()
        ->name('external-clients.update');
    Route::post('external-clients/{externalClient}/archive', [ExternalClientController::class, 'archive'])
        ->withTrashed()
        ->name('external-clients.archive');
    Route::post('external-clients/{externalClient}/restore', [ExternalClientController::class, 'restore'])
        ->withTrashed()
        ->name('external-clients.restore');
});

Route::middleware(['auth', 'can:admin-only'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');

        Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::patch('categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::post('categories/{category}/archive', [AdminCategoryController::class, 'archive'])->name('categories.archive');
        Route::post('categories/{category}/restore', [AdminCategoryController::class, 'restore'])->name('categories.restore');

        Route::post('product-units', [AdminProductUnitController::class, 'store'])->name('product-units.store');
        Route::patch('product-units/{productUnit}', [AdminProductUnitController::class, 'update'])->name('product-units.update');
        Route::post('product-units/{productUnit}/archive', [AdminProductUnitController::class, 'archive'])->name('product-units.archive');
        Route::post('product-units/{productUnit}/restore', [AdminProductUnitController::class, 'restore'])->name('product-units.restore');

        Route::post('products', [AdminProductController::class, 'store'])->name('products.store');
        Route::patch('products/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::post('products/{product}/deactivate', [AdminProductController::class, 'deactivate'])->name('products.deactivate');
        Route::post('products/{product}/reactivate', [AdminProductController::class, 'reactivate'])->name('products.reactivate');
        Route::post('products/{product}/archive', [AdminProductController::class, 'archive'])->name('products.archive');
        Route::post('products/{product}/restore', [AdminProductController::class, 'restore'])->name('products.restore');
        Route::get('products/{product}/price-history', [AdminProductController::class, 'priceHistory'])->name('products.price-history');
    });

require __DIR__.'/settings.php';
