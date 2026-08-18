<?php

namespace App\Http\Controllers;

use App\Http\Requests\Products\ListProductsRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(ListProductsRequest $request): Response
    {
        $actor = $request->user();
        $canManageProducts = $actor instanceof User && $actor->can('admin-only');
        $validated = $request->validated();
        $priceFilters = $request->normalizedPriceFilters();
        $lifecycle = $request->lifecycleFilter();

        $products = Product::query()
            ->with(['category:id,name,deleted_at', 'unit:id,name,deleted_at'])
            ->when(
                $canManageProducts && $lifecycle === 'archived',
                fn ($query) => $query->onlyTrashed()
            )
            ->when(
                $canManageProducts && $lifecycle === 'all',
                fn ($query) => $query->withTrashed()
            )
            ->when(! $canManageProducts, fn ($query) => $query->where('is_active', true))
            ->when(
                isset($validated['search']),
                fn ($query) => $query->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $validated['search']).'%')
            )
            ->when(isset($validated['category']), fn ($query) => $query->where('category_id', (int) $validated['category']))
            ->when(isset($validated['unit']), fn ($query) => $query->where('product_unit_id', (int) $validated['unit']))
            ->when(
                $canManageProducts && ($validated['status'] ?? null) === 'active',
                fn ($query) => $query->where('is_active', true)
            )
            ->when(
                $canManageProducts && ($validated['status'] ?? null) === 'inactive',
                fn ($query) => $query->where('is_active', false)
            )
            ->when(($validated['stock'] ?? null) === 'tracked', fn ($query) => $query->where('suivi_stock', true))
            ->when(($validated['stock'] ?? null) === 'untracked', fn ($query) => $query->where('suivi_stock', false))
            ->when($priceFilters['min_price'] !== null, fn ($query) => $query->where('reference_price', '>=', $priceFilters['min_price']))
            ->when($priceFilters['max_price'] !== null, fn ($query) => $query->where('reference_price', '<=', $priceFilters['max_price']))
            ->orderBy($request->sortColumn(), $request->sortDirection())
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category_id' => $product->category_id,
                'category_name' => $product->category?->name,
                'product_unit_id' => $product->product_unit_id,
                'product_unit_name' => $product->unit?->name,
                'reference_price' => $product->reference_price,
                'is_active' => $product->is_active,
                'suivi_stock' => $product->suivi_stock,
                'updated_at' => $product->updated_at?->toISOString(),
                'created_at' => $product->created_at?->toISOString(),
                'deleted_at' => $canManageProducts ? $product->deleted_at?->toISOString() : null,
            ]);

        return Inertia::render('products/index', [
            'products' => $products,
            'filters' => [
                'search' => $validated['search'] ?? '',
                'category' => isset($validated['category']) ? (string) $validated['category'] : '',
                'unit' => isset($validated['unit']) ? (string) $validated['unit'] : '',
                'status' => $canManageProducts ? ($validated['status'] ?? 'all') : 'active',
                'lifecycle' => $canManageProducts ? $lifecycle : 'current',
                'stock' => $validated['stock'] ?? 'all',
                'min_price' => $priceFilters['min_price'] ?? '',
                'max_price' => $priceFilters['max_price'] ?? '',
                'sort' => $request->sortKey(),
                'direction' => $request->sortDirection(),
            ],
            'categories' => Category::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get(),
            'productUnits' => ProductUnit::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get(),
            'adminCategories' => $canManageProducts
                ? Category::withTrashed()
                    ->select(['id', 'name', 'deleted_at'])
                    ->orderBy('name')
                    ->get()
                    ->map(fn (Category $category): array => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'deleted_at' => $category->deleted_at?->toISOString(),
                    ])
                : [],
            'adminProductUnits' => $canManageProducts
                ? ProductUnit::withTrashed()
                    ->select(['id', 'name', 'deleted_at'])
                    ->orderBy('name')
                    ->get()
                    ->map(fn (ProductUnit $unit): array => [
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'deleted_at' => $unit->deleted_at?->toISOString(),
                    ])
                : [],
            'canManageProducts' => $canManageProducts,
        ]);
    }
}
