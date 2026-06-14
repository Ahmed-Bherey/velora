# Velora — Production Infrastructure Requirements Report

**Generated:** 2026-06-14  
**Scope:** Full codebase audit — `config/`, `app/Services/`, `app/Notifications/`, `app/Events/`, `app/Enums/`, `routes/`, `composer.json`, `docs/`  
**Purpose:** Every external service, credential, key, and account required before production launch.

---

## 1. Required Third-Party Services

### 1.1 Firebase Cloud Messaging (FCM)

| Field | Value |
|---|---|
| **Purpose** | Push notifications to Android, iOS, and Web devices |
| **Required for production?** | **Yes** |
| **Required for MVP?** | **Yes** — all 7 notification classes route through the `firebase` channel |
| **Implementation status** | Complete — `FirebaseService` uses FCM HTTP v1 API with OAuth2 JWT auth. Token management, pruning, and batching all implemented. |
| **Estimated setup time** | 2–3 hours |

**What is implemented:** `app/Services/FirebaseService.php` sends push via `POST https://fcm.googleapis.com/v1/projects/{id}/messages:send`. OAuth2 access tokens are obtained by signing a RS256 JWT using the service account private key and exchanging at `https://oauth2.googleapis.com/token`. Tokens are cached for 3500 seconds. Invalid tokens are pruned automatically.

---

### 1.2 Paymob

| Field | Value |
|---|---|
| **Purpose** | Primary Egyptian payment gateway (credit/debit cards) |
| **Required for production?** | **Yes** — it is a valid `PaymentGateway` enum value and accepted by `POST /payments/initiate` |
| **Required for MVP?** | **Yes** — cash is the only working alternative |
| **Implementation status** | **STUB** — `PaymentService::initiatePaymob()` returns `null` credentials with `status: 'pending_integration'`. Webhook verification is fully implemented in `WebhookVerificationService` (HMAC-SHA512). |
| **Estimated setup time** | 3–5 days (API integration + sandbox testing) |

---

### 1.3 Stripe

| Field | Value |
|---|---|
| **Purpose** | International payment gateway |
| **Required for production?** | Conditional — only if targeting non-Egyptian markets |
| **Required for MVP?** | **No** — can launch with Paymob + Cash only |
| **Implementation status** | **STUB** — `PaymentService::initiateStripe()` returns `null`. Webhook signature verification (HMAC-SHA256, replay protection) fully implemented. |
| **Estimated setup time** | 2–3 days |

---

### 1.4 Fawry

| Field | Value |
|---|---|
| **Purpose** | Egyptian alternative payment gateway (cash at retail points) |
| **Required for production?** | Conditional — depends on target demographic |
| **Required for MVP?** | **No** |
| **Implementation status** | **STUB** — `PaymentService::initiateFawry()` returns `null`. Webhook SHA-256 verification implemented. |
| **Estimated setup time** | 2–3 days |

---

### 1.5 Laravel Reverb (self-hosted WebSockets)

| Field | Value |
|---|---|
| **Purpose** | Realtime broadcast events — order status, reservations, waiting list, table changes |
| **Required for production?** | **Yes** (unless Pusher is chosen instead) |
| **Required for MVP?** | **Yes** — without broadcasting, all realtime events are dropped silently |
| **Implementation status** | Package installed (`laravel/reverb ^1.0` in `composer.json`). Config wired in `config/broadcasting.php`. Not yet deployed. |
| **Estimated setup time** | 4–8 hours (server setup, SSL, Supervisor config) |

---

### 1.6 Pusher (alternative to Reverb)

| Field | Value |
|---|---|
| **Purpose** | Hosted WebSocket alternative to Reverb |
| **Required for production?** | **Choose one: Reverb or Pusher** |
| **Required for MVP?** | Only if not running Reverb |
| **Implementation status** | Config wired in `config/broadcasting.php`. No package installed (Pusher PHP SDK is not in `composer.json`). |
| **Estimated setup time** | 1–2 hours (account + env vars) |

> **Note:** If choosing Pusher, run: `composer require pusher/pusher-php-server`

---

### 1.7 SMTP / Transactional Email Provider

| Field | Value |
|---|---|
| **Purpose** | All 7 notification classes send mail (reservation lifecycle, payment confirmed, waiting list promoted) |
| **Required for production?** | **Yes** |
| **Required for MVP?** | **Yes** |
| **Implementation status** | Config wired. Currently set to `MAIL_MAILER=log` (dev default — all emails go to log file, never sent). Must be switched to a real provider. |
| **Estimated setup time** | 1–2 hours |

**Supported providers (already wired in `config/mail.php`):**
- SMTP (any provider: Mailgun, SendGrid, Amazon SES, Mailtrap)
- Postmark — needs `POSTMARK_API_KEY`
- Resend — needs `RESEND_API_KEY`
- Amazon SES — needs AWS credentials

---

### 1.8 MySQL / MariaDB Database

