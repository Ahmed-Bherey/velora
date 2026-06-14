<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Hall;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ReservationFactory extends Factory
{
    protected $model = \App\Models\Reservation::class;

    public function definition(): array
    {
        return [
            'customer_id'      => User::factory(),
            'restaurant_id'    => Restaurant::factory(),
            'branch_id'        => RestaurantBranch::factory(),
            'hall_id'          => Hall::factory(),
            'table_id'         => Table::factory(),
            'reservation_date' => $this->faker->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'start_time'       => '18:00',
            'end_time'         => '20:00',
            'guest_count'      => $this->faker->numberBetween(1, 6),
            'status'           => ReservationStatus::PENDING,
            'special_requests' => $this->faker->optional()->sentence(),
            'confirmation_code'=> strtoupper(Str::random(8)),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => ReservationStatus::CONFIRMED]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status'              => ReservationStatus::CANCELLED,
            'cancelled_at'        => now(),
            'cancellation_reason' => 'Test cancellation',
        ]);
    }
}
