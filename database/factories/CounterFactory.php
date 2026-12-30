<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Counter>
 */
class CounterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'user_id' => null,
            'name' => 'Guichet '.fake()->unique()->numerify('##'),
            'code' => strtoupper(fake()->unique()->bothify('G##')),
            'is_active' => true,
            'is_open' => true,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_open' => false,
        ]);
    }
}
