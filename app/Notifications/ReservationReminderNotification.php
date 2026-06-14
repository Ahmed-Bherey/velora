<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationReminderNotification extends Notification implements ShouldQueue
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
            ->subject('Upcoming Reservation Reminder — ' . $this->reservation->restaurant?->name)
            ->greeting("Reminder, {$notifiable->name}!")
            ->line('You have an upcoming reservation in about 1 hour.')
            ->line('**Restaurant:** ' . $this->reservation->restaurant?->name)
            ->line('**Address:** ' . $this->reservation->branch?->address)
            ->line('**Time:** ' . $this->reservation->start_time)
            ->line('**Table:** ' . $this->reservation->table?->name)
            ->line('**Guests:** ' . $this->reservation->guest_count)
            ->line('**Confirmation Code:** ' . $this->reservation->confirmation_code)
            ->line("Please arrive on time. We look forward to seeing you!");
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'              => 'reservation_reminder',
            'reservation_id'    => $this->reservation->id,
            'confirmation_code' => $this->reservation->confirmation_code,
            'message'           => 'Reminder: your reservation at ' . $this->reservation->restaurant?->name . ' starts at ' . $this->reservation->start_time,
            'restaurant'        => $this->reservation->restaurant?->name,
            'start_time'        => $this->reservation->start_time,
        ];
    }

    public function toFirebase(object $notifiable): array
    {
        return [
            'title' => 'Reservation Reminder',
            'body'  => 'Your reservation at ' . $this->reservation->restaurant?->name . ' starts at ' . $this->reservation->start_time,
            'type'  => 'reservation_reminder',
            'data'  => [
                'reservation_id' => (string) $this->reservation->id,
            ],
        ];
    }
}
