<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    protected $model = \App\Models\Order::class;

    public function definition(): array
    {
        return [
            'order_number'  => 'ORD-' . strtoupper(Str::random(10)),
            'customer_id'   => User::factory(),
            'restaurant_id' => Restaurant::factory(),
            'branch_id'     => RestaurantBranch::factory(),
            'type'          => OrderType::DINE_IN,
            'status'        => OrderStatus::PENDING,
            'subtotal'      => $this->faker->randomFloat(2, 50, 500),
            'discount_amount'=> 0,
            'tax_amount'    => $this->faker->randomFloat(2, 5, 70),
            'delivery_fee'  => 0,
            'total'         => $this->faker->randomFloat(2, 55, 570),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => OrderStatus::COMPLETED]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status'              => OrderStatus::CANCELLED,
            'cancelled_at'        => now(),
            'cancellation_reason' => 'Test cancellation',
        ]);
    }
}
