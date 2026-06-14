<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuAvailability extends Model {
    protected $table = 'menu_availability';
    protected $fillable = ['menu_item_id','day_of_week','start_time','end_time'];
    public function item(): BelongsTo { return $this->belongsTo(MenuItem::class,'menu_item_id'); }
}
