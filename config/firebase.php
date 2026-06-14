<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Firebase Project ID
    |--------------------------------------------------------------------------
    | Required for FCM HTTP v1 API. Used to build the send endpoint:
    |   https://fcm.googleapis.com/v1/projects/{project_id}/messages:send
    */

    'project_id' => env('FIREBASE_PROJECT_ID'),

    /*
    |--------------------------------------------------------------------------
    | Service Account Credentials Path
    |--------------------------------------------------------------------------
    | Absolute or storage_path()-relative path to the service account JSON
    | downloaded from Firebase Console → Project Settings → Service Accounts.
    |
    | Example: storage/app/firebase-credentials.json
    | Set via env: FIREBASE_CREDENTIALS=/absolute/path/to/credentials.json
    */

    'credentials_path' => env('FIREBASE_CREDENTIALS'),

    /*
    |--------------------------------------------------------------------------
    | Android Notification Channel
    |--------------------------------------------------------------------------
    | Android 8+ requires a channel_id. This must match a channel registered
    | in the Flutter/Android app's notification channel setup.
    */

    'android_channel_id' => env('FIREBASE_ANDROID_CHANNEL_ID', 'velora_notifications'),

];
