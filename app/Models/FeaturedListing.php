<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeaturedListing extends Model {
    protected $fillable = ['restaurant_id','type','priority','daily_budget','starts_at','ends_at','is_active'];
    protected $casts = ['starts_at'=>'datetime','ends_at'=>'datetime','is_active'=>'boolean','daily_budget'=>'float'];
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
}
