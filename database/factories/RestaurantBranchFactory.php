<?php

namespace Database\Factories;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

class RestaurantBranchFactory extends Factory
{
    protected $model = \App\Models\RestaurantBranch::class;

    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'name'          => $this->faker->city() . ' Branch',
            'address'       => $this->faker->address(),
            'phone'         => $this->faker->phoneNumber(),
            'latitude'      => $this->faker->latitude(20, 32),
            'longitude'     => $this->faker->longitude(25, 35),
            'working_hours' => null,
            'is_active'     => true,
        ];
    }
}
