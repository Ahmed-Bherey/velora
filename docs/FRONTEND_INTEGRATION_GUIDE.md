# Velora Frontend Integration Guide

This guide covers connecting Angular (web) and Flutter (mobile) clients to Velora's realtime event system and push notification delivery.

---

## Authentication Flow

All API requests and socket channel subscriptions require a Sanctum bearer token.

### Obtain Token

```
POST /api/v1/auth/login
Content-Type: application/json

{ "email": "user@example.com", "password": "..." }
```

Response:
```json
{ "data": { "token": "1|abc123...", "user": { "id": 42, ... } } }
```

Store this token and include it as `Authorization: Bearer {token}` on all subsequent requests.

---

## Device Token Registration (Push Notifications)

After login, register the FCM device token so the server can deliver push notifications to this device.

```
POST /api/v1/device-tokens
Authorization: Bearer {sanctum_token}
Content-Type: application/json

{
  "token": "fcm-device-token-from-firebase-sdk",
  "platform": "android" | "ios" | "web"
}
```

On logout or app uninstall, deregister the token:

```
DELETE /api/v1/device-tokens
Authorization: Bearer {sanctum_token}
Content-Type: application/json

{ "token": "fcm-device-token" }
```

---

## Angular Integration (Pusher / Reverb)

### Installation

```bash
npm install laravel-echo pusher-js
```

### Echo Setup

```typescript
// src/app/core/echo.service.ts
import { Injectable } from '@angular/core';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global { interface Window { Pusher: typeof Pusher; } }

@Injectable({ providedIn: 'root' })
export class EchoService {
  private echo: Echo | null = null;

  initialize(bearerToken: string): void {
    window.Pusher = Pusher;

    this.echo = new Echo({
      broadcaster: 'pusher',
      key: environment.pusherKey,
      cluster: environment.pusherCluster,
      // For self-hosted Reverb:
      // broadcaster: 'reverb',
      // wsHost: environment.reverbHost,
      // wsPort: environment.reverbPort,
      // wssPort: environment.reverbPort,
      // forceTLS: true,
      // disableStats: true,
      authEndpoint: `${environment.apiUrl}/broadcasting/auth`,
      auth: {
        headers: {
          Authorization: `Bearer ${bearerToken}`,
          Accept: 'application/json',
        },
      },
    });
  }

  get instance(): Echo {
    if (!this.echo) throw new Error('Echo not initialized — call initialize() after login');
    return this.echo;
  }

  disconnect(): void {
    this.echo?.disconnect();
    this.echo = null;
  }
}
```

### Subscribing to Channels

#### User's personal channel (customer)

```typescript
// Listen for realtime events delivered to the logged-in user
this.echoService.instance
  .private(`user.${userId}`)
  .listen('.reservation.created', (data: ReservationCreatedEvent) => {
    // Update reservation list in UI
  })
  .listen('.reservation.updated', (data: ReservationUpdatedEvent) => {
    // Refresh reservation detail
  })
  .listen('.reservation.cancelled', (data: any) => {
    // Show cancellation banner
  })
  .listen('.waiting_list.promoted', (data: WaitingListPromotedEvent) => {
    // Show "A table is available!" prompt
  })
  .listen('.order.created', (data: OrderCreatedEvent) => {
    // Add order to active orders list
  })
  .listen('.order.status_changed', (data: OrderStatusChangedEvent) => {
    // Update order card status badge
  })
  .listen('.call.started', (data: CallStartedEvent) => {
    // Show incoming call UI
  })
  .listen('.call.ended', (data: CallEndedEvent) => {
    // Dismiss call UI
  });
```

> **Note:** Event names in `.listen()` must be prefixed with `.` because `broadcastAs()` returns a custom name (not the class-based default).

#### Restaurant dashboard (staff)

```typescript
this.echoService.instance
  .private(`restaurant.${restaurantId}`)
  .listen('.order.created', (data: OrderCreatedEvent) => {
    // Play order alert sound, add to kitchen queue
  })
  .listen('.order.status_changed', (data: OrderStatusChangedEvent) => {
    // Update order tracker
  })
  .listen('.reservation.created', (data: any) => {
    // Show new reservation badge
  })
  .listen('.reservation.no_show', (data: any) => {
    // Mark reservation row as no-show on dashboard
  });
```

#### Hall / table map (staff)

```typescript
this.echoService.instance
  .private(`hall.${hallId}`)
  .listen('.table.status_changed', (data: TableStatusChangedEvent) => {
    // Update table color on floor map
  });
```

#### Order tracking (customer — per order)

```typescript
this.echoService.instance
  .private(`order.${orderId}`)
  .listen('.order.status_changed', (data: OrderStatusChangedEvent) => {
    // Update order progress tracker
  });
```

### Unsubscribing

```typescript
this.echoService.instance.leave(`user.${userId}`);
this.echoService.instance.leave(`restaurant.${restaurantId}`);
```

Call `this.echoService.disconnect()` on logout.

---

## Flutter Integration (pusher_channels_flutter)

### Installation

```yaml
# pubspec.yaml
dependencies:
  pusher_channels_flutter: ^2.0.0
```

### Setup

