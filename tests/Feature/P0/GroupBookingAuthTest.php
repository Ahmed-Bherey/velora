<?php

namespace Tests\Feature\P0;

use App\Enums\UserRole;
use App\Models\GroupReservation;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\Hall;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P0-002 — Group Booking Routes Authentication & Authorization
 *
 * Every protected endpoint must return 401 for guests and 403
 * when an authenticated user attempts to access another user's resources.
 */
class GroupBookingAuthTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $customer;
    private User $otherCustomer;
    private Restaurant $restaurant;
    private RestaurantBranch $branch;
    private Table $table;
    private string $customerToken;
    private string $ownerToken;
    private string $otherToken;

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

        $this->otherCustomer = User::factory()->create();
        $this->otherCustomer->assignRole(UserRole::CUSTOMER->value);
        $this->otherToken = $this->otherCustomer->createToken('test')->plainTextToken;

        $this->restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);
        $this->branch     = RestaurantBranch::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $hall             = Hall::factory()->create(['branch_id' => $this->branch->id]);
        $this->table      = Table::factory()->create(['hall_id' => $hall->id]);
    }

    // ── Guest access: all protected routes must return 401 ─────────────────

    public function test_guest_cannot_create_group_booking(): void
    {
        $this->postJson('/api/v1/group-bookings', $this->validPayload())
             ->assertStatus(401);
    }

    public function test_guest_cannot_view_own_group_bookings(): void
    {
        $this->getJson('/api/v1/group-bookings/my')
             ->assertStatus(401);
    }

    public function test_guest_cannot_view_single_group_booking(): void
    {
        $booking = $this->createBooking();

        $this->getJson("/api/v1/group-bookings/{$booking->id}")
             ->assertStatus(401);
    }

    public function test_guest_cannot_confirm_group_booking(): void
    {
        $booking = $this->createBooking();

        $this->postJson("/api/v1/group-bookings/{$booking->id}/confirm")
             ->assertStatus(401);
    }

    public function test_guest_cannot_cancel_group_booking(): void
    {
        $booking = $this->createBooking();

        $this->postJson("/api/v1/group-bookings/{$booking->id}/cancel")
             ->assertStatus(401);
    }

    public function test_guest_cannot_list_restaurant_group_bookings(): void
    {
        $this->getJson("/api/v1/restaurants/{$this->restaurant->id}/group-bookings")
             ->assertStatus(401);
    }

    // ── Authenticated customer: allowed actions ─────────────────────────────

    public function test_authenticated_customer_can_create_group_booking(): void
    {
        $this->withToken($this->customerToken)
             ->postJson('/api/v1/group-bookings', $this->validPayload())
             ->assertStatus(201)
             ->assertJsonPath('data.status', 'pending');
    }

    public function test_authenticated_customer_can_view_own_booking(): void
    {
        $booking = $this->createBooking();

        $this->withToken($this->customerToken)
             ->getJson("/api/v1/group-bookings/{$booking->id}")
             ->assertStatus(200)
             ->assertJsonPath('data.id', $booking->id);
    }

    public function test_authenticated_customer_can_cancel_own_booking(): void
    {
        $booking = $this->createBooking();

        $this->withToken($this->customerToken)
             ->postJson("/api/v1/group-bookings/{$booking->id}/cancel")
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_authenticated_customer_can_list_own_bookings(): void
    {
        $this->createBooking();

        $this->withToken($this->customerToken)
             ->getJson('/api/v1/group-bookings/my')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    // ── Cross-user authorization ─────────────────────────────────────────────

    public function test_customer_cannot_view_another_customers_booking(): void
    {
        $booking = $this->createBooking(); // created by $this->customer

        $this->withToken($this->otherToken) // different customer
             ->getJson("/api/v1/group-bookings/{$booking->id}")
             ->assertStatus(403);
    }

    public function test_customer_cannot_cancel_another_customers_booking(): void
    {
        $booking = $this->createBooking();

        $this->withToken($this->otherToken)
             ->postJson("/api/v1/group-bookings/{$booking->id}/cancel")
             ->assertStatus(403);
    }

    public function test_customer_cannot_confirm_any_booking(): void
    {
        $booking = $this->createBooking();

        // Even the booking owner cannot confirm — confirmation is a staff action.
        $this->withToken($this->customerToken)
             ->postJson("/api/v1/group-bookings/{$booking->id}/confirm")
             ->assertStatus(403);
    }

    public function test_customer_cannot_list_restaurant_group_bookings(): void
    {
        $this->withToken($this->customerToken)
             ->getJson("/api/v1/restaurants/{$this->restaurant->id}/group-bookings")
             ->assertStatus(403);
    }

    // ── Restaurant owner: management actions ────────────────────────────────

    public function test_restaurant_owner_can_confirm_booking(): void
    {
        $booking = $this->createBooking();

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/group-bookings/{$booking->id}/confirm")
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_restaurant_owner_can_list_all_restaurant_bookings(): void
    {
        $this->createBooking();

        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/restaurants/{$this->restaurant->id}/group-bookings")
             ->assertStatus(200);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'restaurant_id'    => $this->restaurant->id,
            'branch_id'        => $this->branch->id,
            'name'             => 'Birthday Party',
            'reservation_date' => now()->addDays(7)->format('Y-m-d'),
            'start_time'       => '19:00',
            'end_time'         => '22:00',
            'guest_count'      => 20,
            'table_ids'        => [$this->table->id],
        ], $overrides);
    }

    private function createBooking(): GroupReservation
    {
        $booking = GroupReservation::create([
            'customer_id'      => $this->customer->id,
            'restaurant_id'    => $this->restaurant->id,
            'branch_id'        => $this->branch->id,
            'name'             => 'Test Group',
            'reservation_date' => now()->addDays(7)->format('Y-m-d'),
            'start_time'       => '19:00',
            'end_time'         => '22:00',
            'guest_count'      => 10,
            'deposit_amount'   => 0,
            'status'           => 'pending',
        ]);
        $booking->tables()->attach($this->table->id);
        return $booking;
    }
}
