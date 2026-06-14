# Installation Guide
## Restaurant Reservation Platform

---

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP | 8.3+ |
| MySQL | 8.0+ |
| Composer | 2.x |
| Node.js | 20+ (for Reverb) |
| Redis | 7+ (for queues, optional) |

---

## Step 1 — Clone & Install

```bash
git clone https://github.com/your-org/restaurant-reservation.git
cd restaurant-reservation

composer install
cp .env.example .env
php artisan key:generate
```

---

## Step 2 — Configure .env

```dotenv
APP_NAME="Restaurant Reservation"
APP_ENV=local
APP_KEY=         # generated above
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_reservation
DB_USERNAME=root
DB_PASSWORD=

# Mail (for notifications)
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS="noreply@restaurant.com"
MAIL_FROM_NAME="${APP_NAME}"

# Queue
QUEUE_CONNECTION=database
# For production use Redis:
# QUEUE_CONNECTION=redis
# REDIS_HOST=127.0.0.1
# REDIS_PORT=6379

# Broadcasting (Reverb)
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=restaurant-app
REVERB_APP_KEY=your-reverb-key
REVERB_APP_SECRET=your-reverb-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"

# Sanctum
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:4200,127.0.0.1

# Filesystem
FILESYSTEM_DISK=public
```

---

## Step 3 — Database Setup

```bash
# Create the database first
mysql -u root -p -e "CREATE DATABASE restaurant_reservation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run migrations
php artisan migrate

# Seed the database (roles, permissions, sample data)
php artisan db:seed
```

---

## Step 4 — Storage

```bash
php artisan storage:link
```

---

## Step 5 — Publish Vendor Config

```bash
# Sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# Spatie Permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate  # runs the Spatie permission migrations

# Reverb
php artisan reverb:install
```

---

## Step 6 — Swagger Documentation

```bash
php artisan vendor:publish --provider="L5Swagger\L5SwaggerServiceProvider"
php artisan l5-swagger:generate
```

Access docs at: `http://localhost:8000/api/documentation`

---

## Step 7 — Start Services

### Development (4 terminals)

```bash
# Terminal 1 — Laravel dev server
php artisan serve

# Terminal 2 — Queue worker
php artisan queue:work --queue=notifications,default

# Terminal 3 — Reverb WebSocket server
php artisan reverb:start

# Terminal 4 — Scheduler
php artisan schedule:work
```

### Production

```bash
# Use supervisor for queue and reverb
# Example supervisor config below
```

---

## Supervisor Config (Production)

```ini
[program:laravel-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/artisan queue:work redis --queue=notifications,default --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/html/storage/logs/queue.log

[program:laravel-reverb]
process_name=%(program_name)s
command=php /var/www/html/artisan reverb:start --host=0.0.0.0 --port=8080
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/www/html/storage/logs/reverb.log

[program:laravel-scheduler]
process_name=%(program_name)s
command=/bin/bash -c "while [ true ]; do php /var/www/html/artisan schedule:run --verbose --no-interaction & sleep 60; done"
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/www/html/storage/logs/scheduler.log
```

---

## Step 8 — Running Tests

```bash
# Create a test database
mysql -u root -p -e "CREATE DATABASE restaurant_reservation_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Configure .env.testing
cp .env .env.testing
# Set DB_DATABASE=restaurant_reservation_test in .env.testing

# Run all tests
php artisan test

# Run specific suite
php artisan test tests/Feature/Auth
php artisan test tests/Feature/Reservation
php artisan test tests/Feature/Availability

# With coverage
php artisan test --coverage
```

---

## Default Credentials (after seeding)

| Role | Email | Password |
|------|-------|----------|
| Super Admin | admin@restaurant.com | password |
| Restaurant Owner | owner@restaurant.com | password |
| Restaurant Manager | manager@restaurant.com | password |
| Customer | customer@restaurant.com | password |

---

## API Base URL

```
http://localhost:8000/api/v1
```

All requests that require authentication must include:
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```
