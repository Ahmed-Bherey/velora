<?php

namespace App\Notifications;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Payment $payment,
        public readonly Invoice $invoice,
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail', 'firebase'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Payment Confirmed — ' . $this->invoice->invoice_number)
            ->greeting("Hello {$notifiable->name}!")
            ->line('Your payment has been confirmed. Thank you!')
            ->line('**Invoice:** ' . $this->invoice->invoice_number)
            ->line('**Amount:** ' . number_format($this->invoice->total, 2) . ' ' . $this->invoice->currency)
            ->line('**Gateway:** ' . ucfirst($this->payment->gateway->value))
            ->line('**Date:** ' . $this->payment->paid_at?->format('D, M j Y H:i'))
            ->line('Keep this email as your receipt.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'           => 'payment_confirmed',
            'payment_id'     => $this->payment->id,
            'invoice_id'     => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'amount'         => $this->invoice->total,
            'currency'       => $this->invoice->currency,
            'message'        => 'Payment of ' . number_format($this->invoice->total, 2) . ' ' . $this->invoice->currency . ' confirmed. Invoice: ' . $this->invoice->invoice_number,
        ];
    }

    public function toFirebase(object $notifiable): array
    {
        return [
            'title' => 'Payment Confirmed',
            'body'  => 'Payment of ' . number_format($this->invoice->total, 2) . ' ' . $this->invoice->currency . ' received.',
            'type'  => 'payment_confirmed',
            'data'  => [
                'payment_id' => (string) $this->payment->id,
            ],
        ];
    }
}
