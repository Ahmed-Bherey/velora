<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model {
    protected $fillable = ['event_id','customer_id','reservation_id','guest_count','total_paid','status'];
    protected $casts = ['total_paid'=>'float'];
    public function event(): BelongsTo       { return $this->belongsTo(Event::class); }
    public function customer(): BelongsTo    { return $this->belongsTo(User::class,'customer_id'); }
    public function reservation(): BelongsTo { return $this->belongsTo(Reservation::class); }
}
