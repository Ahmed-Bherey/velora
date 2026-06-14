<?php

namespace App\Http\Controllers\Api\V1\WaitingList;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\WaitingListEntry;
use App\Services\WaitingListService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WaitingListController extends Controller
{
    public function __construct(private readonly WaitingListService $waitingListService) {}

    public function status(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => ['required', 'integer', 'exists:restaurant_branches,id'],
            'date'      => ['required', 'date'],
        ]);

        $status = $this->waitingListService->getQueueStatus($request->branch_id, $request->date);
        return ApiResponse::success($status, 'Queue status retrieved.');
    }

    public function join(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id'  => ['required', 'integer', 'exists:restaurant_branches,id'],
            'date'       => ['required', 'date', 'after_or_equal:today'],
            'party_size' => ['required', 'integer', 'min:1', 'max:20'],
            'notes'      => ['nullable', 'string', 'max:500'],
        ]);

        $entry = $this->waitingListService->join(
            $request->user(),
            $data['branch_id'],
            $data['date'],
            $data['party_size'],
            $data['notes'] ?? null
        );

        return ApiResponse::created($entry, 'You have joined the waiting list. Position: ' . $entry->position);
    }

    public function cancel(Request $request, WaitingListEntry $entry): JsonResponse
    {
        if ($entry->customer_id !== $request->user()->id && !$request->user()->hasRole('super-admin')) {
            return ApiResponse::forbidden();
        }

        $updated = $this->waitingListService->cancel($entry);
        return ApiResponse::success($updated, 'Waiting list entry cancelled.');
    }

    public function promoteNext(Request $request): JsonResponse
    {
        $data = $request->validate([
            'waiting_list_id' => ['required', 'integer', 'exists:waiting_lists,id'],
            'party_size'      => ['required', 'integer', 'min:1'],
        ]);

        $waitingList = \App\Models\WaitingList::with('branch.restaurant')->findOrFail($data['waiting_list_id']);
        $this->authorize('update', $waitingList->branch->restaurant);

        $entry = $this->waitingListService->promoteNext($data['waiting_list_id'], $data['party_size']);

        if (!$entry) {
            return ApiResponse::success(null, 'No suitable customers in the queue.');
        }

        return ApiResponse::success($entry->load('customer:id,name,phone'), 'Customer notified.');
    }
}
