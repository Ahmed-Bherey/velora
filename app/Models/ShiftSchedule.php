<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftSchedule extends Model {
    protected $fillable = ['staff_profile_id','branch_id','shift_date','start_time','end_time','status','notes'];
    protected $casts = ['shift_date'=>'date'];
    public function staffProfile(): BelongsTo { return $this->belongsTo(StaffProfile::class); }
    public function branch(): BelongsTo       { return $this->belongsTo(RestaurantBranch::class,'branch_id'); }
}
