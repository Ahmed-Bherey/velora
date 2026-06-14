<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $owner;
    protected Restaurant $restaurant;
    protected RestaurantBranch $branch;
    protected Order $order;
    protected string $token;
    protected string $ownerToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->customer = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);
        $this->token = $this->customer->createToken('test')->plainTextToken;

        $this->owner = User::factory()->create();
        $this->owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;

        $this->restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);
        $this->branch     = RestaurantBranch::factory()->create(['restaurant_id' => $this->restaurant->id]);

        $this->order = Order::create([
            'order_number'  => 'ORD-PAY001',
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id'     => $this->branch->id,
            'status'        => OrderStatus::ACCEPTED,
            'subtotal'      => 150.00,
            'tax_amount'    => 21.00,
            'total'         => 171.00,
            'type'          => 'dine_in',
        ]);
    }

    public function test_customer_can_initiate_cash_payment(): void
    {
        $this->withToken($this->token)
             ->postJson('/api/v1/payments/initiate', [
                 'order_id' => $this->order->id,
                 'gateway'  => 'cash',
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.status', 'pending')
             ->assertJsonPath('data.gateway', 'cash');
    }

    public function test_payment_log_is_created_on_initiation(): void
    {
        $response = $this->withToken($this->token)
                         ->postJson('/api/v1/payments/initiate', [
                             'order_id' => $this->order->id,
                             'gateway'  => 'cash',
                         ]);

        $paymentId = $response->json('data.id');
        $this->assertDatabaseHas('payment_logs', [
            'payment_id' => $paymentId,
            'event'      => 'initiated',
        ]);
    }

    public function test_refund_can_be_processed(): void
    {
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'order_id'    => $this->order->id,
            'amount'      => 171.00,
            'gateway'     => 'cash',
            'status'      => PaymentStatus::PAID,
            'paid_at'     => now(),
        ]);

        // Refunds are initiated by restaurant owners, not customers.
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/payments/{$payment->id}/refund", [
                 'amount' => 171.00,
                 'reason' => 'Order error',
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'processed');
    }

    public function test_customer_cannot_self_refund(): void
    {
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'order_id'    => $this->order->id,
            'amount'      => 171.00,
            'gateway'     => 'cash',
            'status'      => PaymentStatus::PAID,
            'paid_at'     => now(),
        ]);

        $this->withToken($this->token)
             ->postJson("/api/v1/payments/{$payment->id}/refund", [
                 'amount' => 171.00,
             ])
             ->assertStatus(403);
    }

    public function test_cannot_refund_unpaid_payment(): void
    {
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'order_id'    => $this->order->id,
            'amount'      => 171.00,
            'gateway'     => 'cash',
            'status'      => PaymentStatus::PENDING,
        ]);

        // Owner is authorized but business logic rejects an unpaid payment.
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/payments/{$payment->id}/refund", [
                 'amount' => 50.00,
             ])
             ->assertStatus(422);
    }

    public function test_customer_can_view_payment_history(): void
    {
        Payment::create([
            'customer_id' => $this->customer->id,
            'order_id'    => $this->order->id,
            'amount'      => 171.00,
            'gateway'     => 'cash',
            'status'      => PaymentStatus::PAID,
        ]);

        $this->withToken($this->token)
             ->getJson('/api/v1/payments/my')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }
}
