<?php

namespace App\Services;

use App\Enums\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Verifies inbound payment-gateway webhook requests.
 *
 * Each gateway uses a different signing scheme:
 *
 *   Stripe  — HMAC-SHA256 over "timestamp.rawBody"; header: Stripe-Signature
 *   Paymob  — HMAC-SHA512 over concatenated transaction fields; query param: hmac
 *   Fawry   — SHA-256 over specific field concatenation; body field: signature
 *   Cash    — Internal only; no webhook is ever sent from outside.
 *
 * Call verify() before doing any database work on a webhook.
 * If verification fails an HttpException(400) is thrown; it is never swallowed.
 */
class WebhookVerificationService
{
    /**
     * Verify the incoming request for the given gateway.
     *
     * @throws HttpException 400 on any verification failure.
     */
    public function verify(Request $request, PaymentGateway $gateway): void
    {
        match ($gateway) {
            PaymentGateway::STRIPE => $this->verifyStripe($request),
            PaymentGateway::PAYMOB => $this->verifyPaymob($request),
            PaymentGateway::FAWRY  => $this->verifyFawry($request),
            PaymentGateway::CASH   => $this->rejectCashWebhook(),
        };
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Stripe
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Stripe sends: Stripe-Signature: t=<unix>;v1=<hmac>
     *
     * Verification steps:
     *  1. Parse timestamp and signatures from header.
     *  2. Reconstruct signed payload: "{timestamp}.{rawBody}".
     *  3. Compute HMAC-SHA256 with webhook secret.
     *  4. Compare against all v1 signatures (Stripe may send multiple during key rotation).
     *  5. Reject if timestamp is older than tolerance window (replay protection).
     */
    private function verifyStripe(Request $request): void
    {
        $secret    = config('services.stripe.webhook_secret');
        $tolerance = (int) config('services.stripe.webhook_tolerance_secs', 300);

        if (empty($secret)) {
            $this->fail('stripe', 'Stripe webhook secret is not configured.');
        }

        $header = $request->header('Stripe-Signature', '');
        if (empty($header)) {
            $this->fail('stripe', 'Missing Stripe-Signature header.');
        }

        // Parse header: "t=1234567890,v1=abc123,v1=def456"
        $parts     = explode(',', $header);
        $timestamp = null;
        $signatures = [];

        foreach ($parts as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || empty($signatures)) {
            $this->fail('stripe', 'Malformed Stripe-Signature header.');
        }

        // Replay attack protection
        if (abs(time() - $timestamp) > $tolerance) {
            $this->fail('stripe', "Stripe webhook timestamp is outside tolerance window ({$tolerance}s).");
        }

        $rawBody      = $request->getContent();
        $signedPayload = "{$timestamp}.{$rawBody}";
        $expected      = hash_hmac('sha256', $signedPayload, $secret);

        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return; // Verified
            }
        }

        $this->fail('stripe', 'Stripe webhook signature mismatch.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Paymob
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Paymob sends HMAC in the query string: ?hmac=<value>
     *
     * The HMAC-SHA512 is computed over a specific concatenation of transaction
     * fields sorted and joined without separator. The exact field list depends
     * on the callback type (transaction / token). We validate the "transaction"
     * callback which is the most common.
     *
     * Fields (in this order for transaction callbacks):
     *   amount_cents, created_at, currency, error_occured, has_parent_transaction,
     *   id, integration_id, is_3d_secure, is_auth, is_capture, is_refunded,
     *   is_standalone_payment, is_voided, order.id, owner, pending,
     *   source_data.pan, source_data.sub_type, source_data.type, success
     */
    private function verifyPaymob(Request $request): void
    {
        $secret = config('services.paymob.hmac_secret');

        if (empty($secret)) {
            $this->fail('paymob', 'Paymob HMAC secret is not configured.');
        }

        $receivedHmac = $request->query('hmac', '');
        if (empty($receivedHmac)) {
            $this->fail('paymob', 'Missing hmac query parameter.');
        }

        $obj = $request->input('obj', []);
        if (empty($obj)) {
            $this->fail('paymob', 'Missing obj payload in Paymob webhook.');
        }

        $fields = [
            $obj['amount_cents']            ?? '',
            $obj['created_at']              ?? '',
            $obj['currency']                ?? '',
            $obj['error_occured']           ?? '',
            $obj['has_parent_transaction']  ?? '',
            $obj['id']                      ?? '',
            $obj['integration_id']          ?? '',
            $obj['is_3d_secure']            ?? '',
            $obj['is_auth']                 ?? '',
            $obj['is_capture']              ?? '',
            $obj['is_refunded']             ?? '',
            $obj['is_standalone_payment']   ?? '',
            $obj['is_voided']               ?? '',
            $obj['order']['id']             ?? '',
            $obj['owner']                   ?? '',
            $obj['pending']                 ?? '',
            $obj['source_data']['pan']      ?? '',
            $obj['source_data']['sub_type'] ?? '',
            $obj['source_data']['type']     ?? '',
            $obj['success']                 ?? '',
        ];

        // Paymob uses string representations of booleans
        $normalised = array_map(
            fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v,
            $fields
        );

        $concatenated = implode('', $normalised);
        $expected     = hash_hmac('sha512', $concatenated, $secret);

        if (!hash_equals($expected, strtolower($receivedHmac))) {
            $this->fail('paymob', 'Paymob webhook HMAC mismatch.');
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Fawry
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Fawry sends the signature in the request body as "messageSignature".
     *
     * The SHA-256 hash is computed over:
     *   merchantCode + fawryRefNumber + merchantRefNumber + paymentAmount
     *   + orderStatus + paymentMethod + securityKey
     *
     * All values are concatenated without separator, no spaces.
     */
    private function verifyFawry(Request $request): void
    {
        $securityKey = config('services.fawry.security_key');

        if (empty($securityKey)) {
            $this->fail('fawry', 'Fawry security key is not configured.');
        }

        $receivedSig = $request->input('messageSignature', '');
        if (empty($receivedSig)) {
            $this->fail('fawry', 'Missing messageSignature in Fawry webhook body.');
        }

        $merchantCode     = $request->input('merchantCode', '');
        $fawryRefNumber   = $request->input('fawryRefNumber', '');
        $merchantRef      = $request->input('merchantRefNumber', '');
        $paymentAmount    = $request->input('paymentAmount', '');
        $orderStatus      = $request->input('orderStatus', '');
        $paymentMethod    = $request->input('paymentMethod', '');

        $concatenated = $merchantCode
            . $fawryRefNumber
            . $merchantRef
            . $paymentAmount
            . $orderStatus
            . $paymentMethod
            . $securityKey;

        $expected = hash('sha256', $concatenated);

        if (!hash_equals($expected, strtolower($receivedSig))) {
            $this->fail('fawry', 'Fawry webhook signature mismatch.');
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Cash / Internal
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Cash payments are handled offline by staff — there is no inbound webhook.
     * Any request claiming to be a cash webhook is rejected.
     */
    private function rejectCashWebhook(): void
    {
        $this->fail('cash', 'Cash payments do not use webhooks.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Log a suspicious request and abort with 400.
     * We always return 400 (not 401/403) to avoid leaking information to attackers.
     */
    private function fail(string $gateway, string $reason): never
    {
        Log::warning('Webhook verification failed', [
            'gateway' => $gateway,
            'reason'  => $reason,
        ]);

        abort(400, 'Webhook verification failed.');
    }
}
