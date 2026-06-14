# Architecture Documentation
## Restaurant Reservation Platform

### Overview
This is a Laravel 12 API-only backend for a multi-tenant Restaurant Reservation Platform. The architecture follows Clean Architecture principles with a strict separation of concerns.

---

## Architectural Layers

```
┌───────────────────────────────────────────────────────┐
│                   HTTP Layer                           │
│  Controllers → Form Requests → API Resources          │
├───────────────────────────────────────────────────────┤
│                   Service Layer                        │
│  Services (Business Logic, Orchestration)             │
├───────────────────────────────────────────────────────┤
│                 Repository Layer                       │
│  Repositories (Data Access, Query Building)           │
├───────────────────────────────────────────────────────┤
│                   Domain Layer                         │
│  Models, Enums, DTOs, Events, Policies               │
├───────────────────────────────────────────────────────┤
│               Infrastructure Layer                     │
│  Database, Cache, Queue, Reverb, Notifications        │
└───────────────────────────────────────────────────────┘
```

---

## Directory Structure

```
app/
├── Console/
│   └── Commands/
│       ├── ExpireReservationsCommand.php
│       └── SendReservationRemindersCommand.php
├── DTOs/
│   ├── Auth/
│   │   └── RegisterDTO.php
│   ├── Reservation/
│   │   └── CreateReservationDTO.php
│   └── Restaurant/
│       └── CreateRestaurantDTO.php
├── Enums/
│   ├── ReservationStatus.php
│   ├── TableStatus.php
│   ├── TableShape.php
│   └── UserRole.php
├── Events/
│   ├── ReservationCreated.php
│   ├── ReservationConfirmed.php
│   ├── ReservationCancelled.php
│   └── TableStatusChanged.php
├── Exceptions/
│   ├── Handler.php
│   ├── ReservationConflictException.php
│   ├── TableUnavailableException.php
│   └── AuthorizationException.php
├── Helpers/
│   └── ApiResponse.php
├── Http/
│   ├── Controllers/Api/V1/
│   │   ├── Admin/
│   │   │   └── DashboardController.php
│   │   ├── Auth/
│   │   │   └── AuthController.php
│   │   ├── Customer/
│   │   │   ├── FavoriteController.php
│   │   │   └── ReviewController.php
│   │   ├── AvailabilityController.php
│   │   ├── BranchController.php
│   │   ├── HallController.php
│   │   ├── NotificationController.php
│   │   ├── ReservationController.php
│   │   ├── RestaurantController.php
│   │   └── TableController.php
│   ├── Middleware/
│   │   └── RoleMiddleware.php
│   ├── Requests/
│   └── Resources/
├── Interfaces/
│   ├── Repositories/
│   └── Services/
├── Listeners/
│   ├── SendReservationCreatedNotification.php
│   ├── SendReservationConfirmedNotification.php
│   ├── SendReservationCancelledNotification.php
│   └── BroadcastTableStatusChanged.php
├── Models/
│   ├── User.php
│   ├── Restaurant.php
│   ├── RestaurantBranch.php
│   ├── Hall.php
│   ├── Table.php
│   ├── Reservation.php
│   ├── ReservationGuest.php
│   ├── Review.php
│   └── FavoriteRestaurant.php
├── Notifications/
│   ├── ReservationCreatedNotification.php
│   ├── ReservationConfirmedNotification.php
│   ├── ReservationCancelledNotification.php
│   └── ReservationReminderNotification.php
├── Policies/
│   ├── ReservationPolicy.php
│   ├── RestaurantPolicy.php
│   └── ReviewPolicy.php
├── Repositories/
│   ├── RestaurantRepository.php
│   ├── BranchRepository.php
│   ├── HallRepository.php
│   ├── TableRepository.php
│   └── ReservationRepository.php
├── Services/
│   ├── AuthService.php
│   ├── AvailabilityService.php
│   ├── BranchService.php
│   ├── DashboardService.php
│   ├── HallService.php
│   ├── ReservationService.php
│   ├── RestaurantService.php
│   └── TableService.php
└── Traits/
    ├── HasUuid.php
    └── HasAuditFields.php
```

---

## Design Patterns

### Repository Pattern
- Each model has a corresponding Repository implementing an Interface.
- Repositories handle all database queries.
- Services depend on Repository Interfaces (Dependency Inversion).

### Service Pattern
- Services contain all business logic.
- Services are injected into Controllers.
- Services use Repositories for data access.

### DTO Pattern
- Data Transfer Objects carry validated data between layers.
- Prevents raw arrays being passed deep into services.

### Event-Driven
- Domain events are fired on state changes.
- Listeners handle side effects (notifications, broadcasts).

---

## Real-Time Architecture (Laravel Reverb)

```
Client (Angular/Flutter)
    ↕ WebSocket
Laravel Reverb
    ↑ Broadcast
Application Events
    ← fired by Services
```

Broadcast channels:
- `reservation.{id}` — per reservation updates
- `restaurant.{id}` — restaurant-level updates
- `user.{id}` — private user notifications

---

## Queue Architecture

Queues used:
- `notifications` — email/push notifications
- `default` — general jobs

---

## Security Architecture

- Sanctum token authentication
- Spatie Permission RBAC
- Policy-based authorization on every resource
- Rate limiting on all API groups
- Form Request validation on every mutating endpoint
