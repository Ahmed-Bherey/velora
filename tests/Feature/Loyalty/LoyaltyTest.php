<?php

namespace Tests\Feature\Loyalty;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\LoyaltyAccount;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->customer = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);
        $this->token = $this->customer->createToken('test')->plainTextToken;
    }

    public function test_loyalty_account_is_created_on_first_access(): void
    {
        $this->withToken($this->token)
             ->getJson('/api/v1/loyalty/account')
             ->assertStatus(200)
             ->assertJsonPath('data.account.tier', 'bronze')
             ->assertJsonPath('data.account.available_points', 0);
    }

    public function test_customer_can_earn_points(): void
    {
        $account = LoyaltyAccount::create([
            'customer_id'     => $this->customer->id,
            'total_points'    => 0,
            'available_points'=> 0,
            'lifetime_points' => 0,
            'tier'            => 'bronze',
        ]);

        $account->addPoints(100, 'earned', 'Test points');

        $this->withToken($this->token)
             ->getJson('/api/v1/loyalty/account')
             ->assertStatus(200)
             ->assertJsonPath('data.account.available_points', 100);
    }

    public function test_customer_can_redeem_points(): void
    {
        LoyaltyAccount::create([
            'customer_id'     => $this->customer->id,
            'total_points'    => 500,
            'available_points'=> 500,
            'lifetime_points' => 500,
            'tier'            => 'silver',
        ]);

        $this->withToken($this->token)
             ->postJson('/api/v1/loyalty/redeem', ['points' => 200])
             ->assertStatus(200)
             ->assertJsonStructure(['data' => ['points_redeemed', 'discount_amount']]);
    }

    public function test_cannot_redeem_more_than_available_points(): void
    {
        LoyaltyAccount::create([
            'customer_id'     => $this->customer->id,
            'total_points'    => 100,
            'available_points'=> 100,
            'lifetime_points' => 100,
            'tier'            => 'bronze',
        ]);

        $this->withToken($this->token)
             ->postJson('/api/v1/loyalty/redeem', ['points' => 500])
             ->assertStatus(422);
    }

    public function test_tier_upgrades_with_lifetime_points(): void
    {
        $account = LoyaltyAccount::create([
            'customer_id'     => $this->customer->id,
            'total_points'    => 0,
            'available_points'=> 0,
            'lifetime_points' => 0,
            'tier'            => 'bronze',
        ]);

        $account->addPoints(600, 'earned', 'Big order');

        $this->assertEquals('silver', $account->fresh()->tier->value);
    }

    public function test_loyalty_transactions_are_listed(): void
    {
        $account = LoyaltyAccount::create([
            'customer_id'     => $this->customer->id,
            'total_points'    => 300,
            'available_points'=> 300,
            'lifetime_points' => 300,
            'tier'            => 'bronze',
        ]);

        $account->addPoints(100, 'earned', 'Test 1');
        $account->addPoints(200, 'earned', 'Test 2');

        $this->withToken($this->token)
             ->getJson('/api/v1/loyalty/transactions')
             ->assertStatus(200);
    }
}
