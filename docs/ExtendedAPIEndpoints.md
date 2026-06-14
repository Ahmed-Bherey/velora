# Extended API Endpoints — All 15 New Modules
## Restaurant Reservation Platform v2.0

Base URL: `/api/v1`

---

## Module 1 — Menu Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /restaurants/{id}/menu | Public | List menu items (filterable) |
| GET | /restaurants/{id}/menu/categories | Public | List categories with tree |
| GET | /restaurants/{id}/menu/items/{item} | Public | Item detail with variants |
| POST | /restaurants/{id}/menu/categories | Owner | Create category |
| PUT | /restaurants/{id}/menu/categories/{id} | Owner | Update category |
| DELETE | /restaurants/{id}/menu/categories/{id} | Owner | Delete category |
| POST | /restaurants/{id}/menu/items | Owner | Create item with variants/ingredients |
| PUT | /restaurants/{id}/menu/items/{id} | Owner | Update item |
| DELETE | /restaurants/{id}/menu/items/{id} | Owner | Delete item |
| POST | /restaurants/{id}/menu/items/{id}/addon-groups | Owner | Sync addon group |

---

## Module 2 — Order Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | /orders | Customer | Place order (dine_in/takeaway/delivery) |
| GET | /orders/my | Customer | My order history |
| GET | /orders/{id} | Customer/Staff | Order details |
| POST | /orders/{id}/transition | Staff | Update order status |
| POST | /orders/{id}/cancel | Customer/Staff | Cancel order |
| GET | /restaurants/{id}/orders | Staff | Restaurant orders (filterable) |

---

## Module 3 — Pre-Order
Orders linked to reservations via `reservation_id` on POST /orders.

---

## Module 4 — QR Ordering

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | /qr/table/{table} | Staff | Generate permanent table QR |
| POST | /qr/reservation/{reservation} | Customer | Generate time-limited reservation QR |
| POST | /qr/menu/{restaurant} | Staff | Generate menu QR |
| GET | /qr/scan/{uuid} | Public | Scan QR — returns context |

---

## Module 5 — Waiting List

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /waiting-list/status | Auth | Get queue status for branch/date |
| POST | /waiting-list/join | Customer | Join the queue |
| POST | /waiting-list/{id}/cancel | Customer | Leave the queue |
| POST | /waiting-list/promote-next | Staff | Notify next customer |

---

## Module 6 — Payment System

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | /payments/initiate | Customer | Initiate payment (select gateway) |
| POST | /payments/webhook | Public | Gateway callback/webhook |
| POST | /payments/{id}/refund | Staff | Process refund |
| GET | /payments/my | Customer | Payment history with invoices |

---

## Module 7 — Promotions

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /restaurants/{id}/promotions/coupons | Owner | List coupons |
| POST | /restaurants/{id}/promotions/coupons | Owner | Create coupon |
| PUT | /restaurants/{id}/promotions/coupons/{id} | Owner | Update coupon |
| DELETE | /restaurants/{id}/promotions/coupons/{id} | Owner | Delete coupon |
| POST | /coupons/validate | Customer | Validate & preview discount |
| GET | /restaurants/{id}/promotions/happy-hours | Public | List happy hours |
| POST | /restaurants/{id}/promotions/happy-hours | Owner | Create happy hour |
| GET | /restaurants/{id}/promotions/happy-hour/active | Public | Check active happy hour |

---

## Module 8 — Loyalty Program

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /loyalty/account | Customer | Account, tier, next tier info |
| POST | /loyalty/redeem | Customer | Redeem points for discount |
| GET | /loyalty/transactions | Customer | Transaction history |

---

## Module 9 — Staff Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /restaurants/{id}/staff | Owner | List staff (filterable by role/branch) |
| POST | /restaurants/{id}/staff/assign | Owner | Assign user as staff |
| PUT | /restaurants/{id}/staff/{id} | Owner | Update staff profile |
| DELETE | /restaurants/{id}/staff/{id} | Owner | Deactivate staff |
| GET | /staff/shifts | Staff | Get branch shifts for date |
| POST | /staff/{id}/shifts | Owner | Schedule shift |

---