| Field | Value |
|---|---|
| **Purpose** | Primary data store (currently SQLite in dev/test) |
| **Required for production?** | **Yes** |
| **Required for MVP?** | **Yes** |
| **Implementation status** | Config wired in `config/database.php`. Migration `add_no_show_to_reservations_status_enum` contains a MySQL-only `ALTER TABLE` — confirms MySQL is the intended production DB. |
| **Estimated setup time** | 2–4 hours |

---

### 1.9 Redis

| Field | Value |
|---|---|
| **Purpose** | OAuth2 token caching (`firebase_v1_access_token`), session storage, queue (optional upgrade from database) |
| **Required for production?** | **Strongly recommended** |
| **Required for MVP?** | **Yes for Firebase token caching** — `Cache::remember()` in `FirebaseService` needs a persistent, non-database cache to avoid re-fetching the OAuth2 token on every notification send. With `CACHE_STORE=database` this works but adds DB load. |
| **Implementation status** | Config wired. Not installed on server. |
| **Estimated setup time** | 1–2 hours |

---

### 1.10 AWS S3 (or S3-compatible storage)

| Field | Value |
|---|---|
| **Purpose** | Restaurant logos, menu images, QR code image storage |
| **Required for production?** | **Yes** — local disk storage is not suitable for multi-server or cloud deployments |
| **Required for MVP?** | Conditional — single-server MVP can use local disk temporarily |
| **Implementation status** | Config wired in `config/filesystems.php`. Currently `FILESYSTEM_DISK=local`. No S3 uploads are called in any service yet — no model does `Storage::disk('s3')->put()`. |
| **Estimated setup time** | 2–4 hours |

---

### 1.11 Laravel Telescope (Dev tool)

| Field | Value |
|---|---|
| **Purpose** | Debug panel — request inspection, job monitoring, query logging |
| **Required for production?** | **No** — dev dependency only |
| **Required for MVP?** | No |
| **Implementation status** | Installed (`laravel/telescope ^5.0` in `require-dev`). Routes are registered. **Must be disabled or access-restricted in production.** |
| **Estimated setup time** | 0 — disable via `TELESCOPE_ENABLED=false` |

---

### 1.12 Google Play Console

| Field | Value |
|---|---|
| **Purpose** | Android app distribution |
| **Required for production?** | **Yes** (for Flutter mobile app) |
| **Required for MVP?** | Yes |
| **Implementation status** | Not started — external to this codebase |
| **Estimated setup time** | 1–3 days (account + first submission review) |

---

### 1.13 Apple Developer Account

| Field | Value |
|---|---|
| **Purpose** | iOS app distribution, APNs certificates for push notifications |
| **Required for production?** | **Yes** (for Flutter iOS app) |
| **Required for MVP?** | Yes |
| **Implementation status** | Not started — external to this codebase |
| **Estimated setup time** | 1–7 days (enrollment takes up to 2 business days, then APNs setup) |

---

### 1.14 SSL Certificate

