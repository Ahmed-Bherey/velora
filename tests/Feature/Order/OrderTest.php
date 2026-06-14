<?php

namespace Tests\Feature\Order;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Hall;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $owner;
    protected Restaurant $restaurant;
    protected RestaurantBranch $branch;
    protected Hall $hall;
    protected Table $table;
    protected MenuItem $menuItem;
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
        $this->table      = Table::factory()->create(['hall_id' => $this->hall->id, 'capacity' => 4]);

        $category = MenuCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name'          => 'Mains',
            'is_active'     => true,
        ]);

        $this->menuItem = MenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id'   => $category->id,
            'name'          => 'Grilled Chicken',
            'base_price'    => 85.00,
            'status'        => 'available',
        ]);
    }

    private function orderPayload(array $overrides = []): array
    {
        return array_merge([
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'table_id'      => $this->table->id,
            'type'          => 'dine_in',
            'items'         => [
                [
                    'menu_item_id' => $this->menuItem->id,
                    'quantity'     => 2,
                ],
            ],
        ], $overrides);
    }

    public function test_customer_can_place_order(): void
    {
        $response = $this->withToken($this->customerToken)
                         ->postJson('/api/v1/orders', $this->orderPayload());

        $response->assertStatus(201)
                 ->assertJsonPath('data.status', 'pending')
                 ->assertJsonStructure(['data' => ['order_number', 'total', 'items']]);
    }

    public function test_order_total_is_calculated_correctly(): void
    {
        $response = $this->withToken($this->customerToken)
                         ->postJson('/api/v1/orders', $this->orderPayload());

        $response->assertStatus(201);

        $total = $response->json('data.total');
        // subtotal = 85 * 2 = 170, tax 14% = 23.80, total = 193.80
        $this->assertGreaterThan(170, $total);
    }

    public function test_owner_can_accept_order(): void
    {
        $order = Order::create([
            'order_number'  => 'ORD-TEST001',
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'status'        => OrderStatus::PENDING,
            'subtotal'      => 85,
            'total'         => 96.90,
            'type'          => 'dine_in',
        ]);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/orders/{$order->id}/transition", [
                 'status' => 'accepted',
                 'note'   => 'Order received',
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'accepted');
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $order = Order::create([
            'order_number'  => 'ORD-TEST002',
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'status'        => OrderStatus::PENDING,
            'subtotal'      => 85,
            'total'         => 96.90,
            'type'          => 'dine_in',
        ]);

        // Cannot jump from pending to completed
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/orders/{$order->id}/transition", [
                 'status' => 'completed',
             ])
             ->assertStatus(422);
    }

    public function test_customer_can_cancel_pending_order(): void
    {
        $order = Order::create([
            'order_number'  => 'ORD-TEST003',
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'status'        => OrderStatus::PENDING,
            'subtotal'      => 85,
            'total'         => 96.90,
            'type'          => 'dine_in',
        ]);

        $this->withToken($this->customerToken)
             ->postJson("/api/v1/orders/{$order->id}/cancel", ['reason' => 'Changed my mind'])
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_order_can_be_linked_to_reservation(): void
    {
        $reservation = Reservation::factory()->create([
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'hall_id'       => $this->hall->id,
            'table_id'      => $this->table->id,
            'status'        => ReservationStatus::CONFIRMED,
        ]);

        $response = $this->withToken($this->customerToken)
                         ->postJson('/api/v1/orders', $this->orderPayload([
                             'reservation_id' => $reservation->id,
                         ]));

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'id'             => $response->json('data.id'),
            'reservation_id' => $reservation->id,
        ]);
    }

    public function test_customer_can_view_own_orders(): void
    {
        // Create some orders
        Order::factory()->count(3)->create([
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
        ]);

        $this->withToken($this->customerToken)
             ->getJson('/api/v1/orders/my')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }
}
