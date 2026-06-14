<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reward extends Model {
    protected $fillable = ['name','description','points_required','reward_type','discount_value','menu_item_id','is_active','expires_at'];
    protected $casts = ['discount_value'=>'float','is_active'=>'boolean','expires_at'=>'datetime'];
    public function menuItem(): BelongsTo { return $this->belongsTo(MenuItem::class); }
}
