<?php

namespace Tests\Feature\Promotion;

use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $customer;
    protected Restaurant $restaurant;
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
    }

    public function test_owner_can_create_coupon(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/promotions/coupons", [
                 'code'           => 'SAVE20',
                 'name'           => '20% off',
                 'discount_type'  => 'percentage',
                 'discount_value' => 20,
                 'is_active'      => true,
                 'expires_at'     => now()->addDays(30)->format('Y-m-d'),
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.code', 'SAVE20');
    }

    public function test_coupon_code_is_uppercased(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/promotions/coupons", [
                 'code'           => 'lowercase10',
                 'name'           => '10% off',
                 'discount_type'  => 'percentage',
                 'discount_value' => 10,
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.code', 'LOWERCASE10');
    }

    public function test_customer_can_validate_coupon(): void
    {
        Coupon::create([
            'restaurant_id'  => $this->restaurant->id,
            'code'           => 'VALID50',
            'name'           => 'Flat 50 off',
            'discount_type'  => 'fixed',
            'discount_value' => 50,
            'is_active'      => true,
        ]);

        $this->withToken($this->customerToken)
             ->postJson('/api/v1/coupons/validate', [
                 'code'          => 'VALID50',
                 'order_total'   => 200,
                 'restaurant_id' => $this->restaurant->id,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.discount_amount', 50)
             ->assertJsonPath('data.final_total', 150);
    }

    public function test_expired_coupon_fails_validation(): void
    {
        Coupon::create([
            'restaurant_id'  => $this->restaurant->id,
            'code'           => 'EXPIRED',
            'name'           => 'Expired',
            'discount_type'  => 'percentage',
            'discount_value' => 10,
            'is_active'      => true,
            'expires_at'     => now()->subDay(),
        ]);

        $this->withToken($this->customerToken)
             ->postJson('/api/v1/coupons/validate', [
                 'code'        => 'EXPIRED',
                 'order_total' => 100,
             ])
             ->assertStatus(422);
    }

    public function test_owner_can_create_happy_hour(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/promotions/happy-hours", [
                 'name'           => 'Lunch Special',
                 'discount_type'  => 'percentage',
                 'discount_value' => 15,
                 'days_of_week'   => ['monday', 'tuesday', 'wednesday'],
                 'start_time'     => '12:00',
                 'end_time'       => '15:00',
                 'is_active'      => true,
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.name', 'Lunch Special');
    }

    public function test_duplicate_coupon_code_is_rejected(): void
    {
        Coupon::create([
            'restaurant_id'  => $this->restaurant->id,
            'code'           => 'DUPE',
            'name'           => 'First',
            'discount_type'  => 'fixed',
            'discount_value' => 10,
        ]);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/promotions/coupons", [
                 'code'           => 'DUPE',
                 'name'           => 'Second',
                 'discount_type'  => 'fixed',
                 'discount_value' => 20,
             ])
             ->assertStatus(422);
    }
}
