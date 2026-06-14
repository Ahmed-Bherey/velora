<?php

namespace Tests\Feature\Event;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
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
        $this->branch     = RestaurantBranch::factory()->create(['restaurant_id' => $this->restaurant->id]);
    }

    public function test_events_are_publicly_listed(): void
    {
        Event::create([
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'name'          => 'Live Jazz Night',
            'type'          => 'live_music',
            'starts_at'     => now()->addDays(3),
            'ends_at'       => now()->addDays(3)->addHours(4),
            'ticket_price'  => 50,
            'is_active'     => true,
        ]);

        $this->getJson('/api/v1/events')
             ->assertStatus(200)
             ->assertJsonCount(1, 'data');
    }

    public function test_owner_can_create_event(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/events", [
                 'name'          => 'World Cup Screening',
                 'branch_id'     => $this->branch->id,
                 'type'          => 'football_match',
                 'starts_at'     => now()->addDays(5)->format('Y-m-d H:i:s'),
                 'ends_at'       => now()->addDays(5)->addHours(3)->format('Y-m-d H:i:s'),
                 'ticket_price'  => 0,
                 'max_attendees' => 50,
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.name', 'World Cup Screening');
    }

    public function test_customer_can_register_for_event(): void
    {
        $event = Event::create([
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'name'          => 'Birthday Package',
            'type'          => 'birthday_package',
            'starts_at'     => now()->addDays(7),
            'ends_at'       => now()->addDays(7)->addHours(3),
            'ticket_price'  => 100,
            'max_attendees' => 20,
            'is_active'     => true,
        ]);

        $this->withToken($this->customerToken)
             ->postJson("/api/v1/events/{$event->id}/register", ['guest_count' => 4])
             ->assertStatus(201)
             ->assertJsonPath('data.status', 'registered')
             ->assertJsonPath('data.guest_count', 4);
    }

    public function test_customer_cannot_register_twice(): void
    {
        $event = Event::create([
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'name'          => 'Corporate Night',
            'type'          => 'corporate',
            'starts_at'     => now()->addDays(10),
            'ends_at'       => now()->addDays(10)->addHours(5),
            'ticket_price'  => 200,
            'is_active'     => true,
        ]);

        $this->withToken($this->customerToken)
             ->postJson("/api/v1/events/{$event->id}/register");

        $this->withToken($this->customerToken)
             ->postJson("/api/v1/events/{$event->id}/register")
             ->assertStatus(422);
    }

    public function test_fully_booked_event_cannot_be_registered(): void
    {
        $event = Event::create([
            'restaurant_id'    => $this->restaurant->id,
            'branch_id'        => $this->branch->id,
            'name'             => 'Tiny Event',
            'type'             => 'other',
            'starts_at'        => now()->addDays(2),
            'ends_at'          => now()->addDays(2)->addHours(2),
            'ticket_price'     => 0,
            'max_attendees'    => 2,
            'registered_count' => 2, // already full
            'is_active'        => true,
        ]);

        $this->withToken($this->customerToken)
             ->postJson("/api/v1/events/{$event->id}/register")
             ->assertStatus(422);
    }
}
