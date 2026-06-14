<?php

namespace Tests\Feature\Marketplace;

use App\Enums\UserRole;
use App\Models\FeaturedListing;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Restaurant $restaurant;
    protected string $ownerToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;

        $this->restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);
    }

    public function test_featured_restaurants_are_publicly_accessible(): void
    {
        $this->getJson('/api/v1/marketplace/featured')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    public function test_sponsored_endpoint_is_publicly_accessible(): void
    {
        $this->getJson('/api/v1/marketplace/sponsored')
             ->assertStatus(200);
    }

    public function test_nearby_requires_lat_lng(): void
    {
        $this->getJson('/api/v1/marketplace/nearby')
             ->assertStatus(422);
    }

    public function test_nearby_returns_results_with_valid_coords(): void
    {
        $this->getJson('/api/v1/marketplace/nearby?lat=30.0444&lng=31.2357&radius=10')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    public function test_owner_can_add_featured_listing(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/marketplace/listings", [
                 'type'      => 'featured',
                 'priority'  => 10,
                 'starts_at' => now()->format('Y-m-d H:i:s'),
                 'ends_at'   => now()->addDays(30)->format('Y-m-d H:i:s'),
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.type', 'featured');
    }

    public function test_active_featured_listing_appears_in_results(): void
    {
        FeaturedListing::create([
            'restaurant_id' => $this->restaurant->id,
            'type'          => 'featured',
            'priority'      => 1,
            'starts_at'     => now()->subHour(),
            'ends_at'       => now()->addDays(30),
            'is_active'     => true,
        ]);

        $response = $this->getJson('/api/v1/marketplace/featured');
        $response->assertStatus(200);

        $restaurantIds = collect($response->json('data'))->pluck('id')->toArray();
        $this->assertContains($this->restaurant->id, $restaurantIds);
    }
}
