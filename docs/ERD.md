# Entity Relationship Diagram
## Restaurant Reservation Platform

---

## ERD (Text Representation)

```
┌──────────────────┐        ┌──────────────────────┐
│      users       │        │     restaurants       │
├──────────────────┤        ├──────────────────────┤
│ id (PK)          │◄──────┤ owner_id (FK→users)   │
│ name             │  1:N  │ id (PK)               │
│ email            │       │ name                  │
│ phone            │       │ slug (UNIQUE)          │
│ password         │       │ description           │
│ email_verified_at│       │ logo                  │
│ deleted_at       │       │ cover_image           │
│ created_at       │       │ phone                 │
│ updated_at       │       │ email                 │
└──────────────────┘       │ status                │
         │                 │ working_hours (JSON)  │
         │                 │ average_rating        │
         │ 1:N             │ deleted_at            │
         │                 └──────────────────────┘
         │                           │ 1:N
         ▼                           ▼
┌──────────────────┐     ┌───────────────────────────┐
│  reservations    │     │    restaurant_branches    │
├──────────────────┤     ├───────────────────────────┤
│ id (PK)          │     │ id (PK)                   │
│ customer_id(FK)  │     │ restaurant_id (FK)        │
│ restaurant_id(FK)│     │ name                      │
│ branch_id (FK)   │     │ address                   │
│ hall_id (FK)     │     │ phone                     │
│ table_id (FK)    │     │ latitude                  │
│ reservation_date │     │ longitude                 │
│ start_time       │     │ working_hours (JSON)      │
│ end_time         │     │ is_active                 │
│ guest_count      │     │ deleted_at                │
│ status           │     └───────────────────────────┘
│ special_requests │                 │ 1:N
│ confirmation_code│                 ▼
│ cancelled_at     │     ┌───────────────────────────┐
│ cancellation_rsn │     │          halls            │
│ deleted_at       │     ├───────────────────────────┤
└──────────────────┘     │ id (PK)                   │
         │               │ branch_id (FK)            │
         │ 1:N           │ name                      │
         ▼               │ description               │
┌──────────────────┐     │ is_active                 │
│reservation_guests│     │ deleted_at                │
├──────────────────┤     └───────────────────────────┘
│ id (PK)          │                 │ 1:N
│ reservation_id   │                 ▼
│ name             │     ┌───────────────────────────┐
│ phone            │     │          tables           │
│ email            │     ├───────────────────────────┤
└──────────────────┘     │ id (PK)                   │
                         │ hall_id (FK)              │
                         │ name                      │
                         │ capacity                  │
                         │ shape                     │
                         │ x_position                │
                         │ y_position                │
                         │ width                     │
                         │ height                    │
                         │ rotation                  │
                         │ is_vip                    │
                         │ status                    │
                         │ deleted_at                │
                         └───────────────────────────┘

┌──────────────────┐        ┌──────────────────────┐
│     reviews      │        │  favorite_restaurants │
├──────────────────┤        ├──────────────────────┤
│ id (PK)          │        │ id (PK)              │
│ customer_id (FK) │        │ customer_id (FK)     │
│ restaurant_id(FK)│        │ restaurant_id (FK)   │
│ reservation_id   │        │ created_at           │
│ rating (1-5)     │        │ updated_at           │
│ comment          │        └──────────────────────┘
│ deleted_at       │
└──────────────────┘

┌──────────────────────────────────────┐
│           notifications              │
├──────────────────────────────────────┤
│ id (UUID PK)                         │
│ type                                 │
│ notifiable_type (polymorphic)        │
│ notifiable_id (polymorphic)          │
│ data (JSON)                          │
│ read_at                              │
│ created_at                           │
└──────────────────────────────────────┘

── Spatie RBAC Tables (auto-generated) ──
roles, permissions, model_has_roles,
model_has_permissions, role_has_permissions
```

---

## Cardinality Summary

| Relationship | Type |
|---|---|
| User → Restaurants | 1:N (as owner) |
| User → Reservations | 1:N (as customer) |
| User → Reviews | 1:N |
| User → FavoriteRestaurants | 1:N |
| Restaurant → Branches | 1:N |
| Branch → Halls | 1:N |
| Hall → Tables | 1:N |
| Table → Reservations | 1:N |
| Reservation → ReservationGuests | 1:N |
| Restaurant → Reviews | 1:N |
| Customer+Restaurant → Review | Unique (1:1 effective) |
| Customer+Restaurant → Favorite | Unique (1:1 effective) |
