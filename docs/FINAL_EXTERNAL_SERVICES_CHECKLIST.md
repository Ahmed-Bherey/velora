# Velora — Final External Services Checklist

**Generated:** 2026-06-14  
**Purpose:** Single source of truth for every external service required before launch.

---

## Services Overview

| # | Service | Category | MVP? | Production? | Status |
|---|---|---|---|---|---|
| 1 | Firebase FCM | Push Notifications | ✅ Yes | ✅ Yes | ✅ Implemented (HTTP v1 API) |
| 2 | Paymob | Payment Gateway | ✅ Yes | ✅ Yes | ✅ **Now implemented** |
| 3 | Stripe | Payment Gateway | ❌ No | Conditional | 🔴 Stub — not implemented |
| 4 | Fawry | Payment Gateway | ❌ No | Conditional | 🔴 Stub — not implemented |
| 5 | Laravel Reverb | Realtime WebSockets | ✅ Yes | ✅ Yes | ⚠️ Package installed, not deployed |
| 6 | Pusher | Realtime WebSockets | If not Reverb | If not Reverb | ⚠️ Config wired, SDK not installed |
| 7 | SMTP Provider | Transactional Email | ✅ Yes | ✅ Yes | 🔴 Set to `log` driver — never sends |
| 8 | MySQL | Primary Database | ✅ Yes | ✅ Yes | ⚠️ Config wired, using SQLite in dev |
| 9 | Redis | Cache / Queue | ✅ Yes | ✅ Yes | ⚠️ Config wired, not installed on server |
| 10 | AWS S3 | File Storage | ❌ No | ✅ Yes | 🔴 Config wired, no uploads wired in code |
| 11 | Apple Developer | iOS Distribution + APNs | ✅ Yes | ✅ Yes | 🔴 Not started |
| 12 | Google Play Console | Android Distribution | ✅ Yes | ✅ Yes | 🔴 Not started |
| 13 | SSL Certificate | HTTPS / WSS | ✅ Yes | ✅ Yes | 🔴 Not configured |
| 14 | Domain & DNS | App reachability | ✅ Yes | ✅ Yes | 🔴 Not configured |

---

## 1. Firebase FCM

**Purpose:** Send push notifications to Android and iOS devices for all business events — reservation lifecycle, order status changes, payment confirmations, waiting list promotions.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** — 7 notification classes route exclusively through the `firebase` channel |
| Required for production | **Yes** |
| Current status | ✅ Fully implemented — `FirebaseService` uses FCM HTTP v1 API with OAuth2 JWT, token caching, and invalid-token auto-pruning |
| Dashboard URL | https://console.firebase.google.com |
| Estimated setup time | 2–3 hours |

**Credentials Ahmed must provide:**

| Credential | How to get it |
|---|---|
| `FIREBASE_PROJECT_ID` | Firebase Console → Project Settings → General → Project ID |
| `FIREBASE_CREDENTIALS` (path to JSON) | Firebase Console → Project Settings → Service Accounts → Generate new private key → upload JSON file to server → set path in `.env` |
| `FIREBASE_ANDROID_CHANNEL_ID` | Must match the channel ID registered in the Flutter app (default: `velora_notifications`) |
| `google-services.json` | Firebase Console → Project Settings → Android app — hand to Flutter team |
| `GoogleService-Info.plist` | Firebase Console → Project Settings → iOS app — hand to Flutter team |
| Android SHA-1 fingerprint | `keytool -list -v -keystore release.keystore` → register in Firebase Console |
| Android SHA-256 fingerprint | Same keytool command above → register in Firebase Console |
| APNs Auth Key (`.p8`) | Apple Developer Console → Keys → Create APNs key → upload to Firebase Console → Cloud Messaging |

---

## 2. Paymob

**Purpose:** Primary Egyptian payment gateway for card payments. Required for any online payment in Egypt.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** — the only functional alternative is Cash |
| Required for production | **Yes** |
| Current status | ✅ **Fully implemented** — 3-step API flow (auth → order → payment key), webhook HMAC-SHA512 verified, iframe URL returned to frontend |
| Dashboard URL | https://accept.paymob.com |
| Estimated setup time | 4–8 hours (account approval may take 1–3 business days) |

