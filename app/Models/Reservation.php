<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'restaurant_id',
        'branch_id',
        'hall_id',
        'table_id',
        'reservation_date',
        'start_time',
        'end_time',
        'guest_count',
        'status',
        'special_requests',
        'confirmation_code',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'reservation_date' => 'date:Y-m-d',
        'cancelled_at'     => 'datetime',
        'guest_count'      => 'integer',
        'status'           => ReservationStatus::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Reservation $reservation) {
            if (empty($reservation->confirmation_code)) {
                $reservation->confirmation_code = strtoupper(Str::random(8));
            }
        });
    }

    // Relationships

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(RestaurantBranch::class, 'branch_id');
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(ReservationGuest::class);
    }

    // Scopes

    public function scopeActive($query)
    {
        return $query->whereIn('status', ReservationStatus::blockingStatuses());
    }

    public function scopeForDate($query, string $date)
    {
        return $query->where('reservation_date', $date);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('reservation_date', '>=', today())
                     ->whereIn('status', [ReservationStatus::PENDING->value, ReservationStatus::CONFIRMED->value]);
    }

    // Helpers

    public function canBeCancelled(): bool
    {
        return $this->status->canBeCancelled();
    }

    public function canBeConfirmed(): bool
    {
        return $this->status->canBeConfirmed();
    }

    public function canCheckIn(): bool
    {
        return $this->status->canCheckIn();
    }
}
