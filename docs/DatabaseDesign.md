# Database Design
## Restaurant Reservation Platform

---

## Tables

### users
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| name | VARCHAR(255) | |
| email | VARCHAR(255) | UNIQUE |
| phone | VARCHAR(20) | NULLABLE |
| email_verified_at | TIMESTAMP | NULLABLE |
| password | VARCHAR(255) | |
| remember_token | VARCHAR(100) | NULLABLE |
| deleted_at | TIMESTAMP | Soft Delete |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### restaurants
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| owner_id | BIGINT UNSIGNED | FK users |
| name | VARCHAR(255) | |
| slug | VARCHAR(255) | UNIQUE |
| description | TEXT | NULLABLE |
| logo | VARCHAR(500) | NULLABLE |
| cover_image | VARCHAR(500) | NULLABLE |
| phone | VARCHAR(20) | NULLABLE |
| email | VARCHAR(255) | NULLABLE |
| status | ENUM | active, inactive, suspended |
| working_hours | JSON | |
| average_rating | DECIMAL(3,2) | DEFAULT 0 |
| deleted_at | TIMESTAMP | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### restaurant_branches
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| restaurant_id | BIGINT UNSIGNED | FK |
| name | VARCHAR(255) | |
| address | TEXT | |
| phone | VARCHAR(20) | NULLABLE |
| latitude | DECIMAL(10,8) | NULLABLE |
| longitude | DECIMAL(11,8) | NULLABLE |
| working_hours | JSON | NULLABLE |
| is_active | BOOLEAN | DEFAULT true |
| deleted_at | TIMESTAMP | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### halls
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| branch_id | BIGINT UNSIGNED | FK |
| name | VARCHAR(255) | |
| description | TEXT | NULLABLE |
| is_active | BOOLEAN | DEFAULT true |
| deleted_at | TIMESTAMP | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### tables
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| hall_id | BIGINT UNSIGNED | FK |
| name | VARCHAR(100) | |
| capacity | TINYINT | |
| shape | ENUM | rectangle, circle, square |
| x_position | DECIMAL(8,2) | DEFAULT 0 |
| y_position | DECIMAL(8,2) | DEFAULT 0 |
| width | DECIMAL(8,2) | DEFAULT 100 |
| height | DECIMAL(8,2) | DEFAULT 100 |
| rotation | DECIMAL(5,2) | DEFAULT 0 |
| is_vip | BOOLEAN | DEFAULT false |
| status | ENUM | available, unavailable, maintenance, reserved |
| deleted_at | TIMESTAMP | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### reservations
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| customer_id | BIGINT UNSIGNED | FK users |
| restaurant_id | BIGINT UNSIGNED | FK |
| branch_id | BIGINT UNSIGNED | FK |
| hall_id | BIGINT UNSIGNED | FK |
| table_id | BIGINT UNSIGNED | FK |
| reservation_date | DATE | |
| start_time | TIME | |
| end_time | TIME | |
| guest_count | TINYINT | |
| status | ENUM | pending, confirmed, checked_in, completed, cancelled, expired |
| special_requests | TEXT | NULLABLE |
| confirmation_code | VARCHAR(20) | UNIQUE |
| cancelled_at | TIMESTAMP | NULLABLE |
| cancellation_reason | TEXT | NULLABLE |
| deleted_at | TIMESTAMP | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

**Indexes:**
- (table_id, reservation_date, status)
- (customer_id, status)
- (branch_id, reservation_date)
- (reservation_date, start_time, end_time)
- UNIQUE (table_id, reservation_date, start_time, end_time) — partial (active statuses)

### reservation_guests
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| reservation_id | BIGINT UNSIGNED | FK |
| name | VARCHAR(255) | |
| phone | VARCHAR(20) | NULLABLE |
| email | VARCHAR(255) | NULLABLE |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### reviews
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| customer_id | BIGINT UNSIGNED | FK users |
| restaurant_id | BIGINT UNSIGNED | FK |
| reservation_id | BIGINT UNSIGNED | FK NULLABLE |
| rating | TINYINT | 1-5 |
| comment | TEXT | NULLABLE |
| deleted_at | TIMESTAMP | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

**Constraint:** One review per customer per restaurant.

### favorite_restaurants
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED | PK, AI |
| customer_id | BIGINT UNSIGNED | FK users |
| restaurant_id | BIGINT UNSIGNED | FK |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

**Constraint:** UNIQUE (customer_id, restaurant_id)

---

## Spatie Permission Tables (auto-generated)
- roles
- permissions
- model_has_roles
- model_has_permissions
- role_has_permissions

---

## Key Indexes for Availability Engine

```sql
-- Prevent double booking
ALTER TABLE reservations ADD UNIQUE INDEX uq_table_slot (
    table_id, reservation_date, start_time, end_time
);

-- Fast availability lookup
CREATE INDEX idx_res_avail ON reservations (
    table_id, reservation_date, status
);

-- Customer history
CREATE INDEX idx_res_customer ON reservations (
    customer_id, status, reservation_date
);

-- Branch daily view
CREATE INDEX idx_res_branch_date ON reservations (
    branch_id, reservation_date, status
);
```
