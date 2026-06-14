<?php

namespace Database\Factories;

use App\Models\Hall;
use Illuminate\Database\Eloquent\Factories\Factory;

class TableFactory extends Factory
{
    protected $model = \App\Models\Table::class;

    public function definition(): array
    {
        return [
            'hall_id'    => Hall::factory(),
            'name'       => 'T' . $this->faker->unique()->numberBetween(1, 999),
            'capacity'   => $this->faker->randomElement([2, 2, 4, 4, 4, 6, 6, 8]),
            'shape'      => $this->faker->randomElement(['rectangle', 'circle', 'square']),
            'x_position' => $this->faker->numberBetween(0, 600),
            'y_position' => $this->faker->numberBetween(0, 400),
            'width'      => $this->faker->randomElement([80, 100, 120, 160]),
            'height'     => $this->faker->randomElement([80, 90, 100]),
            'rotation'   => 0,
            'is_vip'     => false,
            'status'     => 'available',
        ];
    }
}
