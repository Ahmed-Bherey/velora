<?php

namespace App\Services;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Events\PaymentProcessed;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\PaymentConfirmedNotification;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(private readonly PaymobService $paymob) {}

    /**
     * Initiate a payment for an order or reservation.
     *
     * Creates the Payment record first, then calls the gateway. If the gateway
     * call throws, the Payment record is hard-deleted so no orphan remains.
     */
    public function initiate(
        User $customer,
        float $amount,
        PaymentGateway $gateway,
        ?Order $order = null,
        ?Reservation $reservation = null,
        string $currency = 'EGP'
    ): Payment {
        $payment = Payment::create([
            'customer_id'    => $customer->id,
            'order_id'       => $order?->id,
            'reservation_id' => $reservation?->id,
            'amount'         => $amount,
            'currency'       => $currency,
            'gateway'        => $gateway,
            'status'         => PaymentStatus::PENDING,
        ]);

        $payment->log('initiated', ['gateway' => $gateway->value, 'amount' => $amount]);

        try {
            // Eager-load customer so gateway services don't trigger lazy-load queries.
            $payment->loadMissing('customer');
            $gatewayData = $this->dispatchToGateway($payment, $gateway);
        } catch (\Throwable $e) {
            // Remove the orphaned payment record — it was never accepted by the gateway.
            $payment->forceDelete();
            Log::error('Payment initiation failed — payment record removed', [
                'gateway' => $gateway->value,
                'amount'  => $amount,
                'error'   => $e->getMessage(),
            ]);
            throw $e;
        }

        $payment->update(['gateway_response' => $gatewayData]);

        return $payment->fresh();
    }

    /**
     * Handle gateway webhook / callback confirmation.
     */
    public function confirm(Payment $payment, string $transactionId, array $gatewayResponse = []): Payment
    {
        $payment->update([
            'status'                 => PaymentStatus::PAID,
            'gateway_transaction_id' => $transactionId,
            'gateway_response'       => $gatewayResponse,
            'paid_at'                => now(),
        ]);

        $payment->log('confirmed', ['transaction_id' => $transactionId]);

        $invoice = $this->generateInvoice($payment);
        $fresh   = $payment->fresh();

        $fresh->customer?->notify(new PaymentConfirmedNotification($fresh, $invoice));
        event(new PaymentProcessed($fresh));

        return $fresh;
    }

    /**
     * Mark payment as failed.
     */
    public function fail(Payment $payment, string $reason): Payment
    {
        $payment->update([
            'status'         => PaymentStatus::FAILED,
            'failure_reason' => $reason,
        ]);

        $payment->log('failed', ['reason' => $reason]);

        return $payment->fresh();
    }

    /**
     * Process a refund.
     */
    public function refund(Payment $payment, float $amount, string $reason): \App\Models\Refund
    {
        if ($payment->status !== PaymentStatus::PAID) {
            throw new \InvalidArgumentException('Only paid payments can be refunded.');
        }

        $refund = $payment->refunds()->create([
            'amount' => $amount,
            'reason' => $reason,
            'status' => 'pending',
        ]);

        // In production: call gateway refund API here
        $refund->update(['status' => 'processed', 'processed_at' => now()]);

        if ($amount >= $payment->amount) {
            $payment->update(['status' => PaymentStatus::REFUNDED]);
        }

        $payment->log('refunded', ['amount' => $amount, 'reason' => $reason]);

        return $refund;
    }

    private function dispatchToGateway(Payment $payment, PaymentGateway $gateway): array
    {
        return match ($gateway) {
            PaymentGateway::CASH   => ['method' => 'cash', 'status' => 'awaiting'],
            PaymentGateway::PAYMOB => $this->initiatePaymob($payment),
            PaymentGateway::STRIPE => $this->initiateStripe($payment),
            PaymentGateway::FAWRY  => $this->initiateFawry($payment),
        };
    }

    private function initiatePaymob(Payment $payment): array
    {
        $result = $this->paymob->initiate($payment);

        return [
            'gateway'         => 'paymob',
            'payment_key'     => $result['payment_key'],
            'iframe_id'       => $result['iframe_id'],
            'iframe_url'      => $result['iframe_url'],
            'paymob_order_id' => $result['paymob_order_id'],
            'callback_url'    => $result['callback_url'],
            'status'          => 'awaiting_payment',
        ];
    }

    private function initiateStripe(Payment $payment): array
    {
        // TODO: Integrate Stripe PaymentIntent API
        return ['gateway' => 'stripe', 'client_secret' => null, 'status' => 'pending_integration'];
    }

    private function initiateFawry(Payment $payment): array
    {
        // TODO: Integrate Fawry API
        return ['gateway' => 'fawry', 'reference_number' => null, 'status' => 'pending_integration'];
    }

    private function generateInvoice(Payment $payment): Invoice
    {
        $payment->loadMissing('order');
        $order = $payment->order;

        if ($order) {
            // Snapshot the exact financial values already computed and stored by
            // Order::recalculateTotals(). The formula there is:
            //   total = subtotal + tax_amount - discount_amount + delivery_fee
            // VAT is NOT recalculated here. payment->amount equals order->total,
            // which already contains tax. Recalculating from payment->amount
            // would apply VAT a second time.
            $subtotal    = $order->subtotal;
            $tax         = $order->tax_amount;
            $discount    = $order->discount_amount;
            $deliveryFee = $order->delivery_fee;
            $total       = $order->total;
        } else {
            // Reservation payment — no order is attached.
            // The collected amount is the exact charge agreed at initiation.
            // No subtotal/tax breakdown exists at the reservation layer,
            // so the full amount is recorded as subtotal with zeros elsewhere.
            $subtotal    = $payment->amount;
            $tax         = 0.00;
            $discount    = 0.00;
            $deliveryFee = 0.00;
            $total       = $payment->amount;
        }

        return Invoice::create([
            'customer_id'    => $payment->customer_id,
            'order_id'       => $payment->order_id,
            'reservation_id' => $payment->reservation_id,
            'payment_id'     => $payment->id,
            'subtotal'       => $subtotal,
            'tax'            => $tax,
            'discount'       => $discount,
            'delivery_fee'   => $deliveryFee,
            'total'          => $total,
            'currency'       => $payment->currency,
            'status'         => 'paid',
            'issued_at'      => now(),
        ]);
    }
}
