# Permissions Matrix
## Restaurant Reservation Platform

---

## Roles

| Role | Description |
|------|-------------|
| super-admin | Full system access |
| restaurant-owner | Owns restaurants, full control over their restaurants |
| restaurant-manager | Manages a branch, operational access |
| customer | End user, makes reservations |

---

## Permissions

### Restaurant Permissions
| Permission | super-admin | restaurant-owner | restaurant-manager | customer |
|-----------|:-----------:|:----------------:|:-----------------:|:--------:|
| restaurant.create | ✅ | ✅ | ❌ | ❌ |
| restaurant.update | ✅ | ✅ (own) | ❌ | ❌ |
| restaurant.delete | ✅ | ✅ (own) | ❌ | ❌ |
| restaurant.view-all | ✅ | ✅ (own) | ❌ | ❌ |

### Branch Permissions
| Permission | super-admin | restaurant-owner | restaurant-manager | customer |
|-----------|:-----------:|:----------------:|:-----------------:|:--------:|
| branch.create | ✅ | ✅ (own) | ❌ | ❌ |
| branch.update | ✅ | ✅ (own) | ✅ (assigned) | ❌ |
| branch.delete | ✅ | ✅ (own) | ❌ | ❌ |

### Hall Permissions
| Permission | super-admin | restaurant-owner | restaurant-manager | customer |
|-----------|:-----------:|:----------------:|:-----------------:|:--------:|
| hall.create | ✅ | ✅ | ✅ | ❌ |
| hall.update | ✅ | ✅ | ✅ | ❌ |
| hall.delete | ✅ | ✅ | ❌ | ❌ |

### Table Permissions
| Permission | super-admin | restaurant-owner | restaurant-manager | customer |
|-----------|:-----------:|:----------------:|:-----------------:|:--------:|
| table.create | ✅ | ✅ | ✅ | ❌ |
| table.update | ✅ | ✅ | ✅ | ❌ |
| table.delete | ✅ | ✅ | ❌ | ❌ |
| table.update-layout | ✅ | ✅ | ✅ | ❌ |

### Reservation Permissions
| Permission | super-admin | restaurant-owner | restaurant-manager | customer |
|-----------|:-----------:|:----------------:|:-----------------:|:--------:|
| reservation.create | ✅ | ❌ | ❌ | ✅ |
| reservation.view-own | ✅ | ✅ | ✅ | ✅ |
| reservation.view-all | ✅ | ✅ (own restaurant) | ✅ (own branch) | ❌ |
| reservation.confirm | ✅ | ✅ | ✅ | ❌ |
| reservation.cancel-own | ✅ | ✅ | ✅ | ✅ |
| reservation.check-in | ✅ | ✅ | ✅ | ❌ |

### Review Permissions
| Permission | super-admin | restaurant-owner | restaurant-manager | customer |
|-----------|:-----------:|:----------------:|:-----------------:|:--------:|
| review.create | ❌ | ❌ | ❌ | ✅ |
| review.update-own | ❌ | ❌ | ❌ | ✅ |
| review.delete | ✅ | ❌ | ❌ | ✅ (own) |

### Dashboard Permissions
| Permission | super-admin | restaurant-owner | restaurant-manager | customer |
|-----------|:-----------:|:----------------:|:-----------------:|:--------:|
| dashboard.view | ✅ | ✅ (own stats) | ✅ (own stats) | ❌ |
| admin.dashboard | ✅ | ❌ | ❌ | ❌ |

---

## Spatie Seeder Permissions List

```php
$permissions = [
    // Restaurants
    'restaurant.create',
    'restaurant.update',
    'restaurant.delete',
    'restaurant.view-all',

    // Branches
    'branch.create',
    'branch.update',
    'branch.delete',

    // Halls
    'hall.create',
    'hall.update',
    'hall.delete',

    // Tables
    'table.create',
    'table.update',
    'table.delete',
    'table.update-layout',
    'table.update-status',

    // Reservations
    'reservation.create',
    'reservation.view-own',
    'reservation.view-all',
    'reservation.confirm',
    'reservation.cancel-own',
    'reservation.cancel-any',
    'reservation.check-in',

    // Reviews
    'review.create',
    'review.update-own',
    'review.delete-own',
    'review.delete-any',

    // Dashboard
    'dashboard.view',
    'admin.dashboard',
    'admin.stats',
];
```
