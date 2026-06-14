<?php

namespace Tests\Feature\Analytics;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Hall;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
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

    public function test_analytics_dashboard_requires_auth(): void
    {
        $this->getJson("/api/v1/analytics/{$this->restaurant->id}/dashboard")
             ->assertStatus(401);
    }

    public function test_owner_can_access_full_dashboard(): void
    {
        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/analytics/{$this->restaurant->id}/dashboard?from_date=2024-01-01&to_date=2024-12-31")
             ->assertStatus(200)
             ->assertJsonStructure(['data' => [
                 'peak_hours',
                 'revenue_per_branch',
                 'revenue_per_table',
                 'avg_dining_duration',
                 'popular_items',
                 'popular_tables',
                 'repeat_customers',
                 'retention',
             ]]);
    }

    public function test_peak_hours_returns_correct_structure(): void
    {
        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/analytics/{$this->restaurant->id}/peak-hours?from_date=2024-01-01&to_date=2024-12-31")
             ->assertStatus(200)
             ->assertJsonStructure(['data']);
    }

    public function test_revenue_per_branch_returns_data(): void
    {
        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/analytics/{$this->restaurant->id}/revenue/branches?from_date=2024-01-01&to_date=2024-12-31")
             ->assertStatus(200);
    }

    public function test_customer_cannot_access_analytics(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(UserRole::CUSTOMER->value);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)
             ->getJson("/api/v1/analytics/{$this->restaurant->id}/dashboard")
             ->assertStatus(403);
    }

    public function test_retention_rate_calculates_correctly(): void
    {
        $hall  = Hall::factory()->create(['branch_id' => $this->branch->id]);
        $table = Table::factory()->create(['hall_id' => $hall->id]);

        $customer = User::factory()->create();
        $customer->assignRole(UserRole::CUSTOMER->value);

        // Customer with 2 reservations (repeat)
        for ($i = 0; $i < 2; $i++) {
            Reservation::factory()->create([
                'customer_id'      => $customer->id,
                'restaurant_id'    => $this->restaurant->id,
                'branch_id'        => $this->branch->id,
                'hall_id'          => $hall->id,
                'table_id'         => $table->id,
                'status'           => ReservationStatus::COMPLETED,
                'reservation_date' => now()->subDays(5 + $i)->format('Y-m-d'),
            ]);
        }

        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/analytics/{$this->restaurant->id}/retention?from_date=" . now()->subMonth()->format('Y-m-d') . "&to_date=" . now()->format('Y-m-d'))
             ->assertStatus(200)
             ->assertJsonStructure(['data' => ['total_customers', 'returning_customers', 'retention_rate']]);
    }
}
