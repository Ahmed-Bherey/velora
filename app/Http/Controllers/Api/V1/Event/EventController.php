<?php

namespace App\Http\Controllers\Api\V1\Event;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Restaurant;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct(private readonly EventService $eventService) {}

    public function index(Request $request): JsonResponse
    {
        $events = $this->eventService->list(
            $request->only(['restaurant_id', 'branch_id', 'type']),
            $request->integer('per_page', 15)
        );
        return ApiResponse::success($events, 'Events retrieved.');
    }

    public function show(Event $event): JsonResponse
    {
        $event->load(['restaurant:id,name,logo', 'branch:id,name,address']);
        return ApiResponse::success($event, 'Event retrieved.');
    }

    public function store(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'branch_id'     => ['required', 'integer', 'exists:restaurant_branches,id'],
            'type'          => ['required', 'in:live_music,football_match,birthday_package,corporate,other'],
            'image'         => ['nullable', 'image', 'max:3072'],
            'starts_at'     => ['required', 'date', 'after:now'],
            'ends_at'       => ['required', 'date', 'after:starts_at'],
            'ticket_price'  => ['nullable', 'numeric', 'min:0'],
            'max_attendees' => ['nullable', 'integer', 'min:1'],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        if (!empty($data['image']) && $data['image'] instanceof \Illuminate\Http\UploadedFile) {
            $data['image'] = $data['image']->store('events', 'public');
        }

        $event = $this->eventService->create($restaurant, $data);
        return ApiResponse::created($event, 'Event created.');
    }

    public function update(Request $request, Restaurant $restaurant, Event $event): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'name'          => ['sometimes', 'string'],
            'description'   => ['nullable', 'string'],
            'starts_at'     => ['sometimes', 'date'],
            'ends_at'       => ['sometimes', 'date'],
            'ticket_price'  => ['nullable', 'numeric'],
            'max_attendees' => ['nullable', 'integer'],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->eventService->update($event, $data), 'Event updated.');
    }

    public function destroy(Request $request, Restaurant $restaurant, Event $event): JsonResponse
    {
        $this->authorize('update', $restaurant);
        $this->eventService->delete($event);
        return ApiResponse::noContent('Event deleted.');
    }

    public function register(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate(['guest_count' => ['nullable', 'integer', 'min:1', 'max:20']]);

        $registration = $this->eventService->register(
            $request->user(),
            $event,
            $data['guest_count'] ?? 1
        );

        return ApiResponse::created($registration, 'Registered for event successfully.');
    }

    public function cancelRegistration(Request $request, EventRegistration $registration): JsonResponse
    {
        if ($registration->customer_id !== $request->user()->id) {
            return ApiResponse::forbidden();
        }

        $updated = $this->eventService->cancelRegistration($registration);
        return ApiResponse::success($updated, 'Registration cancelled.');
    }

    public function myRegistrations(Request $request): JsonResponse
    {
        $registrations = EventRegistration::where('customer_id', $request->user()->id)
            ->with(['event:id,name,starts_at,ends_at,type,image,ticket_price'])
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($registrations, 'Your event registrations retrieved.');
    }
}
