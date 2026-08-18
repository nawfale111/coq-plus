<?php

namespace Database\Factories;

use App\Models\StandardClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StandardClient>
 */
class StandardClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'commercial_id' => User::factory()->commercial(),
            'name' => fake()->company(),
        ];
    }

    /**
     * Assign the standard client to a specific commercial owner.
     */
    public function ownedBy(User $commercial): static
    {
        return $this->state(fn (array $attributes) => [
            'commercial_id' => $commercial->id,
        ]);
    }

    /**
     * Indicate that the standard client is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'deleted_at' => now(),
        ]);
    }
}
