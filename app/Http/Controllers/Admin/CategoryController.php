<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var Category $category */
        $category = Category::query()->create([
            'name' => trim((string) $request->validated('name')),
        ]);

        $auditLogger->record(
            event: 'category.created',
            actor: $this->actor($request),
            auditable: $category,
            afterData: $this->auditData($category),
            request: $request,
        );

        return to_route('products.index');
    }

    public function update(UpdateCategoryRequest $request, Category $category, AuditLogger $auditLogger): RedirectResponse
    {
        $beforeData = $this->auditData($category);

        $category->update([
            'name' => trim((string) $request->validated('name')),
        ]);

        $auditLogger->record(
            event: 'category.updated',
            actor: $this->actor($request),
            auditable: $category,
            beforeData: $beforeData,
            afterData: $this->auditData($category),
            request: $request,
        );

        return to_route('products.index');
    }

    public function archive(Request $request, Category $category, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->actor($request);

        abort_unless($actor?->can('admin-only'), 403);

        if ($category->products()->exists()) {
            throw ValidationException::withMessages([
                'category' => __('A category with active catalogue products cannot be archived.'),
            ]);
        }

        $beforeData = $this->auditData($category);
        $category->delete();

        $auditLogger->record(
            event: 'category.archived',
            actor: $actor,
            auditable: $category,
            beforeData: $beforeData,
            afterData: $this->auditData($category),
            request: $request,
        );

        return to_route('products.index');
    }

    public function restore(Request $request, int $category, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $this->actor($request);

        abort_unless($actor?->can('admin-only'), 403);

        /** @var Category $categoryModel */
        $categoryModel = Category::withTrashed()->findOrFail($category);
        $beforeData = $this->auditData($categoryModel);
        $categoryModel->restore();

        $auditLogger->record(
            event: 'category.restored',
            actor: $actor,
            auditable: $categoryModel,
            beforeData: $beforeData,
            afterData: $this->auditData($categoryModel),
            request: $request,
        );

        return to_route('products.index');
    }

    /**
     * @return array{id: int, name: string, deleted_at: string|null}
     */
    private function auditData(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'deleted_at' => $category->deleted_at?->toISOString(),
        ];
    }

    private function actor(Request $request): ?User
    {
        $actor = $request->user();

        return $actor instanceof User ? $actor : null;
    }
}
