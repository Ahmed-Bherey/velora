<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuIngredient extends Model {
    protected $fillable = ['menu_item_id','name','is_removable','is_allergen'];
    protected $casts = ['is_removable'=>'boolean','is_allergen'=>'boolean'];
    public function item(): BelongsTo { return $this->belongsTo(MenuItem::class,'menu_item_id'); }
}
