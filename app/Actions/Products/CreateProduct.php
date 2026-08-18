<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\BusinessMath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreateProduct
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ProductPriceHistoryRecorder $priceHistoryRecorder,
    ) {}

    /**
     * @param  array{name: string, category_id: int|string, product_unit_id: int|string, reference_price: int|string, is_active: bool|int|string, suivi_stock: bool|int|string}  $input
     */
    public function create(array $input, User $actor, ?Request $request = null): Product
    {
        return DB::transaction(function () use ($input, $actor, $request): Product {
            $referencePrice = BusinessMath::roundMoney((string) $input['reference_price']);

            /** @var Product $product */
            $product = Product::query()->create([
                'name' => trim((string) $input['name']),
                'category_id' => (int) $input['category_id'],
                'product_unit_id' => (int) $input['product_unit_id'],
                'reference_price' => $referencePrice,
                'is_active' => (bool) $input['is_active'],
                'suivi_stock' => (bool) $input['suivi_stock'],
            ]);

            $effectiveAt = now();

            $this->priceHistoryRecorder->record($product, $referencePrice, $actor, $effectiveAt);

            $this->auditLogger->record(
                event: 'product.created',
                actor: $actor,
                auditable: $product,
                afterData: self::auditData($product),
                metadata: [
                    'initial_reference_price' => $referencePrice,
                    'effective_at' => $effectiveAt->toISOString(),
                ],
                request: $request,
            );

            return $product;
        });
    }

    /**
     * @return array{id: int, name: string, category_id: int, product_unit_id: int, reference_price: string, is_active: bool, suivi_stock: bool}
     */
    public static function auditData(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'category_id' => $product->category_id,
            'product_unit_id' => $product->product_unit_id,
            'reference_price' => $product->reference_price,
            'is_active' => $product->is_active,
            'suivi_stock' => $product->suivi_stock,
        ];
    }
}
