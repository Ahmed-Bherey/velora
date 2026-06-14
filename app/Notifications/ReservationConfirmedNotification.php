<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationConfirmedNotification extends Notification implements ShouldQueue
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
            ->subject('Reservation Confirmed — ' . $this->reservation->confirmation_code)
            ->greeting("Hello {$notifiable->name}!")
            ->line('Great news! Your reservation has been confirmed.')
            ->line('**Restaurant:** ' . $this->reservation->restaurant?->name)
            ->line('**Branch:** ' . $this->reservation->branch?->name)
            ->line('**Date:** ' . $this->reservation->reservation_date->format('D, M j Y'))
            ->line('**Time:** ' . $this->reservation->start_time . ' – ' . $this->reservation->end_time)
            ->line('**Table:** ' . $this->reservation->table?->name)
            ->line('**Guests:** ' . $this->reservation->guest_count)
            ->line('**Confirmation Code:** ' . $this->reservation->confirmation_code)
            ->action('View Reservation', url('/reservations/' . $this->reservation->id))
            ->line('We look forward to seeing you!');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'              => 'reservation_confirmed',
            'reservation_id'    => $this->reservation->id,
            'confirmation_code' => $this->reservation->confirmation_code,
            'message'           => 'Your reservation has been confirmed. See you on ' . $this->reservation->reservation_date->format('M j'),
            'restaurant'        => $this->reservation->restaurant?->name,
            'date'              => $this->reservation->reservation_date->format('Y-m-d'),
            'start_time'        => $this->reservation->start_time,
        ];
    }

    public function toFirebase(object $notifiable): array
    {
        return [
            'title' => 'Reservation Confirmed',
            'body'  => 'Your reservation at ' . $this->reservation->restaurant?->name . ' is confirmed.',
            'type'  => 'reservation_confirmed',
            'data'  => [
                'reservation_id' => (string) $this->reservation->id,
            ],
        ];
    }
}
