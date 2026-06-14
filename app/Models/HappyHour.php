<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HappyHour extends Model {
    protected $fillable = ['restaurant_id','name','discount_type','discount_value','days_of_week','start_time','end_time','is_active','starts_at','expires_at'];
    protected $casts = ['days_of_week'=>'array','is_active'=>'boolean','starts_at'=>'datetime','expires_at'=>'datetime'];
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function isActiveNow(): bool {
        $now = now();
        $day = strtolower($now->englishDayOfWeek);
        if (!in_array($day, $this->days_of_week)) return false;
        return $now->format('H:i') >= $this->start_time && $now->format('H:i') <= $this->end_time;
    }
}
