<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => \App\Models\Order::factory(),
            'status' => fake()->randomElement(['pending', 'successful', 'failed']),
            'payment_method' => fake()->randomElement(['credit_card', 'paypal']),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'gateway_response' => json_encode(['test' => 'response']),
        ];
    }
}
