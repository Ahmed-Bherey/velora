<?php namespace App\Models;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model {
    protected $fillable = ['restaurant_id','plan_id','status','billing_cycle','amount','trial_ends_at','current_period_start','current_period_end','cancelled_at'];
    protected $casts = ['status'=>SubscriptionStatus::class,'amount'=>'float','trial_ends_at'=>'datetime','current_period_start'=>'datetime','current_period_end'=>'datetime','cancelled_at'=>'datetime'];
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function plan(): BelongsTo       { return $this->belongsTo(Plan::class); }
    public function isActive(): bool        { return in_array($this->status, [SubscriptionStatus::ACTIVE, SubscriptionStatus::TRIALING]); }
}
