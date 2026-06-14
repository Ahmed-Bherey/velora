<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\Restaurant;
use App\Models\ShiftSchedule;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class StaffService
{
    public function list(Restaurant $restaurant, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = StaffProfile::with(['user:id,name,email', 'branch:id,name'])
            ->where('restaurant_id', $restaurant->id);

        if (!empty($filters['branch_id'])) $query->where('branch_id', $filters['branch_id']);
        if (!empty($filters['role']))      $query->where('staff_role', $filters['role']);
        if (isset($filters['is_active']))  $query->where('is_active', (bool) $filters['is_active']);

        return $query->paginate($perPage);
    }

    public function assignStaff(User $user, Restaurant $restaurant, array $data): StaffProfile
    {
        return StaffProfile::updateOrCreate(
            ['user_id' => $user->id, 'restaurant_id' => $restaurant->id],
            [
                'branch_id'   => $data['branch_id'] ?? null,
                'staff_role'  => StaffRole::from($data['staff_role']),
                'employee_id' => $data['employee_id'] ?? null,
                'phone'       => $data['phone'] ?? null,
                'start_date'  => $data['start_date'] ?? today(),
                'is_active'   => true,
            ]
        );
    }

    public function updateStaff(StaffProfile $profile, array $data): StaffProfile
    {
        $profile->update($data);
        return $profile->fresh()->load('user:id,name,email');
    }

    public function removeStaff(StaffProfile $profile): void
    {
        $profile->update(['is_active' => false]);
    }

    public function createShift(StaffProfile $staff, array $data): ShiftSchedule
    {
        return $staff->shifts()->create([
            'branch_id'  => $data['branch_id'] ?? $staff->branch_id,
            'shift_date' => $data['shift_date'],
            'start_time' => $data['start_time'],
            'end_time'   => $data['end_time'],
            'status'     => 'scheduled',
            'notes'      => $data['notes'] ?? null,
        ]);
    }

    public function getBranchShifts(int $branchId, string $date)
    {
        return ShiftSchedule::with(['staffProfile.user:id,name'])
            ->where('branch_id', $branchId)
            ->where('shift_date', $date)
            ->orderBy('start_time')
            ->get();
    }
}
