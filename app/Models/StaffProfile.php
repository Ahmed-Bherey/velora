<?php

namespace App\Models;

use App\Enums\StaffRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffProfile extends Model
{
    protected $fillable = [
        'user_id', 'restaurant_id', 'branch_id', 'staff_role',
        'employee_id', 'phone', 'start_date', 'is_active',
    ];

    protected $casts = [
        'staff_role' => StaffRole::class,
        'start_date' => 'date',
        'is_active'  => 'boolean',
    ];

    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function branch(): BelongsTo     { return $this->belongsTo(RestaurantBranch::class, 'branch_id'); }
    public function shifts(): HasMany       { return $this->hasMany(ShiftSchedule::class); }

    public function scopeActive($q)         { return $q->where('is_active', true); }
    public function scopeRole($q, StaffRole $role) { return $q->where('staff_role', $role); }
}
