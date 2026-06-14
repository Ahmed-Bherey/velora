<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemAddon extends Model {
    protected $fillable = ['order_item_id','addon_id','quantity','price'];
    protected $casts = ['price'=>'float'];
    public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
    public function addon(): BelongsTo     { return $this->belongsTo(MenuAddon::class,'addon_id'); }
}
