<?php

namespace Tests\Feature\P0;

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

/**
 * P0-004 — Payment Webhook Security
 *
 * Verifies that the webhook endpoint:
 *  - Rejects requests with no/unknown X-Gateway header
 *  - Rejects Stripe requests with missing/invalid signatures
 *  - Rejects Stripe requests with stale timestamps (replay attacks)
 *  - Rejects tampered Stripe payloads
 *  - Handles idempotent re-delivery safely
 *  - Returns 200/Acknowledged for unknown payment_number (no info leak)
 *  - Rejects Cash webhook (no such thing)
 *  - Confirms a valid Stripe-signed payment
 */
class WebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Payment $payment;
    private string $stripeSecret = 'whsec_test_secret_key_for_tests';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        // Inject test secret into config
        config(['services.stripe.webhook_secret' => $this->stripeSecret]);
        config(['services.stripe.webhook_tolerance_secs' => 300]);

        $owner = User::factory()->create();
        $owner->assignRole(UserRole::RESTAURANT_OWNER->value);

        $this->customer = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);

        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);
        $branch     = RestaurantBranch::factory()->create(['restaurant_id' => $restaurant->id]);

        $order = Order::create([
            'order_number'  => 'ORD-WEBHOOK001',
            'customer_id'   => $this->customer->id,
            'restaurant_id' => $restaurant->id,
            'branch_id'     => $branch->id,
            'status'        => OrderStatus::ACCEPTED,
            'subtotal'      => 100.00,
            'tax_amount'    => 14.00,
            'total'         => 114.00,
            'type'          => 'dine_in',
        ]);

        $this->payment = Payment::create([
            'customer_id' => $this->customer->id,
            'order_id'    => $order->id,
            'amount'      => 114.00,
            'currency'    => 'EGP',
            'gateway'     => 'stripe',
            'status'      => PaymentStatus::PENDING,
        ]);
    }

    // ── Missing / unknown gateway ────────────────────────────────────────────

    public function test_webhook_with_no_gateway_header_is_rejected(): void
    {
        $this->postJson('/api/v1/payments/webhook', [
            'payment_number' => $this->payment->payment_number,
            'transaction_id' => 'txn_test',
        ])->assertStatus(400);
    }

    public function test_webhook_with_unknown_gateway_is_rejected(): void
    {
        $this->postJson('/api/v1/payments/webhook', [
            'payment_number' => $this->payment->payment_number,
        ], ['X-Gateway' => 'mystery_pay'])
            ->assertStatus(400);
    }

    public function test_cash_gateway_webhook_is_rejected(): void
    {
        // Cash payments are processed offline; there should never be a webhook.
        $this->postJson('/api/v1/payments/webhook', [
            'payment_number' => $this->payment->payment_number,
        ], ['X-Gateway' => 'cash'])
            ->assertStatus(400);
    }

    // ── Stripe signature validation ──────────────────────────────────────────

    public function test_stripe_webhook_without_signature_header_is_rejected(): void
    {
        $this->postJson('/api/v1/payments/webhook', [
            'payment_number' => $this->payment->payment_number,
        ], ['X-Gateway' => 'stripe'])
            ->assertStatus(400);
    }

    public function test_stripe_webhook_with_invalid_signature_is_rejected(): void
    {
        $timestamp = time();

        $this->call(
            'POST',
            '/api/v1/payments/webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Gateway'          => 'stripe',
                'HTTP_Stripe-Signature'   => "t={$timestamp},v1=badsignature",
                'CONTENT_TYPE'            => 'application/json',
            ],
            json_encode(['payment_number' => $this->payment->payment_number])
        )->assertStatus(400);
    }

    public function test_stripe_webhook_with_stale_timestamp_is_rejected(): void
    {
        // Timestamp is 10 minutes old — beyond the 300s tolerance
        $staleTimestamp = time() - 601;
        $rawBody        = json_encode(['payment_number' => $this->payment->payment_number]);
        $signedPayload  = "{$staleTimestamp}.{$rawBody}";
        $sig            = hash_hmac('sha256', $signedPayload, $this->stripeSecret);

        $this->call(
            'POST',
            '/api/v1/payments/webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Gateway'        => 'stripe',
                'HTTP_Stripe-Signature' => "t={$staleTimestamp},v1={$sig}",
                'CONTENT_TYPE'          => 'application/json',
            ],
            $rawBody
        )->assertStatus(400);
    }

    public function test_stripe_webhook_with_tampered_payload_is_rejected(): void
    {
        // Sign the original payload, then send a different body
        $timestamp     = time();
        $originalBody  = json_encode(['payment_number' => $this->payment->payment_number]);
        $signedPayload = "{$timestamp}.{$originalBody}";
        $sig           = hash_hmac('sha256', $signedPayload, $this->stripeSecret);

        $tamperedBody = json_encode([
            'payment_number' => $this->payment->payment_number,
            'extra_field'    => 'injected',
        ]);

        $this->call(
            'POST',
            '/api/v1/payments/webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Gateway'        => 'stripe',
                'HTTP_Stripe-Signature' => "t={$timestamp},v1={$sig}",
                'CONTENT_TYPE'          => 'application/json',
            ],
            $tamperedBody  // different from what was signed
        )->assertStatus(400);
    }

    // ── Idempotency ──────────────────────────────────────────────────────────

    public function test_already_paid_webhook_is_acknowledged_without_reprocessing(): void
    {
        // Mark payment as already PAID
        $this->payment->update(['status' => PaymentStatus::PAID, 'paid_at' => now()]);

        $rawBody   = json_encode([
            'payment_number' => $this->payment->payment_number,
            'transaction_id' => 'txn_already',
        ]);
        $timestamp = time();
        $sig       = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $this->stripeSecret);

        $response = $this->call(
            'POST',
            '/api/v1/payments/webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Gateway'        => 'stripe',
                'HTTP_Stripe-Signature' => "t={$timestamp},v1={$sig}",
                'CONTENT_TYPE'          => 'application/json',
            ],
            $rawBody
        );

        $response->assertStatus(200)
                 ->assertJsonPath('message', 'Already processed.');

        // Payment record must not have been touched
        $this->assertDatabaseHas('payments', [
            'id'     => $this->payment->id,
            'status' => PaymentStatus::PAID->value,
        ]);
    }

    // ── Unknown payment number ───────────────────────────────────────────────

    public function test_unknown_payment_number_returns_acknowledged_without_error(): void
    {
        $rawBody   = json_encode([
            'payment_number' => 'PAY-DOESNOTEXIST',
            'transaction_id' => 'txn_fake',
        ]);
        $timestamp = time();
        $sig       = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $this->stripeSecret);

        $this->call(
            'POST',
            '/api/v1/payments/webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Gateway'        => 'stripe',
                'HTTP_Stripe-Signature' => "t={$timestamp},v1={$sig}",
                'CONTENT_TYPE'          => 'application/json',
            ],
            $rawBody
        )->assertStatus(200)
         ->assertJsonPath('message', 'Acknowledged.');
    }

    // ── Valid signature ──────────────────────────────────────────────────────

    public function test_valid_stripe_webhook_confirms_payment(): void
    {
        $payload   = [
            'payment_number' => $this->payment->payment_number,
            'transaction_id' => 'txn_stripe_test_123',
        ];
        $rawBody   = json_encode($payload);
        $timestamp = time();
        $sig       = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $this->stripeSecret);

        $this->call(
            'POST',
            '/api/v1/payments/webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Gateway'        => 'stripe',
                'HTTP_Stripe-Signature' => "t={$timestamp},v1={$sig}",
                'CONTENT_TYPE'          => 'application/json',
            ],
            $rawBody
        )->assertStatus(200)
         ->assertJsonPath('message', 'Payment confirmed.');

        $this->assertDatabaseHas('payments', [
            'id'     => $this->payment->id,
            'status' => PaymentStatus::PAID->value,
        ]);
    }

    public function test_valid_stripe_webhook_creates_payment_log(): void
    {
        $payload   = [
            'payment_number' => $this->payment->payment_number,
            'transaction_id' => 'txn_log_test',
        ];
        $rawBody   = json_encode($payload);
        $timestamp = time();
        $sig       = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $this->stripeSecret);

        $this->call(
            'POST',
            '/api/v1/payments/webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Gateway'        => 'stripe',
                'HTTP_Stripe-Signature' => "t={$timestamp},v1={$sig}",
                'CONTENT_TYPE'          => 'application/json',
            ],
            $rawBody
        );

        $this->assertDatabaseHas('payment_logs', [
            'payment_id' => $this->payment->id,
            'event'      => 'confirmed',
        ]);
    }

    // ── Attacker spoofing: the core fraud scenario ───────────────────────────

    public function test_attacker_cannot_confirm_payment_without_valid_signature(): void
    {
        // Simulate an attacker who knows the payment_number (returned in API responses)
        // but does not have the webhook secret.
        $this->postJson(
            '/api/v1/payments/webhook',
            [
                'payment_number' => $this->payment->payment_number,
                'transaction_id' => 'fake_txn',
            ],
            ['X-Gateway' => 'stripe']
            // No Stripe-Signature header
        )->assertStatus(400);

        // Payment must remain PENDING
        $this->assertDatabaseHas('payments', [
            'id'     => $this->payment->id,
            'status' => PaymentStatus::PENDING->value,
        ]);
    }
}
