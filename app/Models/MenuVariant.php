<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuVariant extends Model {
    protected $fillable = ['menu_item_id','name','price','is_default','is_active','sort_order'];
    protected $casts = ['price'=>'float','is_default'=>'boolean','is_active'=>'boolean'];
    public function item(): BelongsTo { return $this->belongsTo(MenuItem::class,'menu_item_id'); }
}
