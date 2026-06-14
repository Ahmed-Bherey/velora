<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentProcessed implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Payment $payment) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->payment->customer_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'payment.processed';
    }

    public function broadcastWith(): array
    {
        return [
            'payment_id'             => $this->payment->id,
            'amount'                 => $this->payment->amount,
            'currency'               => $this->payment->currency,
            'gateway_transaction_id' => $this->payment->gateway_transaction_id,
            'paid_at'                => $this->payment->paid_at?->toIso8601String(),
        ];
    }
}
