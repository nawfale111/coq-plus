<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('admin-only');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'product_unit_id' => ['required', 'integer', Rule::exists('product_units', 'id')->whereNull('deleted_at')],
            'reference_price' => ['required', 'string', 'regex:/^\d{1,13}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0{1,2})?$/'],
            'is_active' => ['required', 'boolean'],
            'suivi_stock' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array{name: string, category_id: int, product_unit_id: int, reference_price: string, is_active: bool, suivi_stock: bool}
     */
    public function productData(): array
    {
        $validated = $this->validated();

        return [
            'name' => (string) $validated['name'],
            'category_id' => (int) $validated['category_id'],
            'product_unit_id' => (int) $validated['product_unit_id'],
            'reference_price' => (string) $validated['reference_price'],
            'is_active' => $this->boolean('is_active'),
            'suivi_stock' => $this->boolean('suivi_stock'),
        ];
    }
}
