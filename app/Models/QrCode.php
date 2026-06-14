<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class QrCode extends Model
{
    protected $fillable = [
        'uuid', 'restaurant_id', 'branch_id', 'hall_id', 'table_id',
        'reservation_id', 'type', 'qr_image_path', 'is_active', 'expires_at', 'scan_count',
    ];

    protected $casts = ['is_active' => 'boolean', 'expires_at' => 'datetime'];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(fn ($q) => $q->uuid ??= (string) Str::uuid());
    }

    public function restaurant(): BelongsTo   { return $this->belongsTo(Restaurant::class); }
    public function table(): BelongsTo        { return $this->belongsTo(Table::class); }
    public function reservation(): BelongsTo  { return $this->belongsTo(Reservation::class); }

    public function isValid(): bool
    {
        return $this->is_active && (!$this->expires_at || $this->expires_at->isFuture());
    }

    public function incrementScan(): void
    {
        $this->increment('scan_count');
    }
}
