<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Layanan ' . fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'price_per_kg' => fake()->randomElement([6000, 7000, 10000, 12000, 15000]),
            'duration' => fake()->randomElement(['1 Hari', '2 Hari', '3 Hari']),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}