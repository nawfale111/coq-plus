<?php

namespace Database\Factories;

use App\Models\ExternalClient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExternalClient>
 */
class ExternalClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
        ];
    }

    /**
     * Indicate that the external client is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'deleted_at' => now(),
        ]);
    }
}
