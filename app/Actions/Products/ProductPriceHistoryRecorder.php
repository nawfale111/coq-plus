<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\User;
use Carbon\CarbonInterface;

class ProductPriceHistoryRecorder
{
    public function record(Product $product, string $referencePrice, User $actor, CarbonInterface $effectiveAt): ProductPriceHistory
    {
        /** @var ProductPriceHistory $history */
        $history = ProductPriceHistory::query()->create([
            'product_id' => $product->id,
            'actor_user_id' => $actor->id,
            'reference_price' => $referencePrice,
            'effective_at' => $effectiveAt,
        ]);

        return $history;
    }
}
