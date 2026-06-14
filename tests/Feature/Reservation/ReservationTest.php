<?php

namespace Tests\Feature\Reservation;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Hall;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $owner;
    protected Restaurant $restaurant;
    protected RestaurantBranch $branch;
    protected Hall $hall;
    protected Table $table;
    protected string $customerToken;
    protected string $ownerToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;

        $this->customer = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);
        $this->customerToken = $this->customer->createToken('test')->plainTextToken;

        $this->restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);
        $this->branch     = RestaurantBranch::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $this->hall       = Hall::factory()->create(['branch_id' => $this->branch->id]);
        $this->table      = Table::factory()->create(['hall_id' => $this->hall->id, 'capacity' => 4, 'status' => 'available']);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'restaurant_id'    => $this->restaurant->id,
            'branch_id'        => $this->branch->id,
            'hall_id'          => $this->hall->id,
            'table_id'         => $this->table->id,
            'reservation_date' => now()->addDay()->format('Y-m-d'),
            'start_time'       => '19:00',
            'end_time'         => '21:00',
            'guest_count'      => 3,
        ], $overrides);
    }

    public function test_customer_can_create_reservation(): void
    {
        $response = $this->withToken($this->customerToken)
                         ->postJson('/api/v1/reservations', $this->validPayload());

        $response->assertStatus(201)
                 ->assertJsonPath('data.status', 'pending')
                 ->assertJsonStructure(['data' => ['confirmation_code']]);
    }

    public function test_reservation_fails_when_table_is_already_booked(): void
    {
        // First reservation
        $this->withToken($this->customerToken)
             ->postJson('/api/v1/reservations', $this->validPayload())
             ->assertStatus(201);

        // Second reservation for the same slot
        $customer2 = User::factory()->create();
        $customer2->assignRole(UserRole::CUSTOMER->value);
        $token2 = $customer2->createToken('test')->plainTextToken;

        $this->withToken($token2)
             ->postJson('/api/v1/reservations', $this->validPayload())
             ->assertStatus(409);
    }

    public function test_reservation_fails_for_past_date(): void
    {
        $this->withToken($this->customerToken)
             ->postJson('/api/v1/reservations', $this->validPayload([
                 'reservation_date' => now()->subDay()->format('Y-m-d'),
             ]))
             ->assertStatus(422);
    }

    public function test_owner_can_confirm_reservation(): void
    {
        $reservation = Reservation::factory()->create([
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'hall_id'       => $this->hall->id,
            'table_id'      => $this->table->id,
            'status'        => ReservationStatus::PENDING,
        ]);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/reservations/{$reservation->id}/confirm")
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_customer_can_cancel_own_reservation(): void
    {
        $reservation = Reservation::factory()->create([
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'hall_id'       => $this->hall->id,
            'table_id'      => $this->table->id,
            'status'        => ReservationStatus::PENDING,
        ]);

        $this->withToken($this->customerToken)
             ->postJson("/api/v1/reservations/{$reservation->id}/cancel", ['reason' => 'Change of plans'])
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_customer_cannot_cancel_others_reservation(): void
    {
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole(UserRole::CUSTOMER->value);
        $otherToken = $otherCustomer->createToken('test')->plainTextToken;

        $reservation = Reservation::factory()->create([
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'hall_id'       => $this->hall->id,
            'table_id'      => $this->table->id,
            'status'        => ReservationStatus::PENDING,
        ]);

        $this->withToken($otherToken)
             ->postJson("/api/v1/reservations/{$reservation->id}/cancel")
             ->assertStatus(403);
    }

    public function test_customer_can_view_own_reservations(): void
    {
        Reservation::factory()->count(3)->create([
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'hall_id'       => $this->hall->id,
            'table_id'      => $this->table->id,
        ]);

        $this->withToken($this->customerToken)
             ->getJson('/api/v1/reservations/my')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    public function test_owner_can_confirm_then_check_in(): void
    {
        $reservation = Reservation::factory()->create([
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'hall_id'       => $this->hall->id,
            'table_id'      => $this->table->id,
            'status'        => ReservationStatus::PENDING,
        ]);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/reservations/{$reservation->id}/confirm")
             ->assertStatus(200);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/reservations/{$reservation->id}/check-in")
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'checked_in');
    }
}
