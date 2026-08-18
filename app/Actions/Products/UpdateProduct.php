<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\BusinessMath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpdateProduct
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ProductPriceHistoryRecorder $priceHistoryRecorder,
    ) {}

    /**
     * @param  array{name: string, category_id: int|string, product_unit_id: int|string, reference_price: int|string, is_active: bool|int|string, suivi_stock: bool|int|string}  $input
     */
    public function update(Product $product, array $input, User $actor, ?Request $request = null): Product
    {
        return DB::transaction(function () use ($product, $input, $actor, $request): Product {
            $beforeData = CreateProduct::auditData($product);
            $referencePrice = BusinessMath::roundMoney((string) $input['reference_price']);
            $priceChanged = $referencePrice !== $product->reference_price;

            $product->fill([
                'name' => trim((string) $input['name']),
                'category_id' => (int) $input['category_id'],
                'product_unit_id' => (int) $input['product_unit_id'],
                'reference_price' => $referencePrice,
                'is_active' => (bool) $input['is_active'],
                'suivi_stock' => (bool) $input['suivi_stock'],
            ]);
            $product->save();

            $effectiveAt = now();

            if ($priceChanged) {
                $this->priceHistoryRecorder->record($product, $referencePrice, $actor, $effectiveAt);
            }

            $this->auditLogger->record(
                event: $priceChanged ? 'product.reference_price_changed' : 'product.updated',
                actor: $actor,
                auditable: $product,
                beforeData: $beforeData,
                afterData: CreateProduct::auditData($product),
                metadata: $priceChanged ? [
                    'previous_reference_price' => $beforeData['reference_price'],
                    'new_reference_price' => $referencePrice,
                    'effective_at' => $effectiveAt->toISOString(),
                ] : null,
                request: $request,
            );

            return $product;
        });
    }
}
