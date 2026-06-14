<?php

namespace App\Models;

use App\Enums\TableShape;
use App\Enums\TableStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Table extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'hall_id',
        'name',
        'capacity',
        'shape',
        'x_position',
        'y_position',
        'width',
        'height',
        'rotation',
        'is_vip',
        'status',
    ];

    protected $casts = [
        'capacity'   => 'integer',
        'x_position' => 'float',
        'y_position' => 'float',
        'width'      => 'float',
        'height'     => 'float',
        'rotation'   => 'float',
        'is_vip'     => 'boolean',
        'shape'      => TableShape::class,
        'status'     => TableStatus::class,
    ];

    // Relationships

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    // Scopes

    public function scopeAvailable($query)
    {
        return $query->where('status', TableStatus::AVAILABLE);
    }

    public function scopeByCapacity($query, int $capacity)
    {
        return $query->where('capacity', '>=', $capacity);
    }

    public function scopeVip($query, bool $isVip = true)
    {
        return $query->where('is_vip', $isVip);
    }

    // Helpers

    public function isAvailable(): bool
    {
        return $this->status->isBookable();
    }
}
