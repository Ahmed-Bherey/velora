<?php

namespace Tests\Feature\WaitingList;

use App\Enums\UserRole;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WaitingListEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaitingListTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected RestaurantBranch $branch;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->customer = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);
        $this->token = $this->customer->createToken('test')->plainTextToken;

        $owner = User::factory()->create();
        $owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $restaurant  = Restaurant::factory()->create(['owner_id' => $owner->id]);
        $this->branch = RestaurantBranch::factory()->create(['restaurant_id' => $restaurant->id]);
    }

    public function test_customer_can_join_waiting_list(): void
    {
        $this->withToken($this->token)
             ->postJson('/api/v1/waiting-list/join', [
                 'branch_id'  => $this->branch->id,
                 'date'       => today()->addDay()->format('Y-m-d'),
                 'party_size' => 3,
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.position', 1)
             ->assertJsonPath('data.party_size', 3);
    }

    public function test_positions_are_incremented_correctly(): void
    {
        $date = today()->addDay()->format('Y-m-d');

        // First customer
        $this->withToken($this->token)
             ->postJson('/api/v1/waiting-list/join', [
                 'branch_id'  => $this->branch->id,
                 'date'       => $date,
                 'party_size' => 2,
             ])
             ->assertJsonPath('data.position', 1);

        // Second customer
        $customer2 = User::factory()->create();
        $customer2->assignRole(UserRole::CUSTOMER->value);
        $token2 = $customer2->createToken('test')->plainTextToken;

        $this->withToken($token2)
             ->postJson('/api/v1/waiting-list/join', [
                 'branch_id'  => $this->branch->id,
                 'date'       => $date,
                 'party_size' => 4,
             ])
             ->assertJsonPath('data.position', 2);
    }

    public function test_customer_cannot_join_twice(): void
    {
        $date = today()->addDay()->format('Y-m-d');

        $this->withToken($this->token)
             ->postJson('/api/v1/waiting-list/join', [
                 'branch_id'  => $this->branch->id,
                 'date'       => $date,
                 'party_size' => 2,
             ])
             ->assertStatus(201);

        $this->withToken($this->token)
             ->postJson('/api/v1/waiting-list/join', [
                 'branch_id'  => $this->branch->id,
                 'date'       => $date,
                 'party_size' => 2,
             ])
             ->assertStatus(422);
    }

    public function test_customer_can_cancel_entry(): void
    {
        $list = WaitingList::create([
            'branch_id' => $this->branch->id,
            'date'      => today()->addDay()->format('Y-m-d'),
            'is_active' => true,
        ]);

        $entry = WaitingListEntry::create([
            'waiting_list_id' => $list->id,
            'customer_id'     => $this->customer->id,
            'position'        => 1,
            'party_size'      => 2,
            'status'          => 'waiting',
        ]);

        $this->withToken($this->token)
             ->postJson("/api/v1/waiting-list/{$entry->id}/cancel")
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_queue_status_is_returned(): void
    {
        $this->withToken($this->token)
             ->getJson('/api/v1/waiting-list/status?' . http_build_query([
                 'branch_id' => $this->branch->id,
                 'date'      => today()->addDay()->format('Y-m-d'),
             ]))
             ->assertStatus(200)
             ->assertJsonStructure(['data' => ['count', 'estimated_wait_minutes']]);
    }
}
