<?php

namespace App\Channels;

use App\Models\DeviceToken;
use App\Services\FirebaseService;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Laravel notification channel for Firebase Cloud Messaging.
 *
 * Usage — add 'firebase' to the via() array of any Notification class that
 * implements toFirebase(). The channel fetches the notifiable's active device
 * tokens, sends the push notification, and prunes any tokens FCM rejects.
 *
 * The notification class must implement:
 *   public function toFirebase(object $notifiable): array
 *
 * Return shape:
 *   [
 *     'title' => string,
 *     'body'  => string,
 *     'type'  => string,   // used in data payload for client routing
 *     'data'  => array,    // arbitrary key→string pairs
 *   ]
 */
class FirebaseChannel
{
    public function __construct(private readonly FirebaseService $firebase) {}

    public function send(mixed $notifiable, Notification $notification): void
    {
        if (!method_exists($notification, 'toFirebase')) {
            return;
        }

        // Collect active FCM tokens for this user.
        $tokens = DeviceToken::where('user_id', $notifiable->getKey())
            ->where('is_active', true)
            ->pluck('token')
            ->all();

        if (empty($tokens)) {
            return; // No registered devices — silent, not an error.
        }

        $payload = $notification->toFirebase($notifiable);

        $result = $this->firebase->sendToTokens($tokens, $payload);

        // Deactivate tokens FCM reports as invalid.
        if (!empty($result['invalid_tokens'])) {
            $this->firebase->pruneInvalidTokens($result['invalid_tokens']);

            Log::info('FirebaseChannel: pruned invalid tokens', [
                'user_id' => $notifiable->getKey(),
                'count'   => count($result['invalid_tokens']),
            ]);
        }

        // Touch last_used_at for tokens that sent successfully.
        $validTokens = array_diff($tokens, $result['invalid_tokens']);
        if (!empty($validTokens)) {
            DeviceToken::whereIn('token', $validTokens)
                ->update(['last_used_at' => now()]);
        }
    }
}
