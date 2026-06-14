<?php

namespace Database\Factories;

use App\Models\RestaurantBranch;
use Illuminate\Database\Eloquent\Factories\Factory;

class HallFactory extends Factory
{
    protected $model = \App\Models\Hall::class;

    public function definition(): array
    {
        return [
            'branch_id'   => RestaurantBranch::factory(),
            'name'        => $this->faker->randomElement(['Main Hall', 'VIP Room', 'Garden Area', 'Rooftop', 'Private Dining']),
            'description' => $this->faker->sentence(),
            'is_active'   => true,
        ];
    }
}
