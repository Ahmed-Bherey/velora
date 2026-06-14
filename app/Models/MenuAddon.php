<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuAddon extends Model {
    protected $fillable = ['addon_group_id','name','price','is_active','sort_order'];
    protected $casts = ['price'=>'float','is_active'=>'boolean'];
    public function group(): BelongsTo { return $this->belongsTo(MenuAddonGroup::class,'addon_group_id'); }
}
