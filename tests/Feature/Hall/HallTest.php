<?php

namespace Tests\Feature\Hall;

use App\Enums\UserRole;
use App\Models\Hall;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HallTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Restaurant $restaurant;
    protected RestaurantBranch $branch;
    protected string $ownerToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;

        $this->restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);
        $this->branch     = RestaurantBranch::factory()->create(['restaurant_id' => $this->restaurant->id]);
    }

    public function test_owner_can_create_hall(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/branches/{$this->branch->id}/halls", [
                 'name'        => 'Main Hall',
                 'description' => 'The primary dining area',
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.name', 'Main Hall');
    }

    public function test_owner_can_list_halls(): void
    {
        Hall::factory()->count(3)->create(['branch_id' => $this->branch->id]);

        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/branches/{$this->branch->id}/halls")
             ->assertStatus(200)
             ->assertJsonCount(3, 'data');
    }

    public function test_owner_can_update_hall(): void
    {
        $hall = Hall::factory()->create(['branch_id' => $this->branch->id]);

        $this->withToken($this->ownerToken)
             ->putJson("/api/v1/branches/{$this->branch->id}/halls/{$hall->id}", [
                 'name' => 'Updated Hall Name',
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.name', 'Updated Hall Name');
    }

    public function test_owner_can_delete_empty_hall(): void
    {
        $hall = Hall::factory()->create(['branch_id' => $this->branch->id]);

        $this->withToken($this->ownerToken)
             ->deleteJson("/api/v1/branches/{$this->branch->id}/halls/{$hall->id}")
             ->assertStatus(200);

        $this->assertSoftDeleted('halls', ['id' => $hall->id]);
    }
}