```dart
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';

class RealtimeService {
  final PusherChannelsFlutter _pusher = PusherChannelsFlutter.getInstance();

  Future<void> initialize(String bearerToken) async {
    await _pusher.init(
      apiKey: AppConfig.pusherKey,
      cluster: AppConfig.pusherCluster,
      // For Reverb:
      // host: AppConfig.reverbHost,
      // wsPort: AppConfig.reverbPort,
      // wssPort: AppConfig.reverbPort,
      authEndpoint: '${AppConfig.apiUrl}/broadcasting/auth',
      onAuthorizer: (channelName, socketId, options) async {
        final response = await http.post(
          Uri.parse('${AppConfig.apiUrl}/broadcasting/auth'),
          headers: {
            'Authorization': 'Bearer $bearerToken',
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
          body: jsonEncode({
            'channel_name': channelName,
            'socket_id': socketId,
          }),
        );
        return jsonDecode(response.body);
      },
    );

    await _pusher.connect();
  }

  Future<void> subscribeToUserChannel(int userId) async {
    await _pusher.subscribe(
      channelName: 'private-user.$userId',
      onEvent: _handleUserEvent,
    );
  }

  void _handleUserEvent(PusherEvent event) {
    switch (event.eventName) {
      case 'reservation.created':
        final data = jsonDecode(event.data ?? '{}');
        // Navigate to reservation detail or show banner
        break;

      case 'waiting_list.promoted':
        final data = jsonDecode(event.data ?? '{}');
        // Show "Table available" dialog
        break;

      case 'order.status_changed':
        final data = jsonDecode(event.data ?? '{}');
        // Update order status widget
        break;

      case 'call.started':
        final data = jsonDecode(event.data ?? '{}');
        // Push CallScreen
        break;
    }
  }

  Future<void> subscribeToRestaurantChannel(int restaurantId) async {
    await _pusher.subscribe(
      channelName: 'private-restaurant.$restaurantId',
      onEvent: _handleRestaurantEvent,
    );
  }

  void _handleRestaurantEvent(PusherEvent event) {
    switch (event.eventName) {
      case 'order.created':
        // Sound alert + update queue
        break;
      case 'order.status_changed':
        // Update order list
        break;
      case 'reservation.no_show':
        // Mark reservation row
        break;
    }
  }

  Future<void> subscribeToHallChannel(int hallId) async {
    await _pusher.subscribe(
      channelName: 'private-hall.$hallId',
      onEvent: (event) {
        if (event.eventName == 'table.status_changed') {
          final data = jsonDecode(event.data ?? '{}');
          // Update table widget color
        }
      },
    );
  }

  Future<void> disconnect() async {
    await _pusher.disconnect();
  }
}
```

---

## FCM Push Notification Handling (Flutter)

Push notifications arrive even when the app is closed. Use `firebase_messaging` to receive them.

```dart
// Foreground handler
FirebaseMessaging.onMessage.listen((RemoteMessage message) {
  final type = message.data['type'];
  switch (type) {
    case 'reservation_created':
      // Show in-app banner
      break;
    case 'order.status_changed':
      // Refresh order
      break;
    case 'waiting_list_promoted':
      // Show urgent banner
      break;
  }
});

// Background / terminated handler
FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);

// Notification tap handler (app was in background)
FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
  final type = message.data['type'];
  // Navigate based on type
});
```

### FCM `data.type` Values

| `data.type` | Description | Navigation Target |
|-------------|-------------|------------------|
| `reservation_created` | New reservation confirmed by system | `/reservations/{data.reservation_id}` |
| `reservation_confirmed` | Staff confirmed the reservation | `/reservations/{data.reservation_id}` |
| `reservation_cancelled` | Reservation was cancelled | `/reservations` |
| `reservation_reminder` | Upcoming reservation reminder | `/reservations/{data.reservation_id}` |
| `waiting_list_promoted` | Customer reached front of waiting list | `/waiting-list/{data.entry_id}` |
| `payment_confirmed` | Payment processed successfully | `/orders/{data.payment_id}` |

---

## Dual-Delivery Deduplication

Some events arrive via both FCM push (when background) and Pusher realtime (when foreground). To prevent duplicate UI actions, track handled event IDs:

```dart
final Set<String> _handledEventIds = {};

void handleEvent(String type, String resourceId, VoidCallback action) {
  final key = '$type:$resourceId';
  if (_handledEventIds.contains(key)) return;
  _handledEventIds.add(key);
  action();
  // Clear after a short window to allow future events of same type/resource
  Future.delayed(const Duration(seconds: 5), () => _handledEventIds.remove(key));
}
```

---

## Connection Lifecycle

| App State | Action |
|-----------|--------|
| Login | `initialize(token)` + `subscribe()` |
| Token refresh | `disconnect()` then `initialize(newToken)` |
| Logout | Deregister FCM token → `disconnect()` |
| App resume from background | Reconnect if `pusher.connectionState != connected` |

---

## Environment Configuration

### Angular (`environment.ts`)

```typescript
export const environment = {
  apiUrl: 'https://api.velora.app/api/v1',
  pusherKey: 'YOUR_KEY',
  pusherCluster: 'mt1',
  // reverbHost: 'reverb.velora.app',
  // reverbPort: 443,
};
```

### Flutter (`app_config.dart`)

```dart
class AppConfig {
  static const String apiUrl = 'https://api.velora.app/api/v1';
  static const String pusherKey = 'YOUR_KEY';
  static const String pusherCluster = 'mt1';
}
```
