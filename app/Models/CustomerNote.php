<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerNote extends Model {
    protected $fillable = ['customer_id','restaurant_id','added_by','note'];
    public function customer(): BelongsTo   { return $this->belongsTo(User::class,'customer_id'); }
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function addedBy(): BelongsTo    { return $this->belongsTo(User::class,'added_by'); }
}