## Module 10 — Advanced Analytics

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /analytics/{restaurant}/dashboard | Owner | Full analytics dashboard |
| GET | /analytics/{restaurant}/peak-hours | Owner | Peak hours (hourly breakdown) |
| GET | /analytics/{restaurant}/revenue/tables | Owner | Revenue per table |
| GET | /analytics/{restaurant}/revenue/branches | Owner | Revenue per branch |
| GET | /analytics/{restaurant}/popular-items | Owner | Top menu items by orders |
| GET | /analytics/{restaurant}/popular-tables | Owner | Most reserved tables |
| GET | /analytics/{restaurant}/repeat-customers | Owner | Customers with N+ visits |
| GET | /analytics/{restaurant}/retention | Owner | Retention rate % |
| GET | /analytics/{restaurant}/avg-duration | Owner | Average dining duration |

Query params: `from_date`, `to_date`, `limit`

---

## Module 11 — Subscription System

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /plans | Public | List all subscription plans |
| GET | /restaurants/{id}/subscription/current | Owner | Active subscription |
| POST | /restaurants/{id}/subscription | Owner | Subscribe (starts 14-day trial) |
| PUT | /restaurants/{id}/subscription/upgrade | Owner | Upgrade plan |
| DELETE | /restaurants/{id}/subscription | Owner | Cancel subscription |

---

## Module 12 — Marketplace

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /marketplace/featured | Public | Featured restaurants |
| GET | /marketplace/sponsored | Public | Sponsored listings |
| GET | /marketplace/nearby | Public | Nearby restaurants (lat/lng/radius) |
| POST | /restaurants/{id}/marketplace/listings | Owner | Add featured/sponsored listing |

---

## Module 13 — Delivery Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /delivery/addresses | Customer | My saved addresses |
| POST | /delivery/addresses | Customer | Add address |
| PUT | /delivery/addresses/{id} | Customer | Update address |
| DELETE | /delivery/addresses/{id} | Customer | Delete address |
| GET | /delivery/branches/{id}/zones | Public | Branch delivery zones |
| POST | /delivery/branches/{id}/zones | Owner | Create delivery zone |
| PUT | /delivery/branches/{id}/zones/{id} | Owner | Update zone |
| POST | /delivery/branches/{id}/fee-calculator | Customer | Calculate delivery fee |

---

## Module 14 — Customer Profile Enhancement

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /me/favorite-meals | Customer | Saved favourite items |
| POST | /me/favorite-meals/{item} | Customer | Add to favourites |
| DELETE | /me/favorite-meals/{item} | Customer | Remove from favourites |
| GET | /me/order-history | Customer | Past orders |
| GET | /me/reservation-history | Customer | Past reservations |
| GET | /restaurants/{id}/customer-notes | Staff | Notes about a customer |
| POST | /restaurants/{id}/customer-notes | Staff | Add note about customer |

---

## Module 15 — Events & Group Bookings

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /events | Public | List upcoming events |
| GET | /events/{id} | Public | Event details |
| POST | /restaurants/{id}/events | Owner | Create event |
| PUT | /restaurants/{id}/events/{id} | Owner | Update event |
| DELETE | /restaurants/{id}/events/{id} | Owner | Delete event |
| POST | /events/{id}/register | Customer | Register for event |
| POST | /event-registrations/{id}/cancel | Customer | Cancel registration |
| GET | /my/event-registrations | Customer | My event registrations |
| POST | /group-bookings | Customer | Create group booking |
| GET | /group-bookings/my | Customer | My group bookings |
| GET | /group-bookings/{id} | Customer/Staff | Group booking details |
| POST | /group-bookings/{id}/confirm | Staff | Confirm group booking |
| POST | /group-bookings/{id}/cancel | Customer/Staff | Cancel group booking |
| GET | /restaurants/{id}/group-bookings | Staff | Restaurant group bookings |

---

## Query Parameters Reference

### Menu Items Filter
- `category_id`, `status`, `search`, `is_featured`, `per_page`

### Orders Filter
- `status`, `type`, `date`, `branch_id`, `per_page`

### Analytics Date Range
- `from_date` (default: 30 days ago), `to_date` (default: today)

### Marketplace Nearby
- `lat` (required), `lng` (required), `radius` (km, default: 5), `per_page`