| Field | Value |
|---|---|
| **Purpose** | HTTPS required for Sanctum auth, FCM webhook delivery, Pusher/Reverb WSS |
| **Required for production?** | **Yes** — FCM and Pusher will reject non-HTTPS endpoints |
| **Required for MVP?** | **Yes** |
| **Implementation status** | Not configured |
| **Estimated setup time** | 30 minutes (Let's Encrypt via Certbot) |

---

## 2. Credentials Checklist

### 2.1 Firebase

**Who provides it:** Firebase Console (console.firebase.google.com)

| Credential | Where to get it | Status |
|---|---|---|
| `FIREBASE_PROJECT_ID` | Firebase Console → Project Settings → General | ❌ Missing |
| `FIREBASE_CREDENTIALS` | Firebase Console → Project Settings → Service Accounts → Generate new private key → download JSON, upload to server, set path | ❌ Missing |
| `FIREBASE_ANDROID_CHANNEL_ID` | Must match channel registered in Flutter Android app (default: `velora_notifications`) | ❌ Missing |
| `google-services.json` | Firebase Console → Project Settings → Android app | ❌ Missing (Flutter app) |
| `GoogleService-Info.plist` | Firebase Console → Project Settings → iOS app | ❌ Missing (Flutter app) |
| Firebase Android App fingerprint (SHA-1 / SHA-256) | `keytool -list -v -keystore release.keystore` | ❌ Missing |

**Steps:**
1. Go to console.firebase.google.com → Create project
2. Add Android app (package name: e.g. `com.velora.app`) → download `google-services.json`
3. Add iOS app (bundle ID) → download `GoogleService-Info.plist`
4. Project Settings → Service Accounts → Generate new private key → save JSON to `/storage/app/firebase-credentials.json` on server
5. Set `FIREBASE_CREDENTIALS=/var/www/velora/storage/app/firebase-credentials.json`
6. Set `FIREBASE_PROJECT_ID=your-project-id`

---

### 2.2 Paymob

**Who provides it:** Paymob Dashboard (accept.paymob.com)

| Credential | Where to get it | Status |
|---|---|---|
| `PAYMOB_HMAC_SECRET` | Paymob Dashboard → Settings → Security → HMAC Secret | ❌ Missing |
| Paymob API Key | Dashboard → Settings → Account Info | ❌ Missing (needed for stub implementation) |
| Integration ID (card) | Dashboard → Developers → Payment Integrations | ❌ Missing (needed for stub implementation) |
| iFrame ID | Dashboard → Developers → iFrames | ❌ Missing (needed for stub implementation) |

> The webhook HMAC secret (`PAYMOB_HMAC_SECRET`) is currently the only Paymob credential wired in code. The remaining credentials are needed when the stub integration is completed.

---

### 2.3 Stripe

**Who provides it:** Stripe Dashboard (dashboard.stripe.com)

| Credential | Where to get it | Status |
|---|---|---|
| `STRIPE_WEBHOOK_SECRET` | Stripe Dashboard → Developers → Webhooks → Add endpoint → Signing secret | ❌ Missing |
| `STRIPE_WEBHOOK_TOLERANCE` | Default 300 seconds — configure if needed | ✅ Has default |
| Stripe Secret Key (`sk_live_...`) | Dashboard → Developers → API Keys | ❌ Missing (needed for stub implementation) |
| Stripe Publishable Key | Dashboard → Developers → API Keys | ❌ Missing (Flutter SDK) |

---

### 2.4 Fawry

**Who provides it:** Fawry merchant portal

| Credential | Where to get it | Status |
|---|---|---|
| `FAWRY_SECURITY_KEY` | Fawry merchant portal → Integration settings | ❌ Missing |
| Merchant Code | Fawry merchant portal | ❌ Missing (needed for stub) |

---

### 2.5 Laravel Reverb (Self-hosted WebSockets)

**Who provides it:** You generate these values yourself

| Credential | How to generate | Status |
|---|---|---|
| `REVERB_APP_ID` | Any unique string, e.g. `velora` | ❌ Missing |
| `REVERB_APP_KEY` | `php artisan reverb:install` or generate random 32-char string | ❌ Missing |
| `REVERB_APP_SECRET` | Random 32-char secret | ❌ Missing |
| `REVERB_HOST` | Your server domain, e.g. `ws.velora.app` | ❌ Missing |
| `REVERB_PORT` | `443` (production with TLS) | ❌ Missing |
| `REVERB_SCHEME` | `https` | ❌ Missing |

---

### 2.6 Pusher (if used instead of Reverb)

**Who provides it:** Pusher Dashboard (pusher.com)

| Credential | Where to get it | Status |
|---|---|---|
| `PUSHER_APP_ID` | Pusher Dashboard → App → Keys | ❌ Missing |
| `PUSHER_APP_KEY` | Pusher Dashboard → App → Keys | ❌ Missing |
| `PUSHER_APP_SECRET` | Pusher Dashboard → App → Keys | ❌ Missing |
| `PUSHER_APP_CLUSTER` | Pusher Dashboard → App → Keys (e.g. `mt1`) | ❌ Missing |

---

### 2.7 Email / SMTP

**Who provides it:** Chosen email provider

#### Option A — Mailgun

| Credential | Status |
|---|---|
| `MAIL_MAILER=smtp` | ❌ Missing |
| `MAIL_HOST=smtp.mailgun.org` | ❌ Missing |
| `MAIL_PORT=587` | ❌ Missing |
| `MAIL_USERNAME` (Mailgun SMTP login) | ❌ Missing |
| `MAIL_PASSWORD` (Mailgun SMTP password) | ❌ Missing |
| `MAIL_FROM_ADDRESS` | ❌ Missing |
| `MAIL_FROM_NAME` | ❌ Missing |

#### Option B — Postmark (wired in config)

| Credential | Status |
|---|---|
| `MAIL_MAILER=postmark` | ❌ Missing |
| `POSTMARK_API_KEY` | ❌ Missing |
| `MAIL_FROM_ADDRESS` | ❌ Missing |

#### Option C — Amazon SES

| Credential | Status |
|---|---|
| `MAIL_MAILER=ses` | ❌ Missing |
| `AWS_ACCESS_KEY_ID` | ❌ Missing |
| `AWS_SECRET_ACCESS_KEY` | ❌ Missing |
| `AWS_DEFAULT_REGION` | ❌ Missing |
| `MAIL_FROM_ADDRESS` (SES verified sender) | ❌ Missing |

---

### 2.8 MySQL / MariaDB

**Who provides it:** Your server / managed database provider

| Credential | Status |
|---|---|
| `DB_CONNECTION=mysql` | ❌ Missing (currently `sqlite`) |
| `DB_HOST` | ❌ Missing |
| `DB_PORT=3306` | ❌ Missing |
| `DB_DATABASE` | ❌ Missing |
| `DB_USERNAME` | ❌ Missing |
| `DB_PASSWORD` | ❌ Missing |

---

### 2.9 Redis

**Who provides it:** Your server (self-hosted) or managed service (Redis Cloud, Upstash, AWS ElastiCache)

| Credential | Status |
|---|---|
| `REDIS_HOST` | ❌ Missing |
| `REDIS_PORT=6379` | Has default |
| `REDIS_PASSWORD` | ❌ Missing (if auth enabled) |
| `REDIS_CLIENT=phpredis` | Has default |
| `CACHE_STORE=redis` | ❌ Must change from `database` |

---

### 2.10 Application Core

**Who provides it:** You generate / configure

| Credential | How to get it | Status |
|---|---|---|
| `APP_KEY` | `php artisan key:generate` | ❌ Must generate for production |
| `APP_ENV=production` | Manual | ❌ Missing |
| `APP_DEBUG=false` | Manual | ❌ Must set |
| `APP_URL` | Your production domain | ❌ Missing |
| `BROADCAST_CONNECTION=reverb` | Manual | ❌ Missing |
| `QUEUE_CONNECTION=database` | ✅ Default is correct for MVP |
| `FILESYSTEM_DISK=s3` (recommended) or `local` | Manual | ❌ Must configure |

---

### 2.11 AWS S3 (if used for file storage)

**Who provides it:** AWS Console (aws.amazon.com)

| Credential | Status |
|---|---|
| `AWS_ACCESS_KEY_ID` | ❌ Missing |
| `AWS_SECRET_ACCESS_KEY` | ❌ Missing |
| `AWS_DEFAULT_REGION` | ❌ Missing |
| `AWS_BUCKET` | ❌ Missing |

---

## 3. Environment Variables Audit

### 3.1 Variables currently used by application code

| Variable | Used In | Required | Default |
|---|---|---|---|
| `APP_NAME` | `config/app.php`, mail from name, cache prefix | Yes | `Laravel` — change to `Velora` |
| `APP_ENV` | `config/app.php` | Yes | `production` |
| `APP_DEBUG` | `config/app.php` | Yes | `false` in production |
| `APP_URL` | `config/app.php`, filesystem | Yes | None |
| `APP_KEY` | `config/app.php` — encryption | Yes | None |
| `DB_CONNECTION` | `config/database.php` | Yes | `sqlite` |
| `DB_HOST` | `config/database.php` | Yes | `127.0.0.1` |
| `DB_PORT` | `config/database.php` | Yes | `3306` |
| `DB_DATABASE` | `config/database.php` | Yes | None |
| `DB_USERNAME` | `config/database.php` | Yes | `root` |
| `DB_PASSWORD` | `config/database.php` | Yes | None |
| `BROADCAST_CONNECTION` | `config/broadcasting.php` | Yes | `null` — **must change** |
| `REVERB_APP_ID` | `config/broadcasting.php` | If using Reverb | None |
| `REVERB_APP_KEY` | `config/broadcasting.php` | If using Reverb | None |
| `REVERB_APP_SECRET` | `config/broadcasting.php` | If using Reverb | None |
| `REVERB_HOST` | `config/broadcasting.php` | If using Reverb | `127.0.0.1` |
| `REVERB_PORT` | `config/broadcasting.php` | If using Reverb | `8080` |
| `REVERB_SCHEME` | `config/broadcasting.php` | If using Reverb | `http` — change to `https` |
| `PUSHER_APP_KEY` | `config/broadcasting.php` | If using Pusher | None |
| `PUSHER_APP_SECRET` | `config/broadcasting.php` | If using Pusher | None |
| `PUSHER_APP_ID` | `config/broadcasting.php` | If using Pusher | None |
| `PUSHER_APP_CLUSTER` | `config/broadcasting.php` | If using Pusher | None |
| `QUEUE_CONNECTION` | `config/queue.php` | Yes | `database` ✅ |
| `CACHE_STORE` | `config/cache.php` | Yes | `database` — change to `redis` |
| `REDIS_HOST` | `config/database.php`, `config/cache.php` | If Redis used | `127.0.0.1` |
| `REDIS_PASSWORD` | `config/database.php` | If Redis auth | None |
| `REDIS_PORT` | `config/database.php` | If Redis used | `6379` |
| `MAIL_MAILER` | `config/mail.php` | Yes | `log` — **must change** |
| `MAIL_HOST` | `config/mail.php` | If SMTP | `127.0.0.1` |
| `MAIL_PORT` | `config/mail.php` | If SMTP | `2525` |
| `MAIL_USERNAME` | `config/mail.php` | If SMTP | None |
| `MAIL_PASSWORD` | `config/mail.php` | If SMTP | None |
| `MAIL_FROM_ADDRESS` | `config/mail.php` | Yes | `hello@example.com` — **change** |
| `MAIL_FROM_NAME` | `config/mail.php` | Yes | App name |
| `POSTMARK_API_KEY` | `config/services.php` | If Postmark | None |
| `RESEND_API_KEY` | `config/services.php` | If Resend | None |
| `FIREBASE_PROJECT_ID` | `config/firebase.php` → `FirebaseService` | Yes | None |
| `FIREBASE_CREDENTIALS` | `config/firebase.php` → `FirebaseService` | Yes | None |
| `FIREBASE_ANDROID_CHANNEL_ID` | `config/firebase.php` → `FirebaseService` | Yes | `velora_notifications` |
| `STRIPE_WEBHOOK_SECRET` | `config/services.php` → `WebhookVerificationService` | If Stripe | None |
| `STRIPE_WEBHOOK_TOLERANCE` | `config/services.php` | If Stripe | `300` |
| `PAYMOB_HMAC_SECRET` | `config/services.php` → `WebhookVerificationService` | If Paymob | None |
| `FAWRY_SECURITY_KEY` | `config/services.php` → `WebhookVerificationService` | If Fawry | None |
| `FILESYSTEM_DISK` | `config/filesystems.php` | Yes | `local` |
| `AWS_ACCESS_KEY_ID` | `config/filesystems.php`, `config/services.php` | If S3 | None |
| `AWS_SECRET_ACCESS_KEY` | `config/filesystems.php`, `config/services.php` | If S3 | None |
| `AWS_DEFAULT_REGION` | `config/filesystems.php`, `config/services.php` | If S3 | None |
| `AWS_BUCKET` | `config/filesystems.php` | If S3 | None |
| `LOG_CHANNEL` | `config/logging.php` | Yes | `stack` |
| `LOG_LEVEL` | `config/logging.php` | Yes | `debug` — change to `error` in prod |

### 3.2 Variables that MUST be added before production (not currently in any config)

| Variable | Purpose | Where to add |
|---|---|---|
| `TELESCOPE_ENABLED=false` | Disable debug panel in production | `.env` |
| `SANCTUM_STATEFUL_DOMAINS` | Sanctum cookie auth domains (if web clients use cookie auth) | `.env` |
| `SESSION_SECURE_COOKIE=true` | HTTPS-only session cookies | `.env` |

### 3.3 Variables in config but not used by current application code

| Variable | Status | Notes |
|---|---|---|
| `POSTMARK_MESSAGE_STREAM_ID` | Unused | Commented out in `config/mail.php` |
| `BEANSTALKD_*` | Unused | Queue driver not used |
| `SQS_*` | Unused | Queue driver not used |
| `DYNAMODB_*` | Unused | Cache driver not used |
| `PAPERTRAIL_URL/PORT` | Unused | Log driver not configured |
| `SLACK_BOT_USER_OAUTH_TOKEN` | Unused | Wired in services.php but no Slack notification class exists |
| `SLACK_BOT_USER_DEFAULT_CHANNEL` | Unused | Same |
| `LOG_SLACK_WEBHOOK_URL` | Unused | Log channel not active |

---

## 4. Mobile App Requirements

### 4.1 Android (Flutter)

| Requirement | Status | Notes |
|---|---|---|
| **Firebase project created** | ❌ Missing | Required before any FCM push works |
| **`google-services.json`** | ❌ Missing | Download from Firebase Console → Project Settings → Android app |
| **SHA-1 fingerprint registered** | ❌ Missing | Required for Firebase to validate APK signing |
| **SHA-256 fingerprint registered** | ❌ Missing | Required for App Links and Play Store |
| **Keystore / signing certificate** | ❌ Missing | Must create and keep safe — loss means inability to update app |
| **Firebase Android Channel ID** | ❌ Missing | Must match `FIREBASE_ANDROID_CHANNEL_ID` in `.env` (default: `velora_notifications`). Must be created in Flutter code via `flutter_local_notifications`. |
| **FCM click action `FLUTTER_NOTIFICATION_CLICK`** | ❌ Must configure | Already set in `FirebaseService` Android payload. Flutter must register this intent. |
| **Google Play Console account** | ❌ Missing | $25 one-time fee. Required for distribution. |
| **Play Store listing assets** | ❌ Missing | Screenshots, description, privacy policy URL |

**Commands to get fingerprints:**
```bash
# Debug
keytool -list -v -keystore ~/.android/debug.keystore -alias androiddebugkey -storepass android -keypass android

# Release
keytool -list -v -keystore release.keystore -alias release -storepass <password>
```

---

### 4.2 iOS (Flutter)

| Requirement | Status | Notes |
|---|---|---|
| **Apple Developer Account** | ❌ Missing | $99/year. Required for TestFlight and App Store. |
| **App ID / Bundle ID registered** | ❌ Missing | e.g. `com.velora.app` |
| **APNs Auth Key (`.p8` file)** | ❌ Missing | Apple Developer → Certificates, Identifiers & Profiles → Keys → Create `Apple Push Notifications service (APNs)` key |
| **APNs Key ID** | ❌ Missing | Shown when creating the key |
| **Apple Team ID** | ❌ Missing | Visible in developer.apple.com → Membership |
| **`GoogleService-Info.plist`** | ❌ Missing | Download from Firebase Console → Project Settings → iOS app |
| **Push Notifications capability** | ❌ Missing | Enable in Xcode → Signing & Capabilities → Push Notifications |
| **Provisioning profile** | ❌ Missing | Must include push notification entitlement |
| **App Store Connect listing** | ❌ Missing | Required for production distribution |

**How APNs connects to Firebase:** Upload the `.p8` key to Firebase Console → Project Settings → Cloud Messaging → APNs Authentication Key. Firebase then relays iOS pushes via APNs.

---

## 5. Frontend Requirements

### 5.1 Angular Web Client

| Requirement | Status | Notes |
|---|---|---|
| **Laravel Echo** | ❌ Install | `npm install laravel-echo pusher-js` |
| **Pusher JS SDK** | ❌ Install | Required even when using Reverb (Echo's Reverb driver uses the Pusher protocol) |
| **`BROADCAST_CONNECTION`** | ❌ Not set | Must be `reverb` or `pusher` |
| **Sanctum CSRF cookie** | ❌ Configure | Angular must call `GET /sanctum/csrf-cookie` before login if using cookie auth. For token auth, set `Authorization: Bearer {token}` on every request. |
| **Broadcasting auth endpoint** | ✅ Wired | `POST /broadcasting/auth` — already registered via `bootstrap/app.php` |
| **Pusher App Key** | ❌ Missing | Required by Laravel Echo to connect to Reverb/Pusher |
| **Reverb host/port** | ❌ Missing | Required if using self-hosted Reverb |
| **Firebase Web SDK** | ❌ Install | `npm install firebase` — needed if Angular also displays push notification prompts |
| **Firebase Web App Config** | ❌ Missing | `apiKey`, `authDomain`, `projectId`, `messagingSenderId`, `appId` |
| **VAPID Web Push Key** | ❌ Missing | Firebase Console → Project Settings → Cloud Messaging → Web Push certificates → Generate key pair |

---

### 5.2 Flutter Web Push (if applicable)

If the Flutter app targets web in addition to Android/iOS:

| Requirement | Status |
|---|---|
| Firebase Web App added to project | ❌ Missing |
| VAPID key configured | ❌ Missing |
| Service worker (`firebase-messaging-sw.js`) | ❌ Missing |

---

## 6. Server Requirements

### 6.1 Minimum Server Specs

| Resource | Minimum | Recommended |
|---|---|---|
| CPU | 2 vCPU | 4 vCPU |
| RAM | 2 GB | 4 GB |
| Disk | 20 GB SSD | 50 GB SSD |
| OS | Ubuntu 22.04 LTS | Ubuntu 24.04 LTS |

---

### 6.2 Required PHP Extensions

```bash
# Check what's installed
php -m

# Required extensions
php-fpm
php-mbstring
php-xml
php-curl
php-zip
php-bcmath
php-intl
php-redis        # For Redis cache
php-mysql        # For MySQL
php-gd           # For QR code image generation
php-openssl      # Required by FirebaseService JWT signing (openssl_sign)
```

---

### 6.3 Nginx Configuration

```nginx
server {
    listen 80;
    server_name api.velora.app;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name api.velora.app;

    ssl_certificate     /etc/letsencrypt/live/api.velora.app/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api.velora.app/privkey.pem;

    root /var/www/velora/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}

# Reverb WebSocket proxy
server {
    listen 443 ssl http2;
    server_name ws.velora.app;

    ssl_certificate     /etc/letsencrypt/live/ws.velora.app/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/ws.velora.app/privkey.pem;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";
        proxy_set_header Host $host;
    }
}
```

---

### 6.4 Supervisor Configuration

Supervisor manages the queue worker and Reverb server so they restart automatically.

```ini
# /etc/supervisor/conf.d/velora-worker.conf
[program:velora-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/velora/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --queue=default,notifications
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/supervisor/velora-worker.log
stopwaitsecs=3600

# /etc/supervisor/conf.d/velora-reverb.conf
[program:velora-reverb]
process_name=%(program_name)s
command=php /var/www/velora/artisan reverb:start --host=0.0.0.0 --port=8080
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/supervisor/velora-reverb.log
```

```bash
# Apply
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start all
```

---

### 6.5 Scheduler (Cron)

Three scheduled commands run via `routes/console.php`:

```
# /etc/cron.d/velora
* * * * * www-data cd /var/www/velora && php artisan schedule:run >> /dev/null 2>&1
```

**What runs:**

| Command | Schedule | Purpose |
|---|---|---|
| `reservations:expire` | Every 15 minutes | Expire pending reservations past their slot |
| `reservations:reminders --minutes=60` | Every 30 minutes | Send 1-hour advance push + email reminders |
| `reservations:mark-no-show` | Every 15 minutes | Auto-mark confirmed reservations as no-show |

---

### 6.6 SSL Certificate (Let's Encrypt)

```bash
# Install Certbot
sudo apt install certbot python3-certbot-nginx

# Issue certificate for API and WebSocket domains
sudo certbot --nginx -d api.velora.app -d ws.velora.app

# Auto-renewal (add to crontab)
0 0 * * * certbot renew --quiet
```

---

### 6.7 Storage Link and Permissions

```bash
cd /var/www/velora

# Create symbolic link for public storage
php artisan storage:link

# Set correct ownership
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

---

### 6.8 First-Deploy Commands

```bash
cd /var/www/velora

# 1. Install production dependencies
composer install --no-dev --optimize-autoloader

# 2. Configure environment
cp .env.example .env
# Edit .env with all production values
php artisan key:generate

# 3. Run migrations
php artisan migrate --force

# 4. Seed roles and plans (if seeders exist)
php artisan db:seed --force

# 5. Cache config and routes for performance
php artisan config:cache
php artisan route:cache
php artisan event:cache
php artisan view:cache

# 6. Storage link
php artisan storage:link

# 7. Start queue workers and Reverb
sudo supervisorctl restart all
```

---

## 7. Deployment Blocking Issues

### CRITICAL — Will prevent the app from functioning at all

| # | Issue | File / Location |
|---|---|---|
| C-1 | **No production database configured** — `DB_CONNECTION=sqlite` in production means all data is lost on deploy | `config/database.php` |
| C-2 | **No broadcast connection set** — `BROADCAST_CONNECTION=null` means ALL realtime events (order status, reservations, waiting list, table changes) are silently discarded. Customers will never see live updates. | `config/broadcasting.php` |
| C-3 | **Email is set to `log` driver** — All transactional emails (reservation confirmations, payment receipts, waiting list notifications) go to the log file and are never delivered | `config/mail.php` |
| C-4 | **Firebase credentials not configured** — `FIREBASE_CREDENTIALS` is not set, `FIREBASE_PROJECT_ID` is not set. Every FCM push notification silently fails with a `Log::warning`. Customers receive no mobile alerts. | `app/Services/FirebaseService.php` |
| C-5 | **`APP_DEBUG=true` leaks stack traces** — In production this exposes internal PHP paths, query strings, and environment values to any HTTP client that triggers an exception | `config/app.php` |
| C-6 | **`APP_KEY` not generated for production** — Without a unique production key, all encrypted data (sessions, cookies, encrypted model fields) is compromised | `config/app.php` |

---

### HIGH — Significant feature breakage

| # | Issue | File / Location |
|---|---|---|
| H-1 | **3 payment gateways (Paymob, Stripe, Fawry) are stubs** — Any customer who selects a gateway other than Cash receives a payment record with `null` credentials. No error is returned. | `app/Services/PaymentService.php:123–141` |
| H-2 | **No queue worker running** — All notifications (FCM, mail, database) and all broadcast events are queued. Without a worker, no notification is ever delivered and no event is ever broadcast. | `config/queue.php` |
| H-3 | **No cron scheduler configured** — Reservations will never auto-expire, reminder notifications will never send, no-show marking will never run | `routes/console.php` |
| H-4 | **Telescope enabled in production** — Debug panel exposes all database queries, HTTP payloads, user data, and internal job details to anyone who can access `/telescope` | `require-dev: laravel/telescope` |

---

### MEDIUM — Degraded experience

| # | Issue | Notes |
|---|---|---|
| M-1 | **No Redis** — Firebase OAuth2 tokens are cached in the database. Under load, each notification batch that misses the cache triggers an OAuth2 HTTP round-trip to Google before sending. | |
| M-2 | **No S3 / object storage** — Restaurant images and QR codes stored on local disk. Files are lost on redeploy or server replacement. | |
| M-3 | **`LOG_LEVEL=debug`** — Logs all SQL queries and HTTP requests in production. Log files will fill disk rapidly. | |
| M-4 | **No `storage:link` created** — Public uploads will return 404 until this is run | |

---

### LOW — Polish / operational

| # | Issue |
|---|---|
| L-1 | `ExampleTest` will always fail (pre-existing — `GET /` on API-only app) |
| L-2 | No health-check endpoint beyond `/up` (already exists) |
| L-3 | Slack log channel configured in `config/logging.php` but `SLACK_BOT_USER_OAUTH_TOKEN` will never be set |

---

## 8. What Ahmed Must Do Before Going Live

```
FIREBASE
[ ] Create a Firebase project at console.firebase.google.com
[ ] Add an Android app (get package name from Flutter team)
[ ] Add an iOS app (get bundle ID from Flutter team)
[ ] Register Android SHA-1 and SHA-256 fingerprints in Firebase
[ ] Download google-services.json → give to Flutter team
[ ] Download GoogleService-Info.plist → give to Flutter team
[ ] Go to Project Settings → Service Accounts → Generate new private key
[ ] Upload the downloaded JSON file to your server at e.g. /var/www/velora/storage/app/firebase-credentials.json
[ ] Set FIREBASE_PROJECT_ID=<your-project-id> in .env
[ ] Set FIREBASE_CREDENTIALS=/var/www/velora/storage/app/firebase-credentials.json in .env
[ ] Set FIREBASE_ANDROID_CHANNEL_ID=velora_notifications in .env
[ ] Go to Firebase → Cloud Messaging → Upload APNs Auth Key (.p8) for iOS

APPLE DEVELOPER (for iOS push)
[ ] Enroll at developer.apple.com ($99/year)
[ ] Register your App ID (Bundle ID)
[ ] Create an APNs Auth Key (Keys section) — download the .p8 file
[ ] Note the Key ID and Team ID
[ ] Upload the .p8 key to Firebase Console → Project Settings → Cloud Messaging

GOOGLE PLAY (for Android distribution)
[ ] Create a Google Play Console account ($25 one-time)
[ ] Create a new app in Play Console
[ ] Fill in store listing (description, screenshots, privacy policy URL)

PAYMENT GATEWAYS
[ ] Create a Paymob merchant account at accept.paymob.com
[ ] Get PAYMOB_HMAC_SECRET from Paymob Dashboard → Settings → Security
[ ] Set PAYMOB_HMAC_SECRET in .env
[ ] (When implementing Paymob stub) Get API Key, Integration ID, iFrame ID from Paymob
[ ] If offering Stripe: create account at stripe.com, get webhook signing secret, set STRIPE_WEBHOOK_SECRET
[ ] If offering Fawry: get merchant credentials, set FAWRY_SECURITY_KEY

REALTIME BROADCASTING (choose one)
Option A — Laravel Reverb (self-hosted, free):
[ ] Generate Reverb credentials: php artisan reverb:install
[ ] Set REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET in .env
[ ] Set REVERB_HOST=ws.yourdomain.com, REVERB_PORT=443, REVERB_SCHEME=https
[ ] Set BROADCAST_CONNECTION=reverb in .env
[ ] Configure Nginx to proxy wss:// to port 8080
[ ] Set up Supervisor to run: php artisan reverb:start

Option B — Pusher (hosted, paid):
[ ] Create account at pusher.com
[ ] Create a Channels app
[ ] Set PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_ID, PUSHER_APP_CLUSTER
[ ] Set BROADCAST_CONNECTION=pusher
[ ] Run: composer require pusher/pusher-php-server

EMAIL
[ ] Choose a provider: Mailgun / Postmark / Resend / Amazon SES
[ ] Create account and verify your sending domain
[ ] Get SMTP credentials or API key
[ ] Set MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD
[ ] Set MAIL_FROM_ADDRESS=noreply@velora.app
[ ] Set MAIL_FROM_NAME=Velora

DATABASE
[ ] Provision a MySQL 8.0+ server (or managed: Amazon RDS, PlanetScale, DigitalOcean Managed DB)
[ ] Create database and user
[ ] Set DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env

REDIS
[ ] Install Redis on server: sudo apt install redis-server
  OR use managed Redis: Redis Cloud / Upstash / AWS ElastiCache
[ ] Set REDIS_HOST, REDIS_PORT, REDIS_PASSWORD in .env
[ ] Set CACHE_STORE=redis in .env

SERVER SETUP
[ ] Provision Ubuntu 22.04+ server
[ ] Install Nginx, PHP 8.2-FPM, all required PHP extensions (curl, mbstring, xml, zip, bcmath, intl, redis, mysql, gd, openssl)
[ ] Install Composer
[ ] Clone repo and run: composer install --no-dev --optimize-autoloader
[ ] Copy .env.example to .env and fill in ALL values above
[ ] Run: php artisan key:generate
[ ] Run: php artisan migrate --force
[ ] Run: php artisan storage:link
[ ] Run: php artisan config:cache && php artisan route:cache && php artisan event:cache
[ ] Install and configure Supervisor (for queue worker + Reverb)
[ ] Set up cron: * * * * * cd /var/www/velora && php artisan schedule:run
[ ] Issue SSL certificate: sudo certbot --nginx -d api.velora.app -d ws.velora.app
[ ] Set APP_DEBUG=false, APP_ENV=production in .env
[ ] Set TELESCOPE_ENABLED=false in .env
[ ] Set LOG_LEVEL=error in .env

ANGULAR FRONTEND
[ ] Give Angular team: PUSHER_APP_KEY (or REVERB_APP_KEY + REVERB_HOST)
[ ] Give Angular team: API base URL
[ ] Give Angular team: Firebase Web App config (from Firebase Console → Project Settings → Web app)
[ ] Get VAPID key from Firebase Console → Cloud Messaging → Web Push certificates

FLUTTER MOBILE
[ ] Give Flutter team: google-services.json (Android)
[ ] Give Flutter team: GoogleService-Info.plist (iOS)
[ ] Give Flutter team: PUSHER_APP_KEY (or Reverb credentials)
[ ] Give Flutter team: API base URL
[ ] Confirm velora_notifications Android channel ID matches Flutter local_notifications setup
```

---

## Appendix — Service Dependency Map

```
Production Launch
├── CRITICAL PATH (must all be ready)
│   ├── MySQL database
│   ├── APP_KEY generated
│   ├── APP_DEBUG=false
│   ├── SMTP provider (email delivery)
│   ├── Firebase project + service account JSON (push notifications)
│   ├── Reverb OR Pusher (realtime broadcasting)
│   ├── Supervisor (queue workers + Reverb)
│   └── Cron scheduler
│
├── PAYMENT (at least one gateway required)
│   ├── Paymob (primary — stub must be implemented first)
│   ├── Stripe (optional)
│   └── Fawry (optional)
│
├── MOBILE APPS (required for mobile launch)
│   ├── Firebase Android + iOS apps
│   ├── Apple Developer account + APNs key
│   └── Google Play Console account
│
└── PERFORMANCE (recommended before load)
    ├── Redis (caching + queue upgrade)
    └── AWS S3 (file storage)
```
