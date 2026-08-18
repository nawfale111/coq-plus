<?php

namespace App\Http\Requests\Products;

use App\Models\User;
use App\Support\BusinessMath;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ListProductsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && ($user->isAdmin() || $user->isCommercial());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'unit' => ['nullable', 'integer', Rule::exists('product_units', 'id')->whereNull('deleted_at')],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
            'lifecycle' => ['nullable', Rule::in(['current', 'archived', 'all'])],
            'stock' => ['nullable', Rule::in(['tracked', 'untracked', 'all'])],
            'min_price' => ['nullable', 'string', 'regex:/^\d{1,13}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0{1,2})?$/'],
            'max_price' => ['nullable', 'string', 'regex:/^\d{1,13}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0{1,2})?$/'],
            'sort' => ['nullable', Rule::in(['name', 'reference_price', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('min_price') || $validator->errors()->has('max_price')) {
                return;
            }

            $minPrice = $this->input('min_price');
            $maxPrice = $this->input('max_price');

            if ($minPrice === null || $maxPrice === null || $minPrice === '' || $maxPrice === '') {
                return;
            }

            if (BigDecimal::of((string) $minPrice)->isGreaterThan(BigDecimal::of((string) $maxPrice))) {
                $validator->errors()->add('min_price', __('The minimum reference price must not exceed the maximum reference price.'));
            }
        });
    }

    /**
     * @return array{min_price: string|null, max_price: string|null}
     */
    public function normalizedPriceFilters(): array
    {
        $validated = $this->validated();

        return [
            'min_price' => isset($validated['min_price']) ? BusinessMath::roundMoney((string) $validated['min_price']) : null,
            'max_price' => isset($validated['max_price']) ? BusinessMath::roundMoney((string) $validated['max_price']) : null,
        ];
    }

    public function lifecycleFilter(): string
    {
        $validated = $this->validated();
        $user = $this->user();

        if (! $user instanceof User || ! $user->can('admin-only')) {
            return 'current';
        }

        return (string) ($validated['lifecycle'] ?? 'current');
    }

    public function sortColumn(): string
    {
        $validated = $this->validated();

        return match ($validated['sort'] ?? 'name') {
            'reference_price' => 'reference_price',
            'created_at' => 'created_at',
            default => 'name',
        };
    }

    public function sortKey(): string
    {
        $validated = $this->validated();

        return (string) ($validated['sort'] ?? 'name');
    }

    /**
     * @return 'asc'|'desc'
     */
    public function sortDirection(): string
    {
        $validated = $this->validated();

        return ($validated['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
    }
}
