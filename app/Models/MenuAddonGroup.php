<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuAddonGroup extends Model {
    protected $fillable = ['menu_item_id','name','is_required','min_selections','max_selections','sort_order'];
    protected $casts = ['is_required'=>'boolean'];
    public function item(): BelongsTo    { return $this->belongsTo(MenuItem::class,'menu_item_id'); }
    public function addons(): HasMany    { return $this->hasMany(MenuAddon::class,'addon_group_id'); }
}
