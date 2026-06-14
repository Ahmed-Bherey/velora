<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationCancelledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Reservation $reservation)
    {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail', 'firebase'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reservation Cancelled — ' . $this->reservation->confirmation_code)
            ->greeting("Hello {$notifiable->name},")
            ->line('Your reservation has been cancelled.')
            ->line('**Confirmation Code:** ' . $this->reservation->confirmation_code)
            ->line('**Reason:** ' . ($this->reservation->cancellation_reason ?? 'No reason provided'))
            ->line('We hope to serve you again soon.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'              => 'reservation_cancelled',
            'reservation_id'    => $this->reservation->id,
            'confirmation_code' => $this->reservation->confirmation_code,
            'message'           => 'Your reservation has been cancelled.',
            'reason'            => $this->reservation->cancellation_reason,
        ];
    }

    public function toFirebase(object $notifiable): array
    {
        return [
            'title' => 'Reservation Cancelled',
            'body'  => 'Your reservation at ' . $this->reservation->restaurant?->name . ' has been cancelled.',
            'type'  => 'reservation_cancelled',
            'data'  => [
                'reservation_id' => (string) $this->reservation->id,
            ],
        ];
    }
}
