<?php

namespace Tests\Feature\QrCode;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Hall;
use App\Models\QrCode;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Restaurant $restaurant;
    protected RestaurantBranch $branch;
    protected Hall $hall;
    protected Table $table;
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
        $this->table      = Table::factory()->create(['hall_id' => $this->hall->id, 'capacity' => 4]);
    }

    public function test_qr_can_be_generated_for_table(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/qr/table/{$this->table->id}")
             ->assertStatus(200)
             ->assertJsonPath('data.type', 'table')
             ->assertJsonPath('data.table_id', $this->table->id)
             ->assertJsonStructure(['data' => ['uuid', 'is_active']]);
    }

    public function test_qr_can_be_generated_for_menu(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/qr/menu/{$this->restaurant->id}")
             ->assertStatus(200)
             ->assertJsonPath('data.type', 'menu')
             ->assertJsonPath('data.restaurant_id', $this->restaurant->id);
    }

    public function test_valid_qr_can_be_scanned(): void
    {
        $uuid = (string) Str::uuid();
        QrCode::create([
            'uuid'          => $uuid,
            'restaurant_id' => $this->restaurant->id,
            'table_id'      => $this->table->id,
            'type'          => 'table',
            'is_active'     => true,
        ]);

        $this->getJson("/api/v1/qr/scan/{$uuid}")
             ->assertStatus(200)
             ->assertJsonPath('data.type', 'table')
             ->assertJsonPath('data.table_id', $this->table->id);
    }

    public function test_scan_increments_count(): void
    {
        $uuid = (string) Str::uuid();
        $qr   = QrCode::create([
            'uuid'          => $uuid,
            'restaurant_id' => $this->restaurant->id,
            'table_id'      => $this->table->id,
            'type'          => 'table',
            'is_active'     => true,
            'scan_count'    => 0,
        ]);

        $this->getJson("/api/v1/qr/scan/{$uuid}");
        $this->assertDatabaseHas('qr_codes', ['id' => $qr->id, 'scan_count' => 1]);
    }

    public function test_expired_qr_cannot_be_scanned(): void
    {
        $uuid = (string) Str::uuid();
        QrCode::create([
            'uuid'          => $uuid,
            'restaurant_id' => $this->restaurant->id,
            'type'          => 'table',
            'is_active'     => true,
            'expires_at'    => now()->subHour(), // expired
        ]);

        $this->getJson("/api/v1/qr/scan/{$uuid}")
             ->assertStatus(422);
    }

    public function test_inactive_qr_cannot_be_scanned(): void
    {
        $uuid = (string) Str::uuid();
        QrCode::create([
            'uuid'          => $uuid,
            'restaurant_id' => $this->restaurant->id,
            'type'          => 'menu',
            'is_active'     => false,
        ]);

        $this->getJson("/api/v1/qr/scan/{$uuid}")
             ->assertStatus(422);
    }
}
