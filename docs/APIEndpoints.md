# API Endpoints Reference
## Restaurant Reservation Platform — v1

Base URL: `/api/v1`

---

## Authentication

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| POST | /auth/register | No | — | Register customer |
| POST | /auth/login | No | — | Login |
| POST | /auth/logout | Yes | Any | Logout |
| POST | /auth/forgot-password | No | — | Request reset link |
| POST | /auth/reset-password | No | — | Reset password |
| POST | /auth/change-password | Yes | Any | Change password |
| GET | /auth/profile | Yes | Any | Get profile |
| PUT | /auth/profile | Yes | Any | Update profile |
| DELETE | /auth/account | Yes | Any | Delete account |
| POST | /auth/email/verify/{id}/{hash} | Yes | Any | Verify email |
| POST | /auth/email/resend | Yes | Any | Resend verification |

---

## Restaurants

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /restaurants | No | — | List (paginated, filterable) |
| GET | /restaurants/{slug} | No | — | Restaurant details |
| POST | /restaurants | Yes | Owner/Admin | Create restaurant |
| PUT | /restaurants/{id} | Yes | Owner/Admin | Update restaurant |
| DELETE | /restaurants/{id} | Yes | Owner/Admin | Delete restaurant |
| GET | /restaurants/search | No | — | Search restaurants |

---

## Branches

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /restaurants/{restaurant}/branches | No | — | List branches |
| GET | /restaurants/{restaurant}/branches/{branch} | No | — | Branch details |
| POST | /restaurants/{restaurant}/branches | Yes | Owner/Manager/Admin | Create branch |
| PUT | /restaurants/{restaurant}/branches/{branch} | Yes | Owner/Manager/Admin | Update branch |
| DELETE | /restaurants/{restaurant}/branches/{branch} | Yes | Owner/Admin | Delete branch |

---

## Halls

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /branches/{branch}/halls | Yes | Owner/Manager/Admin | List halls |
| GET | /branches/{branch}/halls/{hall} | Yes | Owner/Manager/Admin | Hall details |
| POST | /branches/{branch}/halls | Yes | Owner/Manager/Admin | Create hall |
| PUT | /branches/{branch}/halls/{hall} | Yes | Owner/Manager/Admin | Update hall |
| DELETE | /branches/{branch}/halls/{hall} | Yes | Owner/Admin | Delete hall |
| GET | /halls/{hall}/layout | Yes | Owner/Manager/Admin | Get full layout |

---

## Tables

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /halls/{hall}/tables | Yes | Owner/Manager/Admin | List tables |
| GET | /halls/{hall}/tables/{table} | Yes | Owner/Manager/Admin | Table details |
| POST | /halls/{hall}/tables | Yes | Owner/Manager/Admin | Create table |
| PUT | /halls/{hall}/tables/{table} | Yes | Owner/Manager/Admin | Update table |
| DELETE | /halls/{hall}/tables/{table} | Yes | Owner/Admin | Delete table |
| PATCH | /halls/{hall}/tables/{table}/position | Yes | Owner/Manager/Admin | Update position |
| PUT | /halls/{hall}/tables/bulk-layout | Yes | Owner/Manager/Admin | Bulk update layout |
| PATCH | /halls/{hall}/tables/{table}/status | Yes | Owner/Manager/Admin | Update status |

---

## Availability

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /availability/tables | No | — | Get available tables |
| GET | /availability/time-slots | No | — | Get available time slots |
| GET | /availability/alternatives | No | — | Get alternative tables |

---

## Reservations

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| POST | /reservations | Yes | Customer | Create reservation |
| GET | /reservations/{id} | Yes | Customer/Owner/Manager | Reservation details |
| PUT | /reservations/{id} | Yes | Customer | Update reservation |
| POST | /reservations/{id}/cancel | Yes | Customer/Owner/Manager | Cancel reservation |
| POST | /reservations/{id}/confirm | Yes | Owner/Manager/Admin | Confirm reservation |
| POST | /reservations/{id}/check-in | Yes | Owner/Manager/Admin | Check in |
| GET | /reservations/my | Yes | Customer | My reservations |
| GET | /restaurants/{restaurant}/reservations | Yes | Owner/Manager/Admin | Restaurant reservations |

---

## Reviews

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /restaurants/{restaurant}/reviews | No | — | List reviews |
| POST | /restaurants/{restaurant}/reviews | Yes | Customer | Create review |
| PUT | /reviews/{id} | Yes | Customer | Update review |
| DELETE | /reviews/{id} | Yes | Customer/Admin | Delete review |

---

## Favorites

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /favorites | Yes | Customer | My favorites |
| POST | /favorites/{restaurant} | Yes | Customer | Add favorite |
| DELETE | /favorites/{restaurant} | Yes | Customer | Remove favorite |

---

## Notifications

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /notifications | Yes | Any | List notifications |
| POST | /notifications/{id}/read | Yes | Any | Mark as read |
| POST | /notifications/read-all | Yes | Any | Mark all as read |

---

## Admin Dashboard

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| GET | /admin/dashboard | Yes | Admin | Overview stats |
| GET | /admin/stats/reservations | Yes | Admin | Reservation stats |
| GET | /admin/stats/restaurants | Yes | Admin | Restaurant stats |
| GET | /admin/stats/revenue | Yes | Admin | Revenue stats |

---

## Query Parameters

### Restaurants List
- `search` — full text search
- `city` — filter by city
- `rating_min` — minimum rating
- `capacity` — minimum capacity needed
- `date` — available on date (YYYY-MM-DD)
- `time` — available at time (HH:MM)
- `per_page` — items per page (default 15)
- `sort_by` — name, rating, created_at
- `sort_dir` — asc, desc

### Availability
- `branch_id` — required
- `date` — required (YYYY-MM-DD)
- `start_time` — required (HH:MM)
- `end_time` — required (HH:MM)
- `capacity` — required (min guests)
- `hall_id` — optional filter

---

## Standard Response Format

```json
{
    "success": true,
    "message": "Operation successful",
    "data": {},
    "meta": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 15,
        "total": 72
    }
}
```

## Error Response

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["The email has already been taken."]
    }
}
```
