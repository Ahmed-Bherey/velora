<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RestaurantBranch extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'restaurant_branches';

    protected $fillable = [
        'restaurant_id',
        'name',
        'address',
        'phone',
        'latitude',
        'longitude',
        'working_hours',
        'is_active',
    ];

    protected $casts = [
        'working_hours' => 'array',
        'latitude'      => 'float',
        'longitude'     => 'float',
        'is_active'     => 'boolean',
    ];

    // Relationships

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function halls(): HasMany
    {
        return $this->hasMany(Hall::class, 'branch_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'branch_id');
    }

    // Scopes

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
