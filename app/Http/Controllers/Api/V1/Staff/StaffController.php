<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staffService) {}

    public function index(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $staff = $this->staffService->list(
            $restaurant,
            $request->only(['branch_id', 'role', 'is_active']),
            $request->integer('per_page', 20)
        );

        return ApiResponse::success($staff, 'Staff list retrieved.');
    }

    public function assign(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'user_id'    => ['required', 'integer', 'exists:users,id'],
            'branch_id'  => ['nullable', 'integer', 'exists:restaurant_branches,id'],
            'staff_role' => ['required', 'in:waiter,cashier,kitchen_staff,receptionist,manager'],
            'employee_id'=> ['nullable', 'string'],
            'phone'      => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
        ]);

        $user    = User::findOrFail($data['user_id']);
        $profile = $this->staffService->assignStaff($user, $restaurant, $data);

        return ApiResponse::created($profile->load('user:id,name,email'), 'Staff assigned.');
    }

    public function update(Request $request, Restaurant $restaurant, StaffProfile $staff): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'branch_id'  => ['nullable', 'integer'],
            'staff_role' => ['nullable', 'string'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->staffService->updateStaff($staff, $data), 'Staff updated.');
    }

    public function remove(Request $request, Restaurant $restaurant, StaffProfile $staff): JsonResponse
    {
        $this->authorize('update', $restaurant);
        $this->staffService->removeStaff($staff);
        return ApiResponse::noContent('Staff deactivated.');
    }

    public function createShift(Request $request, StaffProfile $staff): JsonResponse
    {
        $this->authorize('update', $staff->restaurant);

        $data = $request->validate([
            'branch_id'  => ['nullable', 'integer'],
            'shift_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'notes'      => ['nullable', 'string'],
        ]);

        $shift = $this->staffService->createShift($staff, $data);
        return ApiResponse::created($shift, 'Shift scheduled.');
    }

    public function shifts(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => ['required', 'integer', 'exists:restaurant_branches,id'],
            'date'      => ['required', 'date'],
        ]);

        $branch = \App\Models\RestaurantBranch::findOrFail($request->branch_id);
        $this->authorize('update', $branch->restaurant);

        $shifts = $this->staffService->getBranchShifts($request->branch_id, $request->date);
        return ApiResponse::success($shifts, 'Shifts retrieved.');
    }
}
