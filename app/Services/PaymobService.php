<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Implements the Paymob Accept 3-step hosted payment flow:
 *
 *  Step 1 — Auth:         exchange API key for a short-lived auth token.
 *  Step 2 — Register order: create a Paymob order and get a Paymob order ID.
 *  Step 3 — Payment key:  get a single-use payment key tied to the order.
 *
 * The returned payment key + iframe URL are passed to the frontend, which
 * renders the Paymob hosted iframe to collect card details.
 *
 * Paymob sends the transaction result to our dedicated webhook endpoint:
 *   POST /api/v1/payments/webhook/paymob
 * The webhook is verified by WebhookVerificationService (HMAC-SHA512).
 */
class PaymobService
{
    private const BASE_URL        = 'https://accept.paymob.com/api';
    private const CONNECT_TIMEOUT = 10;   // seconds — abort if TCP handshake stalls
    private const REQUEST_TIMEOUT = 15;   // seconds — abort if Paymob is slow to respond

    /**
     * Run the 3-step Paymob initiation flow.
     *
     * @return array{
     *   payment_key: string,
     *   iframe_id: string,
     *   iframe_url: string,
     *   paymob_order_id: int,
     *   callback_url: string|null
     * }
     * @throws RuntimeException if any API step fails.
     */
    public function initiate(Payment $payment): array
    {
        $authToken   = $this->authenticate();
        $paymobOrder = $this->registerOrder($authToken, $payment);
        $paymentKey  = $this->getPaymentKey($authToken, $paymobOrder['id'], $payment);
        $iframeId    = config('services.paymob.iframe_id');

        return [
            'payment_key'     => $paymentKey,
            'iframe_id'       => $iframeId,
            'iframe_url'      => "https://accept.paymob.com/api/acceptance/iframes/{$iframeId}?payment_token={$paymentKey}",
            'paymob_order_id' => $paymobOrder['id'],
            'callback_url'    => config('services.paymob.callback_url'),
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Step 1 — Authentication
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Exchange the API key for a short-lived auth token (valid ~1 hour).
     *
     * POST /auth/tokens
     * Body:     { "api_key": "..." }
     * Response: { "token": "..." }
     */
    private function authenticate(): string
    {
        $apiKey = config('services.paymob.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('Paymob API key is not configured (PAYMOB_API_KEY).');
        }

        try {
            $response = Http::connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::REQUEST_TIMEOUT)
                ->post(self::BASE_URL . '/auth/tokens', ['api_key' => $apiKey]);
        } catch (ConnectionException $e) {
            Log::error('Paymob auth: connection failed', ['error' => $e->getMessage()]);
            throw new RuntimeException('Unable to reach Paymob — authentication step failed.');
        }

        if (!$response->successful()) {
            Log::error('Paymob auth failed', ['status' => $response->status(), 'body' => $response->body()]);
            throw new RuntimeException('Paymob authentication failed (HTTP ' . $response->status() . ').');
        }

        $token = $response->json('token');
        if (empty($token)) {
            throw new RuntimeException('Paymob authentication returned no token.');
        }

        return $token;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Step 2 — Register Order
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Register a Paymob order and get a Paymob order ID.
     *
     * We store our internal payment_number as `merchant_order_id` so we can
     * match it when the webhook arrives (obj.order.merchant_order_id).
     *
     * POST /ecommerce/orders
     */
    private function registerOrder(string $authToken, Payment $payment): array
    {
        $amountCents = (int) round($payment->amount * 100);

        try {
            $response = Http::connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::REQUEST_TIMEOUT)
                ->post(self::BASE_URL . '/ecommerce/orders', [
                    'auth_token'        => $authToken,
                    'delivery_needed'   => false,
                    'amount_cents'      => $amountCents,
                    'currency'          => $payment->currency ?? 'EGP',
                    'merchant_order_id' => $payment->payment_number,
                    'items'             => [],
                ]);
        } catch (ConnectionException $e) {
            Log::error('Paymob order registration: connection failed', [
                'payment_number' => $payment->payment_number,
                'error'          => $e->getMessage(),
            ]);
            throw new RuntimeException('Unable to reach Paymob — order registration step failed.');
        }

        if (!$response->successful()) {
            Log::error('Paymob order registration failed', [
                'payment_number' => $payment->payment_number,
                'status'         => $response->status(),
                'body'           => $response->body(),
            ]);
            throw new RuntimeException('Paymob order registration failed (HTTP ' . $response->status() . ').');
        }

        $id = $response->json('id');
        if (empty($id)) {
            throw new RuntimeException('Paymob order registration returned no order ID.');
        }

        return ['id' => $id];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Step 3 — Payment Key
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Get a single-use payment key for the hosted iframe.
     *
     * The payment key expires after 1 hour.
     * billing_data is required by Paymob — uses customer data when available,
     * placeholder strings otherwise (Paymob rejects empty strings, not "NA").
     *
     * POST /acceptance/payment_keys
     */
    private function getPaymentKey(string $authToken, int $paymobOrderId, Payment $payment): string
    {
        $integrationId = config('services.paymob.integration_id');

        if (empty($integrationId)) {
            throw new RuntimeException('Paymob integration ID is not configured (PAYMOB_INTEGRATION_ID).');
        }

        // $payment->customer is eager-loaded by PaymentService before this call.
        $customer  = $payment->customer;
        $nameParts = $customer ? explode(' ', trim($customer->name ?? 'Velora Customer'), 2) : ['Velora', 'Customer'];
        $firstName = $nameParts[0];
        $lastName  = $nameParts[1] ?? 'Customer';
        $email     = $customer?->email ?? 'NA';
        $phone     = $customer?->phone ?? '+201000000000';

        $amountCents = (int) round($payment->amount * 100);

        try {
            $response = Http::connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::REQUEST_TIMEOUT)
                ->post(self::BASE_URL . '/acceptance/payment_keys', [
                    'auth_token'     => $authToken,
                    'amount_cents'   => $amountCents,
                    'expiration'     => 3600,
                    'order_id'       => $paymobOrderId,
                    'currency'       => $payment->currency ?? 'EGP',
                    'integration_id' => (int) $integrationId,
                    'billing_data'   => [
                        'first_name'      => $firstName,
                        'last_name'       => $lastName,
                        'email'           => $email,
                        'phone_number'    => $phone,
                        'apartment'       => 'NA',
                        'floor'           => 'NA',
                        'street'          => 'NA',
                        'building'        => 'NA',
                        'shipping_method' => 'NA',
                        'postal_code'     => 'NA',
                        'city'            => 'NA',
                        'country'         => 'EG',
                        'state'           => 'NA',
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::error('Paymob payment key: connection failed', [
                'payment_number' => $payment->payment_number,
                'error'          => $e->getMessage(),
            ]);
            throw new RuntimeException('Unable to reach Paymob — payment key step failed.');
        }

        if (!$response->successful()) {
            Log::error('Paymob payment key request failed', [
                'payment_number' => $payment->payment_number,
                'status'         => $response->status(),
                'body'           => $response->body(),
            ]);
            throw new RuntimeException('Paymob payment key request failed (HTTP ' . $response->status() . ').');
        }

        $key = $response->json('token');
        if (empty($key)) {
            throw new RuntimeException('Paymob payment key request returned no token.');
        }

        return $key;
    }
}
