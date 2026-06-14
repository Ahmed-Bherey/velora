<?php

namespace Tests\Feature\Delivery;

use App\Enums\UserRole;
use App\Models\DeliveryAddress;
use App\Models\DeliveryZone;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $customer;
    protected Restaurant $restaurant;
    protected RestaurantBranch $branch;
    protected string $ownerToken;
    protected string $customerToken;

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
        $this->branch     = RestaurantBranch::factory()->create([
            'restaurant_id' => $this->restaurant->id,
            'latitude'      => 30.0444,
            'longitude'     => 31.2357,
        ]);
    }

    public function test_customer_can_add_delivery_address(): void
    {
        $this->withToken($this->customerToken)
             ->postJson('/api/v1/delivery/addresses', [
                 'label'          => 'Home',
                 'address_line_1' => '15 Nile Street',
                 'city'           => 'Cairo',
                 'area'           => 'Zamalek',
                 'latitude'       => 30.0600,
                 'longitude'      => 31.2200,
                 'is_default'     => true,
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.label', 'Home')
             ->assertJsonPath('data.is_default', true);
    }

    public function test_customer_can_list_delivery_addresses(): void
    {
        DeliveryAddress::create([
            'customer_id'    => $this->customer->id,
            'label'          => 'Work',
            'address_line_1' => '5 Tahrir Sq',
            'city'           => 'Cairo',
            'is_default'     => false,
        ]);

        $this->withToken($this->customerToken)
             ->getJson('/api/v1/delivery/addresses')
             ->assertStatus(200)
             ->assertJsonCount(1, 'data');
    }

    public function test_customer_can_delete_delivery_address(): void
    {
        $address = DeliveryAddress::create([
            'customer_id'    => $this->customer->id,
            'label'          => 'Old',
            'address_line_1' => '99 Old St',
            'city'           => 'Cairo',
            'is_default'     => false,
        ]);

        $this->withToken($this->customerToken)
             ->deleteJson("/api/v1/delivery/addresses/{$address->id}")
             ->assertStatus(200);

        $this->assertDatabaseMissing('delivery_addresses', ['id' => $address->id]);
    }

    public function test_owner_can_create_delivery_zone(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/delivery/branches/{$this->branch->id}/zones", [
                 'name'               => 'Zone A — Nearby (0-3km)',
                 'radius_km'          => 3,
                 'delivery_fee'       => 15.00,
                 'minimum_order'      => 50.00,
                 'estimated_minutes'  => 25,
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.name', 'Zone A — Nearby (0-3km)');
    }

    public function test_delivery_fee_calculation_works(): void
    {
        DeliveryZone::create([
            'branch_id'         => $this->branch->id,
            'name'              => 'Inner City',
            'radius_km'         => 10,
            'delivery_fee'      => 20,
            'minimum_order'     => 80,
            'estimated_minutes' => 35,
            'is_active'         => true,
        ]);

        // Customer 2km away (within 10km zone)
        $this->withToken($this->customerToken)
             ->postJson("/api/v1/delivery/branches/{$this->branch->id}/fee-calculator", [
                 'lat' => 30.0600,
                 'lng' => 31.2200,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.delivery_fee', 20)
             ->assertJsonPath('data.zone', 'Inner City');
    }

    public function test_out_of_zone_address_returns_error(): void
    {
        DeliveryZone::create([
            'branch_id'     => $this->branch->id,
            'name'          => 'Small Zone',
            'radius_km'     => 1,
            'delivery_fee'  => 10,
            'minimum_order' => 50,
            'estimated_minutes' => 15,
            'is_active'     => true,
        ]);

        // Far away customer (>1km)
        $response = $this->withToken($this->customerToken)
             ->postJson("/api/v1/delivery/branches/{$this->branch->id}/fee-calculator", [
                 'lat' => 31.0000,
                 'lng' => 32.0000,
             ])
             ->assertStatus(200);

        $this->assertArrayHasKey('error', $response->json('data'));
    }
}
