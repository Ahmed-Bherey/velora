<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model {
    protected $fillable = ['payment_id','amount','reason','status','gateway_refund_id','processed_at'];
    protected $casts = ['amount'=>'float','processed_at'=>'datetime'];
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
}
