<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends push notifications via Firebase Cloud Messaging HTTP v1 API.
 *
 * Auth: OAuth2 access token derived from a service account JSON using a
 * self-signed RS256 JWT — zero additional composer packages required.
 *
 * Endpoint:  POST https://fcm.googleapis.com/v1/projects/{id}/messages:send
 * Scope:     https://www.googleapis.com/auth/firebase.messaging
 */
class FirebaseService
{
    private const TOKEN_ENDPOINT  = 'https://oauth2.googleapis.com/token';
    private const MESSAGING_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const CACHE_KEY       = 'firebase_v1_access_token';
    private const TOKEN_TTL       = 3500; // FCM tokens are valid 3600 s; refresh 100 s early

    /**
     * Send a push notification to one or more FCM registration tokens.
     *
     * FCM v1 does not support multicast in a single request; we send one
     * request per token. For typical apps (1-3 devices per user) this is fast.
     *
     * @param  string[]  $tokens   Active FCM registration tokens
     * @param  array     $payload  Standardised toFirebase() payload:
     *                               ['title' => '', 'body' => '', 'type' => '', 'data' => []]
     * @return array{success: int, failure: int, invalid_tokens: string[]}
     */
    public function sendToTokens(array $tokens, array $payload): array
    {
        $projectId = config('firebase.project_id');

        if (empty($tokens) || empty($projectId)) {
            return ['success' => 0, 'failure' => 0, 'invalid_tokens' => []];
        }

        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            Log::warning('FirebaseService: no access token available — skipping push notification.');
            return ['success' => 0, 'failure' => 0, 'invalid_tokens' => []];
        }

        $endpoint         = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $androidChannelId = config('firebase.android_channel_id', 'velora_notifications');
        $results          = ['success' => 0, 'failure' => 0, 'invalid_tokens' => []];

        foreach ($tokens as $token) {
            $body = [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => $payload['title'] ?? '',
                        'body'  => $payload['body']  ?? '',
                    ],
                    // All data values must be strings per FCM v1 spec.
                    'data' => array_merge(
                        ['type' => $payload['type'] ?? 'notification'],
                        array_map('strval', $payload['data'] ?? [])
                    ),
                    'android' => [
                        'priority'     => 'high',
                        'notification' => [
                            'channel_id'   => $androidChannelId,
                            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                            'sound'        => 'default',
                        ],
                    ],
                    'apns' => [
                        'headers' => ['apns-priority' => '10'],
                        'payload' => [
                            'aps' => [
                                'alert'             => [
                                    'title' => $payload['title'] ?? '',
                                    'body'  => $payload['body']  ?? '',
                                ],
                                'sound'             => 'default',
                                'badge'             => 1,
                                'content-available' => 1,
                            ],
                        ],
                    ],
                ],
            ];

            try {
                $response = Http::withToken($accessToken)
                    ->timeout(10)
                    ->post($endpoint, $body);

                if ($response->successful()) {
                    $results['success']++;
                } else {
                    $results['failure']++;

                    if ($this->isInvalidToken($response)) {
                        $results['invalid_tokens'][] = $token;
                    } else {
                        Log::error('FirebaseService: FCM v1 send failed', [
                            'token_prefix' => substr($token, 0, 12) . '…',
                            'http_status'  => $response->status(),
                            'body'         => $response->body(),
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                $results['failure']++;
                Log::error('FirebaseService: exception during FCM send', ['message' => $e->getMessage()]);
            }
        }

        return $results;
    }

    /**
     * Deactivate tokens that FCM v1 reports as unregistered or invalid.
     */
    public function pruneInvalidTokens(array $invalidTokens): void
    {
        if (empty($invalidTokens)) {
            return;
        }

        \App\Models\DeviceToken::whereIn('token', $invalidTokens)
            ->update(['is_active' => false]);
    }

    // ── OAuth2 / JWT helpers ─────────────────────────────────────────────────

    private function getAccessToken(): ?string
    {
        return Cache::remember(self::CACHE_KEY, self::TOKEN_TTL, fn () => $this->fetchAccessToken());
    }

    private function fetchAccessToken(): ?string
    {
        $credentialsPath = config('firebase.credentials_path');

        if (empty($credentialsPath) || !file_exists($credentialsPath)) {
            Log::warning('FirebaseService: FIREBASE_CREDENTIALS path is not set or does not exist.', [
                'path' => $credentialsPath,
            ]);
            return null;
        }

        $credentials = json_decode(file_get_contents($credentialsPath), true);

        if (!isset($credentials['private_key'], $credentials['client_email'])) {
            Log::error('FirebaseService: service account JSON is missing private_key or client_email.');
            return null;
        }

        $jwt = $this->buildJwt($credentials['client_email'], $credentials['private_key']);

        try {
            $response = Http::asForm()->timeout(10)->post(self::TOKEN_ENDPOINT, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            Log::error('FirebaseService: OAuth2 token exchange failed', [
                'http_status' => $response->status(),
                'body'        => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error('FirebaseService: exception fetching OAuth2 token', ['message' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Build a signed RS256 JWT for the Google OAuth2 token endpoint.
     * Uses only built-in PHP openssl functions — no extra packages.
     */
    private function buildJwt(string $clientEmail, string $privateKey): string
    {
        $now = time();

        $header  = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode(json_encode([
            'iss'   => $clientEmail,
            'sub'   => $clientEmail,
            'aud'   => self::TOKEN_ENDPOINT,
            'iat'   => $now,
            'exp'   => $now + 3600,
            'scope' => self::MESSAGING_SCOPE,
        ]));

        $signingInput = $header . '.' . $payload;
        openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return $signingInput . '.' . $this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Detect tokens FCM v1 considers unregistered or invalid.
     *
     * FCM v1 error shapes:
     *   - HTTP 404 → UNREGISTERED (token does not exist in FCM)
     *   - HTTP 400 + details[].errorCode = "UNREGISTERED" | "INVALID_ARGUMENT"
     */
    private function isInvalidToken(\Illuminate\Http\Client\Response $response): bool
    {
        if ($response->status() === 404) {
            return true;
        }

        $error = $response->json('error') ?? [];

        foreach ($error['details'] ?? [] as $detail) {
            if (in_array($detail['errorCode'] ?? '', ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                return true;
            }
        }

        return false;
    }
}
