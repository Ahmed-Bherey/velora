<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Reservation $reservation)
    {
        $this->onQueue('notifications');
    }

    /**
     * Channels — database always; email if notifiable has email.
     * Architecture supports adding 'firebase' channel in the future.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail', 'firebase'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reservation Received — ' . $this->reservation->confirmation_code)
            ->greeting("Hello {$notifiable->name}!")
            ->line('Your reservation has been received and is pending confirmation.')
            ->line('**Restaurant:** ' . $this->reservation->restaurant?->name)
            ->line('**Date:** ' . $this->reservation->reservation_date->format('D, M j Y'))
            ->line('**Time:** ' . $this->reservation->start_time . ' – ' . $this->reservation->end_time)
            ->line('**Guests:** ' . $this->reservation->guest_count)
            ->line('**Confirmation Code:** ' . $this->reservation->confirmation_code)
            ->action('View Reservation', url('/reservations/' . $this->reservation->id))
            ->line('Thank you for choosing us!');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'              => 'reservation_created',
            'reservation_id'    => $this->reservation->id,
            'confirmation_code' => $this->reservation->confirmation_code,
            'message'           => 'Your reservation has been received. Confirmation code: ' . $this->reservation->confirmation_code,
            'restaurant'        => $this->reservation->restaurant?->name,
            'date'              => $this->reservation->reservation_date->format('Y-m-d'),
            'start_time'        => $this->reservation->start_time,
        ];
    }

    /**
     * Future Firebase push notification payload.
     * Wire this up by registering a custom 'firebase' notification channel.
     */
    public function toFirebase(object $notifiable): array
    {
        return [
            'title' => 'Reservation Received',
            'body'  => 'Your reservation at ' . $this->reservation->restaurant?->name . ' is pending confirmation.',
            'type'  => 'reservation_created',
            'data'  => [
                'reservation_id' => (string) $this->reservation->id,
            ],
        ];
    }
}