**Credentials Ahmed must provide:**

| Credential | Where to find it | Env variable |
|---|---|---|
| API Key | Paymob Dashboard → Settings → Account Info → API Key | `PAYMOB_API_KEY` |
| Card Integration ID | Dashboard → Developers → Payment Integrations → Card payment integration | `PAYMOB_INTEGRATION_ID` |
| iFrame ID | Dashboard → Developers → iFrames → Your card iframe | `PAYMOB_IFRAME_ID` |
| HMAC Secret | Dashboard → Settings → Security → HMAC Secret | `PAYMOB_HMAC_SECRET` |

**Note on sandbox vs production:**  
Paymob provides a sandbox environment at the same URL. Use sandbox credentials for testing, then replace with live credentials. The base URL `https://accept.paymob.com` is the same for both — sandbox vs live is determined by which API key you use.

---

## 3. Stripe

**Purpose:** International credit/debit card payments for non-Egyptian markets.

| Field | Detail |
|---|---|
| Required for MVP | **No** — can launch Egypt-only with Paymob + Cash |
| Required for production | Conditional — only if accepting international cards |
| Current status | 🔴 Stub — returns `null` credentials. Webhook HMAC-SHA256 verification is fully implemented. |
| Dashboard URL | https://dashboard.stripe.com |
| Estimated setup time | 2–3 days after Paymob is working |

**Credentials Ahmed must provide (when implementing):**

| Credential | Env variable |
|---|---|
| Secret Key (`sk_live_...`) | `STRIPE_SECRET_KEY` |
| Webhook Signing Secret | `STRIPE_WEBHOOK_SECRET` |

---

## 4. Fawry

**Purpose:** Egyptian alternative payment gateway — allows customers to pay cash at Fawry retail points.

| Field | Detail |
|---|---|
| Required for MVP | **No** |
| Required for production | Conditional — depends on target demographic |
| Current status | 🔴 Stub — returns `null` credentials. Webhook SHA-256 verification is fully implemented. |
| Dashboard URL | https://developer.fawrystaging.com (staging) / Fawry merchant portal |
| Estimated setup time | 2–3 days |

**Credentials Ahmed must provide (when implementing):**

| Credential | Env variable |
|---|---|
| Merchant Code | `FAWRY_MERCHANT_CODE` |
| Security Key | `FAWRY_SECURITY_KEY` |

---

## 5. Laravel Reverb (Self-hosted WebSockets)

**Purpose:** Delivers realtime events to Angular and Flutter clients — order status updates, reservation confirmations, table availability, waiting list position updates.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** — without broadcasting, all 14 broadcast events are dropped silently |
| Required for production | **Yes** (or use Pusher as alternative) |
| Current status | ⚠️ Package installed (`laravel/reverb ^1.0`). Config wired. Server process not deployed. `BROADCAST_CONNECTION=null` — no events broadcast. |
| Dashboard URL | N/A — self-hosted |
| Estimated setup time | 4–8 hours |

**Credentials Ahmed must provide:**

| Credential | How to generate | Env variable |
|---|---|---|
| App ID | Any unique string e.g. `velora` or `php artisan reverb:install` | `REVERB_APP_ID` |
| App Key | Random 32-char alphanumeric string | `REVERB_APP_KEY` |
| App Secret | Random 32-char secret | `REVERB_APP_SECRET` |
| Host | Your WebSocket domain e.g. `ws.velora.app` | `REVERB_HOST` |
| Port | `443` in production (Nginx proxy → port 8080) | `REVERB_PORT` |
| Scheme | `https` | `REVERB_SCHEME` |

Also: set `BROADCAST_CONNECTION=reverb` in `.env`.

---

## 6. Pusher (Alternative to Reverb)

**Purpose:** Hosted WebSocket alternative — eliminates need to manage the Reverb server process.

