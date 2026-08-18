<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductPriceHistory>
 */
class ProductPriceHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'actor_user_id' => User::factory()->admin(),
            'reference_price' => fake()->numberBetween(1, 999).'.00',
            'effective_at' => now(),
        ];
    }
}
