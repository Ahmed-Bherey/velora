<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitingListEntry extends Model {
    protected $fillable = ['waiting_list_id','customer_id','reservation_id','position','party_size','estimated_wait_minutes','status','notified_at','seated_at','notes'];
    protected $casts = ['notified_at'=>'datetime','seated_at'=>'datetime'];
    public function waitingList(): BelongsTo  { return $this->belongsTo(WaitingList::class); }
    public function customer(): BelongsTo    { return $this->belongsTo(User::class,'customer_id'); }
    public function reservation(): BelongsTo { return $this->belongsTo(Reservation::class); }
}
