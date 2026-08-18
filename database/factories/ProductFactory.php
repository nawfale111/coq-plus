<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'product_unit_id' => ProductUnit::factory(),
            'name' => fake()->words(3, true),
            'reference_price' => fake()->numberBetween(1, 999).'.00',
            'is_active' => true,
            'suivi_stock' => true,
        ];
    }

    /**
     * Indicate that the product is inactive for normal commercial selection.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
