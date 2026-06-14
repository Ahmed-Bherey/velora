<?php

namespace Tests\Feature\Subscription;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Restaurant $restaurant;
    protected Plan $basicPlan;
    protected Plan $proPlan;
    protected string $ownerToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;

        $this->restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);

        $this->basicPlan = Plan::create([
            'name'          => 'Basic',
            'slug'          => 'basic',
            'tier'          => 'basic',
            'price_monthly' => 99.00,
            'price_yearly'  => 990.00,
            'max_branches'  => 1,
            'max_tables'    => 20,
            'is_active'     => true,
            'sort_order'    => 1,
            'features'      => ['reservations', 'menu'],
        ]);

        $this->proPlan = Plan::create([
            'name'          => 'Professional',
            'slug'          => 'professional',
            'tier'          => 'professional',
            'price_monthly' => 299.00,
            'price_yearly'  => 2990.00,
            'max_branches'  => 5,
            'max_tables'    => 100,
            'is_active'     => true,
            'sort_order'    => 2,
            'features'      => ['reservations', 'menu', 'analytics', 'loyalty'],
        ]);
    }

    public function test_plans_are_publicly_listed(): void
    {
        $this->getJson('/api/v1/plans')
             ->assertStatus(200)
             ->assertJsonCount(2, 'data');
    }

    public function test_owner_can_subscribe_to_plan(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/subscription", [
                 'plan_id'       => $this->basicPlan->id,
                 'billing_cycle' => 'monthly',
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.status', 'trialing')
             ->assertJsonStructure(['data' => ['trial_ends_at', 'current_period_end']]);
    }

    public function test_owner_can_view_current_subscription(): void
    {
        // Subscribe first
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/subscription", [
                 'plan_id'       => $this->basicPlan->id,
                 'billing_cycle' => 'monthly',
             ]);

        $this->withToken($this->ownerToken)
             ->getJson("/api/v1/restaurants/{$this->restaurant->id}/subscription/current")
             ->assertStatus(200)
             ->assertJsonStructure(['data' => ['status', 'plan']]);
    }

    public function test_owner_can_upgrade_plan(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/subscription", [
                 'plan_id'       => $this->basicPlan->id,
                 'billing_cycle' => 'monthly',
             ]);

        $this->withToken($this->ownerToken)
             ->putJson("/api/v1/restaurants/{$this->restaurant->id}/subscription/upgrade", [
                 'plan_id' => $this->proPlan->id,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.plan.slug', 'professional');
    }

    public function test_owner_can_cancel_subscription(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/subscription", [
                 'plan_id'       => $this->basicPlan->id,
                 'billing_cycle' => 'monthly',
             ]);

        $this->withToken($this->ownerToken)
             ->deleteJson("/api/v1/restaurants/{$this->restaurant->id}/subscription")
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'cancelled');
    }
}
