<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'resi' => 'AMAR-' . Str::upper(Str::random(6)) . fake()->unique()->numerify('##'),
            'customer_name' => fake()->name(),
            'whatsapp' => '08' . fake()->numerify('##########'),
            'address' => fake()->address(),
            'notes' => fake()->optional()->sentence(),
            'status' => 'pending',
        ];
    }

    public function walkIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => null,
        ]);
    }

    public function status(string $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
        ]);
    }
}