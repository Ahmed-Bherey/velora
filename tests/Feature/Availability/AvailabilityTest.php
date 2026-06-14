<?php

namespace Tests\Feature\Availability;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Hall;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected RestaurantBranch $branch;
    protected Hall $hall;
    protected Table $table;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $owner      = User::factory()->create();
        $owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);
        $this->branch  = RestaurantBranch::factory()->create([
            'restaurant_id' => $restaurant->id,
            'working_hours' => [
                'monday'    => ['open' => '10:00', 'close' => '22:00'],
                'tuesday'   => ['open' => '10:00', 'close' => '22:00'],
                'wednesday' => ['open' => '10:00', 'close' => '22:00'],
                'thursday'  => ['open' => '10:00', 'close' => '22:00'],
                'friday'    => ['open' => '10:00', 'close' => '23:00'],
                'saturday'  => ['open' => '10:00', 'close' => '23:00'],
                'sunday'    => ['open' => '12:00', 'close' => '21:00'],
            ],
        ]);
        $this->hall    = Hall::factory()->create(['branch_id' => $this->branch->id]);
        $this->table   = Table::factory()->create(['hall_id' => $this->hall->id, 'capacity' => 4, 'status' => 'available']);

        $this->customer = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);
    }

    public function test_available_tables_endpoint_returns_tables(): void
    {
        $this->getJson('/api/v1/availability/tables?' . http_build_query([
            'branch_id'  => $this->branch->id,
            'date'       => now()->addDay()->format('Y-m-d'),
            'start_time' => '18:00',
            'end_time'   => '20:00',
            'capacity'   => 2,
        ]))
        ->assertStatus(200)
        ->assertJsonPath('data.count', 1);
    }

    public function test_table_not_returned_when_already_booked(): void
    {
        $date = now()->addDay()->format('Y-m-d');

        // Book the table
        Reservation::factory()->create([
            'table_id'         => $this->table->id,
            'reservation_date' => $date,
            'start_time'       => '18:00',
            'end_time'         => '20:00',
            'status'           => ReservationStatus::CONFIRMED,
        ]);

        $this->getJson('/api/v1/availability/tables?' . http_build_query([
            'branch_id'  => $this->branch->id,
            'date'       => $date,
            'start_time' => '18:00',
            'end_time'   => '20:00',
            'capacity'   => 2,
        ]))
        ->assertStatus(200)
        ->assertJsonPath('data.count', 0);
    }

    public function test_overlapping_slots_detected(): void
    {
        $service = app(AvailabilityService::class);
        $date    = now()->addDay()->format('Y-m-d');

        // Existing booking: 18:00 - 20:00
        Reservation::factory()->create([
            'table_id'         => $this->table->id,
            'reservation_date' => $date,
            'start_time'       => '18:00',
            'end_time'         => '20:00',
            'status'           => ReservationStatus::CONFIRMED,
        ]);

        // Overlap test cases
        $this->assertFalse($service->isTableAvailable($this->table->id, $date, '17:30', '18:30'));
        $this->assertFalse($service->isTableAvailable($this->table->id, $date, '19:00', '21:00'));
        $this->assertFalse($service->isTableAvailable($this->table->id, $date, '17:00', '21:00'));

        // Non-overlapping slots should be available
        $this->assertTrue($service->isTableAvailable($this->table->id, $date, '20:00', '22:00'));
        $this->assertTrue($service->isTableAvailable($this->table->id, $date, '15:00', '18:00'));
    }

    public function test_time_slots_endpoint_returns_slots(): void
    {
        $this->getJson('/api/v1/availability/time-slots?' . http_build_query([
            'branch_id' => $this->branch->id,
            'date'      => now()->addDay()->format('Y-m-d'),
            'capacity'  => 2,
        ]))
        ->assertStatus(200)
        ->assertJsonStructure(['data' => ['date', 'slots']]);
    }

    public function test_availability_requires_branch_id(): void
    {
        $this->getJson('/api/v1/availability/tables?' . http_build_query([
            'date'       => now()->addDay()->format('Y-m-d'),
            'start_time' => '18:00',
            'end_time'   => '20:00',
            'capacity'   => 2,
        ]))
        ->assertStatus(422);
    }
}
