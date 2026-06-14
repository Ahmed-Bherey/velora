<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\PaymentService;
use App\Services\WebhookVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly WebhookVerificationService $webhookVerifier,
    ) {}

    /**
     * Initiate a payment for an order or reservation.
     *
     * For order payments the amount is taken from order.total.
     * For reservation payments the caller must supply `amount` explicitly,
     * because reservations have no stored deposit amount on the model.
     */
    public function initiate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id'       => ['nullable', 'integer', 'exists:orders,id'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
            'gateway'        => ['required', Rule::enum(PaymentGateway::class)],
            'amount'         => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $order       = isset($data['order_id'])       ? Order::findOrFail($data['order_id'])            : null;
        $reservation = isset($data['reservation_id']) ? Reservation::findOrFail($data['reservation_id']) : null;

        if ($order && $order->customer_id !== $request->user()->id) {
            abort(403, 'You may only initiate payment for your own orders.');
        }
        if ($reservation && $reservation->customer_id !== $request->user()->id) {
            abort(403, 'You may only initiate payment for your own reservations.');
        }

        // Amount resolution: order total takes precedence; reservation payments
        // require an explicit amount because the Reservation model has no deposit field.
        $amount = $order?->total ?? $data['amount'] ?? null;

        if (empty($amount) || $amount <= 0) {
            abort(422, 'A positive payment amount is required. For reservation payments pass `amount` in the request body.');
        }

        $payment = $this->paymentService->initiate(
            $request->user(),
            (float) $amount,
            PaymentGateway::from($data['gateway']),
            $order,
            $reservation,
        );

        return ApiResponse::created($payment, 'Payment initiated.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Paymob — dedicated webhook endpoint
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Handle Paymob's server-to-server transaction webhook.
     *
     * Paymob does not support custom request headers, so this endpoint is
     * gateway-specific and does not use the X-Gateway header dispatch used
     * by the generic webhook() below.
     *
     * Security: HMAC-SHA512 verification over the `obj` fields against ?hmac=
     * query parameter. Performed before any database work.
     *
     * Paymob sends callbacks for ALL transaction outcomes (success AND failure).
     * We return 200 for failed transactions so Paymob stops retrying, but we
     * skip the database confirmation step.
     */
    public function paymobWebhook(Request $request): JsonResponse
    {
        // Step 1 — HMAC-SHA512 verification (throws 400 on failure)
        $this->webhookVerifier->verify($request, PaymentGateway::PAYMOB);

        $obj = $request->input('obj', []);

        // Step 2 — Only process successful, settled transactions.
        // Paymob sends callbacks for declines, pending 3DS, voids, etc.
        // Return 200 for all non-successful outcomes so Paymob stops retrying.
        if (!($obj['success'] ?? false)) {
            Log::info('Paymob webhook: non-successful transaction — acknowledged without processing', [
                'pending'     => $obj['pending']     ?? null,
                'is_voided'   => $obj['is_voided']   ?? null,
                'is_refunded' => $obj['is_refunded']  ?? null,
                'order_id'    => $obj['order']['id'] ?? null,
            ]);

            return ApiResponse::success(null, 'Transaction not successful — acknowledged.');
        }

        // Step 3 — Locate our payment via merchant_order_id (set to our payment_number).
        $paymentNumber = $obj['order']['merchant_order_id'] ?? null;

        if (empty($paymentNumber)) {
            Log::warning('Paymob webhook: missing merchant_order_id in obj.order', [
                'paymob_order_id' => $obj['order']['id'] ?? null,
            ]);
            abort(400, 'Missing merchant_order_id.');
        }

        $payment = Payment::where('payment_number', $paymentNumber)->first();

        if (!$payment) {
            // Return 200 so Paymob does not keep retrying an unknown reference.
            Log::warning('Paymob webhook: unknown payment_number', [
                'payment_number' => $paymentNumber,
            ]);
            return ApiResponse::success(null, 'Acknowledged.');
        }

        // Step 4 — Idempotency: if already PAID, return 200 without reprocessing.
        if ($payment->status === PaymentStatus::PAID) {
            return ApiResponse::success(null, 'Already processed.');
        }

        // Step 5 — Confirm payment.
        $transactionId = (string) ($obj['id'] ?? '');
        $updated       = $this->paymentService->confirm($payment, $transactionId, $request->all());

        Log::info('Paymob payment confirmed via webhook', [
            'payment_number' => $paymentNumber,
            'transaction_id' => $transactionId,
        ]);

        return ApiResponse::success($updated, 'Payment confirmed.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Generic webhook (Stripe / Fawry)
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Handle inbound gateway webhooks for Stripe and Fawry.
     *
     * Uses the X-Gateway request header to identify the gateway.
     * Paymob has its own dedicated endpoint (paymobWebhook) above.
     *
     * Security:
     *  1. Determine the gateway from the X-Gateway header.
     *  2. Delegate signature verification to WebhookVerificationService.
     *     Any failure throws HttpException(400) before any DB work.
     *  3. Look up the payment by payment_number — reject if not found.
     *  4. Idempotency: if already PAID, return 200 immediately.
     *  5. Confirm the payment and generate the invoice.
     */
    public function webhook(Request $request): JsonResponse
    {
        // Step 1 — identify gateway
        $gatewayHeader = $request->header('X-Gateway', '');
        $gateway       = PaymentGateway::tryFrom(strtolower($gatewayHeader));

        if ($gateway === null || $gateway === PaymentGateway::PAYMOB) {
            // Paymob must use /webhook/paymob. Unknown headers are rejected.
            Log::warning('Generic webhook: unknown or disallowed X-Gateway header', [
                'header' => $gatewayHeader,
                'ip'     => $request->ip(),
            ]);
            abort(400, 'Unknown or missing X-Gateway header. Paymob must use /webhook/paymob.');
        }

        // Step 2 — cryptographic verification (throws 400 on failure)
        $this->webhookVerifier->verify($request, $gateway);

        // Step 3 — locate payment
        $paymentNumber = $request->input('payment_number');
        if (empty($paymentNumber)) {
            Log::warning('Generic webhook missing payment_number', ['gateway' => $gateway->value]);
            abort(400, 'Missing payment_number.');
        }

        $payment = Payment::where('payment_number', $paymentNumber)->first();
        if (!$payment) {
            Log::warning('Generic webhook: unknown payment_number', [
                'gateway'        => $gateway->value,
                'payment_number' => $paymentNumber,
            ]);
            return ApiResponse::success(null, 'Acknowledged.');
        }

        // Step 4 — idempotency
        if ($payment->status === PaymentStatus::PAID) {
            return ApiResponse::success(null, 'Already processed.');
        }

        // Step 5 — confirm
        $transactionId = $request->input('transaction_id', '');
        $updated       = $this->paymentService->confirm($payment, $transactionId, $request->all());

        Log::info('Webhook payment confirmed', [
            'gateway'        => $gateway->value,
            'payment_number' => $paymentNumber,
            'transaction_id' => $transactionId,
        ]);

        return ApiResponse::success($updated, 'Payment confirmed.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Other endpoints
    // ──────────────────────────────────────────────────────────────────────────

    public function refund(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('refund', $payment);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string'],
        ]);

        $refund = $this->paymentService->refund($payment, $data['amount'], $data['reason'] ?? '');

        return ApiResponse::success($refund, 'Refund processed.');
    }

    public function myPayments(Request $request): JsonResponse
    {
        $payments = Payment::where('customer_id', $request->user()->id)
            ->with(['order:id,order_number', 'invoice'])
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($payments, 'Payment history retrieved.');
    }
}
