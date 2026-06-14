<?php

namespace App\Services;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Events\PaymentProcessed;
use App\Notifications\PaymentConfirmedNotification;

class PaymentService
{
    /**
     * Initiate a payment for an order or reservation.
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

        // Route to gateway handler
        $gatewayData = $this->dispatchToGateway($payment, $gateway);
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
        // Abstract gateway pattern — implement each gateway here or in separate Gateway classes
        return match($gateway) {
            PaymentGateway::CASH    => ['method' => 'cash', 'status' => 'awaiting'],
            PaymentGateway::PAYMOB  => $this->initiatePaymob($payment),
            PaymentGateway::STRIPE  => $this->initiateStripe($payment),
            PaymentGateway::FAWRY   => $this->initiateFawry($payment),
        };
    }

    private function initiatePaymob(Payment $payment): array
    {
        // TODO: Integrate Paymob API
        // 1. Authenticate → get token
        // 2. Create order → get order_id
        // 3. Create payment key → get payment_key
        return ['gateway' => 'paymob', 'payment_key' => null, 'status' => 'pending_integration'];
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
        $subtotal = $payment->amount;
        $tax      = round($subtotal * 0.14, 2);

        return Invoice::create([
            'customer_id' => $payment->customer_id,
            'order_id'    => $payment->order_id,
            'payment_id'  => $payment->id,
            'subtotal'    => $subtotal,
            'tax'         => $tax,
            'discount'    => 0,
            'total'       => $subtotal + $tax,
            'currency'    => $payment->currency,
            'status'      => 'paid',
            'issued_at'   => now(),
        ]);
    }
}
