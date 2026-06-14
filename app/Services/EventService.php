<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class EventService
{
    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Event::with(['restaurant:id,name,logo', 'branch:id,name,address'])
            ->where('is_active', true)
            ->where('starts_at', '>=', now());

        if (!empty($filters['restaurant_id'])) $query->where('restaurant_id', $filters['restaurant_id']);
        if (!empty($filters['type']))          $query->where('type', $filters['type']);
        if (!empty($filters['branch_id']))     $query->where('branch_id', $filters['branch_id']);

        return $query->orderBy('starts_at')->paginate($perPage);
    }

    public function create(Restaurant $restaurant, array $data): Event
    {
        return $restaurant->events()->create($data);
    }

    public function update(Event $event, array $data): Event
    {
        $event->update($data);
        return $event->fresh();
    }

    public function delete(Event $event): bool
    {
        return $event->delete();
    }

    public function register(User $customer, Event $event, int $guestCount = 1): EventRegistration
    {
        if (!$event->hasAvailableSpots()) {
            throw ValidationException::withMessages(['event_id' => ['This event is fully booked.']]);
        }

        $existing = EventRegistration::where('event_id', $event->id)
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['cancelled'])
            ->first();

        if ($existing) {
            throw ValidationException::withMessages(['event_id' => ['You are already registered for this event.']]);
        }

        $registration = EventRegistration::create([
            'event_id'    => $event->id,
            'customer_id' => $customer->id,
            'guest_count' => $guestCount,
            'total_paid'  => $event->ticket_price * $guestCount,
            'status'      => 'registered',
        ]);

        $event->increment('registered_count', $guestCount);

        return $registration->load(['event:id,name,starts_at', 'customer:id,name']);
    }

    public function cancelRegistration(EventRegistration $registration): EventRegistration
    {
        $registration->update(['status' => 'cancelled']);
        $registration->event->decrement('registered_count', $registration->guest_count);
        return $registration->fresh();
    }
}