| Field | Detail |
|---|---|
| Required for MVP | Only if NOT using Reverb |
| Required for production | Only if NOT using Reverb |
| Current status | ⚠️ Config wired in `config/broadcasting.php`. Pusher PHP SDK not in `composer.json` — must `composer require pusher/pusher-php-server` if chosen. |
| Dashboard URL | https://pusher.com/channels |
| Estimated setup time | 1–2 hours |

**Credentials Ahmed must provide (if using Pusher instead of Reverb):**

| Credential | Env variable |
|---|---|
| App ID | `PUSHER_APP_ID` |
| App Key | `PUSHER_APP_KEY` |
| App Secret | `PUSHER_APP_SECRET` |
| Cluster (e.g. `mt1`, `eu`) | `PUSHER_APP_CLUSTER` |

---

## 7. SMTP / Transactional Email Provider

**Purpose:** All 7 notification classes send transactional emails — reservation confirmations, payment receipts, reminders, waiting list promotions.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** |
| Required for production | **Yes** |
| Current status | 🔴 `MAIL_MAILER=log` — all emails go to the log file and are never actually delivered |
| Dashboard URL | Depends on chosen provider (see options below) |
| Estimated setup time | 1–2 hours |

**Choose one provider:**

| Provider | Dashboard | Free tier |
|---|---|---|
| Mailgun | https://mailgun.com | 100 emails/day |
| Postmark | https://postmarkapp.com | 100 emails/month |
| Resend | https://resend.com | 3,000 emails/month |
| Amazon SES | https://aws.amazon.com/ses | $0.10/1000 emails |
| SendGrid | https://sendgrid.com | 100 emails/day |

**Credentials Ahmed must provide:**

| Credential | Env variable |
|---|---|
| Mailer type (e.g. `smtp`, `postmark`, `resend`) | `MAIL_MAILER` |
| SMTP host | `MAIL_HOST` |
| SMTP port (usually 587) | `MAIL_PORT` |
| SMTP username | `MAIL_USERNAME` |
| SMTP password | `MAIL_PASSWORD` |
| Sender address (must be verified domain) | `MAIL_FROM_ADDRESS` |
| Sender name | `MAIL_FROM_NAME` |

---

## 8. MySQL / MariaDB

**Purpose:** Primary relational database — all application data, queue jobs, cache (if not using Redis), Sanctum tokens.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** |
| Required for production | **Yes** |
| Current status | ⚠️ Config wired for MySQL. Dev environment uses SQLite. A migration (`add_no_show_to_reservations_status_enum`) uses MySQL-specific `ALTER TABLE` syntax — confirms MySQL is the intended production DB. |
| Dashboard URL | Your hosting panel (cPanel, AWS RDS console, DigitalOcean Managed DB, etc.) |
| Estimated setup time | 2–4 hours |

**Credentials Ahmed must provide:**

| Credential | Env variable |
|---|---|
| Host | `DB_HOST` |
| Port (default 3306) | `DB_PORT` |
| Database name | `DB_DATABASE` |
| Username | `DB_USERNAME` |
| Password | `DB_PASSWORD` |

Also: set `DB_CONNECTION=mysql`.

---

## 9. Redis

**Purpose:**  
- Cache: Firebase OAuth2 access token (`firebase_v1_access_token`) — prevents re-fetching from Google before every notification send.  
- Queue (optional upgrade from database queue driver for higher throughput).

| Field | Detail |
|---|---|
| Required for MVP | **Yes** — Firebase token caching requires a persistent, fast cache. `CACHE_STORE=database` works but adds DB load on every notification batch. |
| Required for production | **Yes** |
| Current status | ⚠️ Config wired. Not installed on server. `CACHE_STORE=database` is the current default. |
| Dashboard URL | Self-hosted: N/A. Managed: https://redis.com / https://upstash.com / https://aws.amazon.com/elasticache |
| Estimated setup time | 1–2 hours |

**Credentials Ahmed must provide:**

| Credential | Env variable |
|---|---|
| Host | `REDIS_HOST` |
| Port (default 6379) | `REDIS_PORT` |
| Password (if auth enabled) | `REDIS_PASSWORD` |

