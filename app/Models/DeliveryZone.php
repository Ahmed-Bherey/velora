<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryZone extends Model {
    protected $fillable = ['branch_id','name','radius_km','delivery_fee','minimum_order','estimated_minutes','is_active'];
    protected $casts = ['radius_km'=>'float','delivery_fee'=>'float','minimum_order'=>'float','is_active'=>'boolean'];
    public function branch(): BelongsTo { return $this->belongsTo(RestaurantBranch::class,'branch_id'); }
}
