<?php

namespace Tests\Feature\Restaurant;

use App\Enums\UserRole;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $customer;
    protected string $ownerToken;
    protected string $customerToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->owner  = User::factory()->create();
        $this->owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;

        $this->customer  = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);
        $this->customerToken = $this->customer->createToken('test')->plainTextToken;
    }

    public function test_anyone_can_list_restaurants(): void
    {
        Restaurant::factory()->count(3)->create(['owner_id' => $this->owner->id]);

        $this->getJson('/api/v1/restaurants')
             ->assertStatus(200)
             ->assertJsonStructure(['success', 'data']);
    }

    public function test_owner_can_create_restaurant(): void
    {
        $response = $this->withToken($this->ownerToken)->postJson('/api/v1/restaurants', [
            'name'        => 'Test Restaurant',
            'description' => 'A lovely place',
            'phone'       => '+201000000000',
            'email'       => 'test@restaurant.com',
            'status'      => 'active',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('data.name', 'Test Restaurant');

        $this->assertDatabaseHas('restaurants', ['name' => 'Test Restaurant']);
    }

    public function test_customer_cannot_create_restaurant(): void
    {
        $this->withToken($this->customerToken)->postJson('/api/v1/restaurants', [
            'name' => 'Unauthorized',
        ])->assertStatus(403);
    }

    public function test_owner_can_update_own_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);

        $this->withToken($this->ownerToken)
             ->putJson("/api/v1/restaurants/{$restaurant->id}", ['name' => 'Updated Name'])
             ->assertStatus(200)
             ->assertJsonPath('data.name', 'Updated Name');
    }

    public function test_owner_cannot_update_other_restaurant(): void
    {
        $other = User::factory()->create();
        $other->assignRole(UserRole::RESTAURANT_OWNER->value);
        $restaurant = Restaurant::factory()->create(['owner_id' => $other->id]);

        $this->withToken($this->ownerToken)
             ->putJson("/api/v1/restaurants/{$restaurant->id}", ['name' => 'Hacked'])
             ->assertStatus(403);
    }

    public function test_owner_can_delete_own_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);

        $this->withToken($this->ownerToken)
             ->deleteJson("/api/v1/restaurants/{$restaurant->id}")
             ->assertStatus(200);

        $this->assertSoftDeleted('restaurants', ['id' => $restaurant->id]);
    }

    public function test_restaurant_can_be_found_by_slug(): void
    {
        $restaurant = Restaurant::factory()->create([
            'owner_id' => $this->owner->id,
            'slug'     => 'my-restaurant',
        ]);

        $this->getJson('/api/v1/restaurants/my-restaurant')
             ->assertStatus(200)
             ->assertJsonPath('data.slug', 'my-restaurant');
    }
}
