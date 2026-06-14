<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaitingList extends Model {
    protected $fillable = ['branch_id','hall_id','date','is_active'];
    protected $casts = ['date'=>'date:Y-m-d','is_active'=>'boolean'];
    public function branch(): BelongsTo    { return $this->belongsTo(RestaurantBranch::class,'branch_id'); }
    public function entries(): HasMany     { return $this->hasMany(WaitingListEntry::class); }
    public function activeEntries(): HasMany { return $this->hasMany(WaitingListEntry::class)->where('status','waiting')->orderBy('position'); }
}
