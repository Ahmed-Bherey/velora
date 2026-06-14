<?php

namespace Tests\Feature\Table;

use App\Enums\UserRole;
use App\Models\Hall;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Restaurant $restaurant;
    protected RestaurantBranch $branch;
    protected Hall $hall;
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
        $this->hall       = Hall::factory()->create(['branch_id' => $this->branch->id]);
    }

    public function test_owner_can_create_table(): void
    {
        $response = $this->withToken($this->ownerToken)
            ->postJson("/api/v1/halls/{$this->hall->id}/tables", [
                'name'       => 'Table A1',
                'capacity'   => 4,
                'shape'      => 'rectangle',
                'x_position' => 100,
                'y_position' => 200,
                'width'      => 120,
                'height'     => 80,
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('data.name', 'Table A1')
                 ->assertJsonPath('data.capacity', 4)
                 ->assertJsonPath('data.status', 'available');
    }

    public function test_owner_can_update_table_position(): void
    {
        $table = Table::factory()->create(['hall_id' => $this->hall->id]);

        $this->withToken($this->ownerToken)
             ->patchJson("/api/v1/halls/{$this->hall->id}/tables/{$table->id}/position", [
                 'x_position' => 300,
                 'y_position' => 450,
                 'rotation'   => 45,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.x_position', 300.0)
             ->assertJsonPath('data.rotation', 45.0);
    }

    public function test_owner_can_bulk_update_layout(): void
    {
        $t1 = Table::factory()->create(['hall_id' => $this->hall->id]);
        $t2 = Table::factory()->create(['hall_id' => $this->hall->id]);

        $this->withToken($this->ownerToken)
             ->putJson("/api/v1/halls/{$this->hall->id}/tables/bulk-layout", [
                 'tables' => [
                     ['id' => $t1->id, 'x_position' => 100, 'y_position' => 100],
                     ['id' => $t2->id, 'x_position' => 300, 'y_position' => 100],
                 ],
             ])
             ->assertStatus(200);

        $this->assertDatabaseHas('tables', ['id' => $t1->id, 'x_position' => 100]);
        $this->assertDatabaseHas('tables', ['id' => $t2->id, 'x_position' => 300]);
    }

    public function test_owner_can_change_table_status(): void
    {
        $table = Table::factory()->create(['hall_id' => $this->hall->id, 'status' => 'available']);

        $this->withToken($this->ownerToken)
             ->patchJson("/api/v1/halls/{$this->hall->id}/tables/{$table->id}/status", [
                 'status' => 'maintenance',
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'maintenance');
    }

    public function test_hall_layout_returns_all_tables(): void
    {
        Table::factory()->count(5)->create(['hall_id' => $this->hall->id]);

        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/halls/{$this->hall->id}/layout")
             ->assertStatus(200)
             ->assertJsonStructure(['data' => ['hall', 'tables']]);
    }

    public function test_table_in_wrong_hall_returns_404(): void
    {
        $otherHall = Hall::factory()->create(['branch_id' => $this->branch->id]);
        $table     = Table::factory()->create(['hall_id' => $otherHall->id]);

        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/halls/{$this->hall->id}/tables/{$table->id}")
             ->assertStatus(404);
    }
}
