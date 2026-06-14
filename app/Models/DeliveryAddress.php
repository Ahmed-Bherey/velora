<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAddress extends Model {
    protected $fillable = ['customer_id','label','address_line_1','address_line_2','city','area','latitude','longitude','is_default'];
    protected $casts = ['latitude'=>'float','longitude'=>'float','is_default'=>'boolean'];
    public function customer(): BelongsTo { return $this->belongsTo(User::class,'customer_id'); }
}
