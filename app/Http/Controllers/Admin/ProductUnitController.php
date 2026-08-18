<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductUnitRequest;
use App\Http\Requests\Admin\UpdateProductUnitRequest;
use App\Models\ProductUnit;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductUnitController extends Controller
{
    public function store(StoreProductUnitRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var ProductUnit $unit */
        $unit = ProductUnit::query()->create([
            'name' => trim((string) $request->validated('name')),
        ]);

        $auditLogger->record(
            event: 'product_unit.created',
            actor: $this->actor($request),
            auditable: $unit,
            afterData: $this->auditData($unit),
            request: $request,
        );

        return to_route('products.index');
    }

    public function update(UpdateProductUnitRequest $request, ProductUnit $productUnit, AuditLogger $auditLogger): RedirectResponse
    {
        $beforeData = $this->auditData($productUnit);

        $productUnit->update([
            'name' => trim((string) $request->validated('name')),
        ]);

        $auditLogger->record(
            event: 'product_unit.updated',
            actor: $this->actor($request),
            auditable: $productUnit,
            beforeData: $beforeData,
            afterData: $this->auditData($productUnit),
            request: $request,
        );

        return to_route('products.index');
    }

    public function archive(Request $request, ProductUnit $productUnit, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->actor($request);

        abort_unless($actor?->can('admin-only'), 403);

        if ($productUnit->products()->exists()) {
            throw ValidationException::withMessages([
                'product_unit' => __('A product unit with active catalogue products cannot be archived.'),
            ]);
        }

        $beforeData = $this->auditData($productUnit);
        $productUnit->delete();

        $auditLogger->record(
            event: 'product_unit.archived',
            actor: $actor,
            auditable: $productUnit,
            beforeData: $beforeData,
            afterData: $this->auditData($productUnit),
            request: $request,
        );

        return to_route('products.index');
    }

    public function restore(Request $request, int $productUnit, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->actor($request);

        abort_unless($actor?->can('admin-only'), 403);

        /** @var ProductUnit $unit */
        $unit = ProductUnit::withTrashed()->findOrFail($productUnit);
        $beforeData = $this->auditData($unit);
        $unit->restore();

        $auditLogger->record(
            event: 'product_unit.restored',
            actor: $actor,
            auditable: $unit,
            beforeData: $beforeData,
            afterData: $this->auditData($unit),
            request: $request,
        );

        return to_route('products.index');
    }

    /**
     * @return array{id: int, name: string, deleted_at: string|null}
     */
    private function auditData(ProductUnit $unit): array
    {
        return [
            'id' => $unit->id,
            'name' => $unit->name,
            'deleted_at' => $unit->deleted_at?->toISOString(),
        ];
    }

    private function actor(Request $request): ?User
    {
        $actor = $request->user();

        return $actor instanceof User ? $actor : null;
    }
}