Also: set `CACHE_STORE=redis`.

Self-hosted install: `sudo apt install redis-server && sudo systemctl enable redis-server`

---

## 10. AWS S3 (or S3-compatible storage)

**Purpose:** Persistent file storage for restaurant images, menu item photos, QR codes. Local disk storage is unsuitable for cloud/multi-server deployments.

| Field | Detail |
|---|---|
| Required for MVP | Conditional — single-server MVP can use local disk temporarily |
| Required for production | **Yes** |
| Current status | 🔴 Config wired in `config/filesystems.php`. `FILESYSTEM_DISK=local`. No `Storage::disk('s3')->put()` calls exist in code yet — no uploads are currently wired. |
| Dashboard URL | https://aws.amazon.com/s3 (or S3-compatible: https://www.digitalocean.com/products/spaces, https://www.cloudflare.com/products/r2/) |
| Estimated setup time | 2–4 hours |

**Credentials Ahmed must provide:**

| Credential | Env variable |
|---|---|
| AWS Access Key ID | `AWS_ACCESS_KEY_ID` |
| AWS Secret Access Key | `AWS_SECRET_ACCESS_KEY` |
| Region (e.g. `me-south-1` for Bahrain) | `AWS_DEFAULT_REGION` |
| Bucket name | `AWS_BUCKET` |

Also: set `FILESYSTEM_DISK=s3` and run `composer require league/flysystem-aws-s3-v3`.

---

## 11. Apple Developer Account

**Purpose:** Required for iOS app distribution via App Store and TestFlight, and for APNs (iOS push notifications through Firebase).

| Field | Detail |
|---|---|
| Required for MVP | **Yes** (if iOS app is part of MVP) |
| Required for production | **Yes** |
| Current status | 🔴 Not started — external to this codebase |
| Dashboard URL | https://developer.apple.com |
| Estimated setup time | 1–7 days (enrollment review can take 1–2 business days; account costs $99/year) |

**What Ahmed must create / obtain:**

| Item | Where |
|---|---|
| Apple Developer account enrollment | developer.apple.com → Enroll ($99/year) |
| App ID with Bundle ID registered | developer.apple.com → Certificates, Identifiers & Profiles → Identifiers |
| APNs Auth Key (`.p8` file) | developer.apple.com → Keys → + → Apple Push Notifications service |
| APNs Key ID | Shown when creating the key above |
| Apple Team ID | developer.apple.com → Membership |
| Upload `.p8` to Firebase | Firebase Console → Project Settings → Cloud Messaging → APNs Authentication Key |
| App Store Connect listing created | https://appstoreconnect.apple.com |
| Provisioning profile with Push Notifications capability | Xcode → Signing & Capabilities |

---

## 12. Google Play Console

**Purpose:** Required for Android app distribution.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** (if Android app is part of MVP) |
| Required for production | **Yes** |
| Current status | 🔴 Not started — external to this codebase |
| Dashboard URL | https://play.google.com/console |
| Estimated setup time | 1–3 days (account approval, store listing, first release review) |

**What Ahmed must create / obtain:**

| Item | Notes |
|---|---|
| Google Play Console account | One-time $25 fee |
| Release keystore created | `keytool -genkey -v -keystore release.keystore -alias release -keyalg RSA -keysize 2048 -validity 10000` — **keep this file safe; loss means inability to update the app** |
| SHA-1 and SHA-256 fingerprints | `keytool -list -v -keystore release.keystore` → register both in Firebase Console |
| App listing (description, screenshots, privacy policy URL) | Required for Play Store submission |
| Privacy policy URL | Must be publicly accessible; required for both Play Store and App Store |

---

## 13. SSL Certificate

