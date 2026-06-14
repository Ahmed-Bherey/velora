<?php

namespace Tests\Feature\Staff;

use App\Enums\UserRole;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffTest extends TestCase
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

    public function test_owner_can_assign_staff(): void
    {
        $waiter = User::factory()->create();
        $waiter->assignRole(UserRole::CUSTOMER->value); // any user can be assigned as staff

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/staff/assign", [
                 'user_id'    => $waiter->id,
                 'branch_id'  => $this->branch->id,
                 'staff_role' => 'waiter',
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.staff_role', 'waiter');
    }

    public function test_owner_can_list_staff(): void
    {
        $staffUser = User::factory()->create();
        StaffProfile::create([
            'user_id'       => $staffUser->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'staff_role'    => 'waiter',
            'is_active'     => true,
        ]);

        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/restaurants/{$this->restaurant->id}/staff")
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    public function test_owner_can_create_shift(): void
    {
        $staffUser = User::factory()->create();
        $profile   = StaffProfile::create([
            'user_id'       => $staffUser->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'staff_role'    => 'cashier',
            'is_active'     => true,
        ]);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/staff/{$profile->id}/shifts", [
                 'branch_id'  => $this->branch->id,
                 'shift_date' => today()->addDay()->format('Y-m-d'),
                 'start_time' => '09:00',
                 'end_time'   => '17:00',
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.status', 'scheduled');
    }

    public function test_owner_can_deactivate_staff(): void
    {
        $staffUser = User::factory()->create();
        $profile   = StaffProfile::create([
            'user_id'       => $staffUser->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'staff_role'    => 'receptionist',
            'is_active'     => true,
        ]);

        $this->withToken($this->ownerToken)
             ->deleteJson("/api/v1/restaurants/{$this->restaurant->id}/staff/{$profile->id}")
             ->assertStatus(200);

        $this->assertDatabaseHas('staff_profiles', ['id' => $profile->id, 'is_active' => false]);
    }
}
