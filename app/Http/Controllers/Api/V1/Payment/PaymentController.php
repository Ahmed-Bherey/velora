<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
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

    public function initiate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id'       => ['nullable', 'integer', 'exists:orders,id'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
            'gateway'        => ['required', Rule::enum(PaymentGateway::class)],
        ]);

        $order       = isset($data['order_id'])       ? Order::findOrFail($data['order_id'])             : null;
        $reservation = isset($data['reservation_id']) ? \App\Models\Reservation::findOrFail($data['reservation_id']) : null;

        // Verify the caller owns the order or reservation they are paying for.
        if ($order && $order->customer_id !== $request->user()->id) {
            abort(403, 'You may only initiate payment for your own orders.');
        }
        if ($reservation && $reservation->customer_id !== $request->user()->id) {
            abort(403, 'You may only initiate payment for your own reservations.');
        }

        $amount = $order?->total ?? 0;

        $payment = $this->paymentService->initiate(
            $request->user(),
            $amount,
            PaymentGateway::from($data['gateway']),
            $order,
            $reservation
        );

        return ApiResponse::created($payment, 'Payment initiated.');
    }

    /**
     * Handle an inbound gateway webhook.
     *
     * Security hardening (P0-004):
     *  1. Determine the gateway from the X-Gateway header.
     *  2. Delegate signature/HMAC verification to WebhookVerificationService.
     *     Any failure throws an HttpException(400) before any DB work is done.
     *  3. Look up the payment by payment_number — reject if not found.
     *  4. Idempotency: if already PAID, return 200 immediately (safe replay handling).
     *  5. Confirm the payment and generate the invoice.
     *
     * The route is intentionally kept unauthenticated (no auth:sanctum) because
     * gateways call it server-to-server without a user token. Security is
     * exclusively provided by the cryptographic signature verification in step 2.
     */
    public function webhook(Request $request): JsonResponse
    {
        // Step 1 — identify gateway
        $gatewayHeader = $request->header('X-Gateway', '');
        $gateway       = PaymentGateway::tryFrom(strtolower($gatewayHeader));

        if ($gateway === null) {
            Log::warning('Webhook received with unknown or missing X-Gateway header', [
                'header' => $gatewayHeader,
                'ip'     => $request->ip(),
            ]);
            abort(400, 'Unknown or missing X-Gateway header.');
        }

        // Step 2 — cryptographic verification (throws 400 on failure)
        $this->webhookVerifier->verify($request, $gateway);

        // Step 3 — locate payment
        $paymentNumber = $request->input('payment_number');
        if (empty($paymentNumber)) {
            Log::warning('Webhook missing payment_number', ['gateway' => $gateway->value]);
            abort(400, 'Missing payment_number.');
        }

        $payment = Payment::where('payment_number', $paymentNumber)->first();
        if (!$payment) {
            // Return 200 so the gateway does not keep retrying an invalid reference.
            Log::warning('Webhook references unknown payment_number', [
                'gateway'        => $gateway->value,
                'payment_number' => $paymentNumber,
            ]);
            return ApiResponse::success(null, 'Acknowledged.');
        }

        // Step 4 — idempotency (safe replay)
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