**Purpose:** HTTPS is mandatory for Laravel Sanctum auth cookies, FCM webhook delivery, and WebSocket secure connections (WSS). Without SSL, Paymob iframe will fail (mixed content), FCM will not deliver webhooks, and browsers will block the Angular app.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** |
| Required for production | **Yes** |
| Current status | 🔴 Not configured |
| Dashboard URL | https://letsencrypt.org (free) or your registrar/CDN |
| Estimated setup time | 30 minutes (Let's Encrypt) |

**What Ahmed must do:**

```bash
# Install Certbot
sudo apt install certbot python3-certbot-nginx

# Issue certificate (replace with your actual domains)
sudo certbot --nginx -d api.velora.app -d ws.velora.app

# Auto-renewal cron
echo "0 0 * * * certbot renew --quiet" | sudo crontab -
```

---

## 14. Domain & DNS

**Purpose:** Public-facing hostname for the API server and WebSocket server.

| Field | Detail |
|---|---|
| Required for MVP | **Yes** |
| Required for production | **Yes** |
| Current status | 🔴 `APP_URL` is unset / set to `http://localhost` |
| Dashboard URL | Your domain registrar (Namecheap, GoDaddy, Cloudflare, etc.) |
| Estimated setup time | 15–30 minutes (DNS propagation: up to 24 hours) |

**DNS records Ahmed must configure:**

| Type | Name | Value | Purpose |
|---|---|---|---|
| A | `api.velora.app` | Server IP | Laravel API |
| A | `ws.velora.app` | Server IP | Laravel Reverb WebSocket |
| A | `velora.app` | Server IP or CDN | Main domain |

Also: set `APP_URL=https://api.velora.app` in `.env`.

---

## Ahmed Action Items

> Everything in this section must be created, obtained, or configured by Ahmed before the app can go live. Items are ordered by dependency — complete top ones first.

### Step 1 — Domain & DNS (blocks everything else)
- [ ] Purchase / configure domain `velora.app` (or equivalent) at your registrar
- [ ] Add A record: `api.velora.app` → your server IP
- [ ] Add A record: `ws.velora.app` → your server IP
- [ ] Set `APP_URL=https://api.velora.app` in `.env`

### Step 2 — SSL Certificate (blocks HTTPS, Paymob iframe, FCM webhooks)
- [ ] SSH into server and run: `sudo certbot --nginx -d api.velora.app -d ws.velora.app`
- [ ] Add auto-renewal cron

### Step 3 — MySQL Database (blocks all data storage)
- [ ] Provision MySQL 8.0+ database (server, RDS, DigitalOcean Managed DB, etc.)
- [ ] Create database and user
- [ ] Set in `.env`: `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- [ ] Run: `php artisan migrate --force`

### Step 4 — Firebase (blocks all push notifications)
- [ ] Create Firebase project at console.firebase.google.com
- [ ] Add Android app → enter Flutter package name → download `google-services.json` → give to Flutter team
- [ ] Add iOS app → enter bundle ID → download `GoogleService-Info.plist` → give to Flutter team
- [ ] Register Android release SHA-1 and SHA-256 fingerprints in Firebase Console
- [ ] Generate service account JSON: Project Settings → Service Accounts → Generate new private key
- [ ] Upload service account JSON to server at `/var/www/velora/storage/app/firebase-credentials.json`
- [ ] Set in `.env`: `FIREBASE_PROJECT_ID=<your-project-id>`
- [ ] Set in `.env`: `FIREBASE_CREDENTIALS=/var/www/velora/storage/app/firebase-credentials.json`
- [ ] Set in `.env`: `FIREBASE_ANDROID_CHANNEL_ID=velora_notifications`

### Step 5 — Paymob (blocks all card payments)
- [ ] Register at accept.paymob.com and get merchant account approved
- [ ] Go to Settings → Account Info → copy **API Key** → set `PAYMOB_API_KEY=...` in `.env`
- [ ] Go to Developers → Payment Integrations → find card integration → copy **Integration ID** → set `PAYMOB_INTEGRATION_ID=...` in `.env`
- [ ] Go to Developers → iFrames → find your iframe → copy **iFrame ID** → set `PAYMOB_IFRAME_ID=...` in `.env`
- [ ] Go to Settings → Security → copy **HMAC Secret** → set `PAYMOB_HMAC_SECRET=...` in `.env`
- [ ] Register your webhook URL in Paymob Dashboard → Developers → Webhooks: `https://api.velora.app/api/v1/payments/webhook` with header `X-Gateway: paymob`
- [ ] Test using Paymob sandbox cards (4000000000000002 / any CVV / any future date)

### Step 6 — Email Provider (blocks all transactional emails)
- [ ] Create account with chosen email provider (Mailgun / Postmark / Resend / SES / SendGrid)
- [ ] Verify your sending domain (DNS TXT/CNAME records required)
- [ ] Get SMTP credentials or API key
- [ ] Set in `.env`: `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`
- [ ] Set in `.env`: `MAIL_FROM_ADDRESS=noreply@velora.app`
- [ ] Set in `.env`: `MAIL_FROM_NAME=Velora`

### Step 7 — Redis (blocks efficient Firebase token caching)
- [ ] Install Redis on server: `sudo apt install redis-server && sudo systemctl enable redis-server`
- [ ] Set in `.env`: `REDIS_HOST=127.0.0.1`, `REDIS_PORT=6379`
- [ ] Set in `.env`: `CACHE_STORE=redis`

### Step 8 — Realtime Broadcasting (blocks all live UI updates)
- [ ] **Choose: Reverb (self-hosted, free) or Pusher (hosted, paid)**
- [ ] **If Reverb:**
  - [ ] Run `php artisan reverb:install` to generate credentials
  - [ ] Set `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST=ws.velora.app`, `REVERB_PORT=443`, `REVERB_SCHEME=https`
  - [ ] Set `BROADCAST_CONNECTION=reverb`
  - [ ] Configure Supervisor to run: `php artisan reverb:start --host=0.0.0.0 --port=8080`
  - [ ] Configure Nginx to proxy WSS `ws.velora.app` → `127.0.0.1:8080`
- [ ] **If Pusher:**
  - [ ] Create account at pusher.com → create Channels app
  - [ ] Set `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER`
  - [ ] Set `BROADCAST_CONNECTION=pusher`
  - [ ] Run `composer require pusher/pusher-php-server`
- [ ] Give Angular team: the App Key + Host/cluster
- [ ] Give Flutter team: the App Key + Host/cluster

### Step 9 — Apple Developer (blocks iOS push + App Store)
- [ ] Enroll at developer.apple.com ($99/year)
- [ ] Register App ID with your bundle ID (e.g. `com.velora.app`)
- [ ] Create APNs Auth Key: developer.apple.com → Keys → + → Apple Push Notifications service → download `.p8`
- [ ] Note the **Key ID** and your **Team ID**
- [ ] Upload `.p8` key to Firebase Console → Project Settings → Cloud Messaging → APNs Authentication Key
- [ ] Create App Store Connect listing at appstoreconnect.apple.com

### Step 10 — Google Play Console (blocks Android distribution)
- [ ] Create account at play.google.com/console ($25 one-time fee)
- [ ] Create release keystore: `keytool -genkey -v -keystore release.keystore -alias release -keyalg RSA -keysize 2048 -validity 10000`
- [ ] **Back up the keystore file and password — losing it means you cannot update your app**
- [ ] Extract and register SHA-1 + SHA-256 fingerprints in Firebase Console
- [ ] Create app listing in Play Console (app name, description, screenshots, privacy policy URL)

### Step 11 — AWS S3 (blocks image uploads in production)
- [ ] Create AWS account at aws.amazon.com
- [ ] Create S3 bucket in your target region
- [ ] Create IAM user with S3 read/write permissions
- [ ] Set `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`
- [ ] Set `FILESYSTEM_DISK=s3`
- [ ] Run `composer require league/flysystem-aws-s3-v3`

### Step 12 — Final production hardening
- [ ] Run `php artisan key:generate` to set `APP_KEY`
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Set `TELESCOPE_ENABLED=false`
- [ ] Set `LOG_LEVEL=error`
- [ ] Run `php artisan config:cache && php artisan route:cache && php artisan event:cache`
- [ ] Configure Supervisor for queue worker (2 processes, `notifications` + `default` queues)
- [ ] Configure server cron for `php artisan schedule:run`
- [ ] Run `php artisan storage:link`
