<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class RestaurantFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->company();

        return [
            'owner_id'      => User::factory(),
            'name'          => $name,
            'slug'          => Str::slug($name) . '-' . Str::random(4),
            'description'   => $this->faker->paragraph(),
            'phone'         => $this->faker->phoneNumber(),
            'email'         => $this->faker->companyEmail(),
            'status'        => 'active',
            'working_hours' => [
                'monday'    => ['open' => '10:00', 'close' => '22:00'],
                'tuesday'   => ['open' => '10:00', 'close' => '22:00'],
                'wednesday' => ['open' => '10:00', 'close' => '22:00'],
                'thursday'  => ['open' => '10:00', 'close' => '22:00'],
                'friday'    => ['open' => '10:00', 'close' => '23:00'],
                'saturday'  => ['open' => '10:00', 'close' => '23:00'],
                'sunday'    => ['open' => '12:00', 'close' => '21:00'],
            ],
            'average_rating' => $this->faker->randomFloat(2, 3, 5),
        ];
    }
}
