<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'restaurant_id', 'branch_id', 'name', 'description', 'type',
        'image', 'starts_at', 'ends_at', 'ticket_price',
        'max_attendees', 'registered_count', 'is_active',
    ];

    protected $casts = [
        'starts_at'     => 'datetime',
        'ends_at'       => 'datetime',
        'ticket_price'  => 'float',
        'is_active'     => 'boolean',
    ];

    public function restaurant(): BelongsTo  { return $this->belongsTo(Restaurant::class); }
    public function branch(): BelongsTo      { return $this->belongsTo(RestaurantBranch::class, 'branch_id'); }
    public function registrations(): HasMany { return $this->hasMany(EventRegistration::class); }

    public function hasAvailableSpots(): bool
    {
        return !$this->max_attendees || $this->registered_count < $this->max_attendees;
    }
}
