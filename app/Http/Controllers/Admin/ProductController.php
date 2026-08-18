<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\CreateProduct;
use App\Actions\Products\UpdateProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function store(StoreProductRequest $request, CreateProduct $createProduct): RedirectResponse
    {
        $actor = $this->adminActor($request);

        $createProduct->create($request->productData(), $actor, $request);

        return to_route('products.index');
    }

    public function update(UpdateProductRequest $request, Product $product, UpdateProduct $updateProduct): RedirectResponse
    {
        $actor = $this->adminActor($request);

        $updateProduct->update($product, $request->productData(), $actor, $request);

        return to_route('products.index');
    }

    public function deactivate(Request $request, Product $product, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->adminActor($request);

        $beforeData = CreateProduct::auditData($product);

        $product->forceFill(['is_active' => false])->save();

        $auditLogger->record(
            event: 'product.deactivated',
            actor: $actor,
            auditable: $product,
            beforeData: $beforeData,
            afterData: CreateProduct::auditData($product),
            request: $request,
        );

        return to_route('products.index');
    }

    public function reactivate(Request $request, Product $product, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->adminActor($request);

        $beforeData = CreateProduct::auditData($product);

        $product->forceFill(['is_active' => true])->save();

        $auditLogger->record(
            event: 'product.reactivated',
            actor: $actor,
            auditable: $product,
            beforeData: $beforeData,
            afterData: CreateProduct::auditData($product),
            request: $request,
        );

        return to_route('products.index');
    }

    public function archive(Request $request, Product $product, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->adminActor($request);

        $beforeData = CreateProduct::auditData($product);

        $product->delete();

        $auditLogger->record(
            event: 'product.archived',
            actor: $actor,
            auditable: $product,
            beforeData: $beforeData,
            afterData: CreateProduct::auditData($product),
            request: $request,
        );

        return to_route('products.index');
    }

    public function restore(Request $request, int $product, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->adminActor($request);

        /** @var Product $productModel */
        $productModel = Product::withTrashed()->findOrFail($product);
        $beforeData = CreateProduct::auditData($productModel);

        $productModel->restore();

        $auditLogger->record(
            event: 'product.restored',
            actor: $actor,
            auditable: $productModel,
            beforeData: $beforeData,
            afterData: CreateProduct::auditData($productModel),
            request: $request,
        );

        return to_route('products.index');
    }

    public function priceHistory(Request $request, Product $product): Response
    {
        $actor = $this->adminActor($request);

        return Inertia::render('products/price-history', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'reference_price' => $product->reference_price,
            ],
            'histories' => ProductPriceHistory::query()
                ->with('actor:id,name')
                ->whereBelongsTo($product)
                ->orderByDesc('effective_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (ProductPriceHistory $history): array => [
                    'id' => $history->id,
                    'reference_price' => $history->reference_price,
                    'effective_at' => $history->effective_at->toISOString(),
                    'actor_name' => $history->actor?->name,
                ]),
        ]);
    }

    private function adminActor(Request $request): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User && $actor->can('admin-only'), 403);

        return $actor;
    }
}
