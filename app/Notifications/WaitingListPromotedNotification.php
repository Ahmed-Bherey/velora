<?php

namespace App\Notifications;

use App\Models\WaitingListEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitingListPromotedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly WaitingListEntry $entry)
    {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail', 'firebase'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $list   = $this->entry->waitingList;
        $branch = $list?->branch;

        return (new MailMessage)
            ->subject('A Table Is Available — ' . ($branch?->name ?? 'Your Restaurant'))
            ->greeting("Good news, {$notifiable->name}!")
            ->line('A table has become available for your party of ' . $this->entry->party_size . '.')
            ->line('**Branch:** ' . ($branch?->name ?? 'N/A'))
            ->line('**Date:** ' . ($list?->date?->format('D, M j Y') ?? 'N/A'))
            ->line('Please contact the restaurant or visit the app to confirm your seat.')
            ->line('This offer may expire soon — act quickly!');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'        => 'waiting_list_promoted',
            'entry_id'    => $this->entry->id,
            'party_size'  => $this->entry->party_size,
            'message'     => 'A table is available for your party. Please confirm your seat.',
            'branch'      => $this->entry->waitingList?->branch?->name,
            'date'        => $this->entry->waitingList?->date?->format('Y-m-d'),
        ];
    }

    public function toFirebase(object $notifiable): array
    {
        return [
            'title' => 'Table Available',
            'body'  => 'A table is ready for your party of ' . $this->entry->party_size . '. Confirm your seat now.',
            'type'  => 'waiting_list_promoted',
            'data'  => [
                'entry_id' => (string) $this->entry->id,
            ],
        ];
    }
}
