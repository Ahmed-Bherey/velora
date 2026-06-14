<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BirthdayOffer extends Model {
    protected $fillable = ['restaurant_id','name','discount_type','discount_value','valid_days_before','valid_days_after','is_active'];
    protected $casts = ['discount_value'=>'float','is_active'=>'boolean'];
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
}
