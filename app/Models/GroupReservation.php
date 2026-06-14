<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class GroupReservation extends Model
{
    protected $fillable = [
        'customer_id', 'restaurant_id', 'branch_id', 'name', 'description',
        'reservation_date', 'start_time', 'end_time', 'guest_count',
        'deposit_amount', 'status', 'special_requests',
    ];

    protected $casts = [
        'reservation_date' => 'date',
        'deposit_amount'   => 'float',
    ];

    public function customer(): BelongsTo    { return $this->belongsTo(User::class, 'customer_id'); }
    public function restaurant(): BelongsTo  { return $this->belongsTo(Restaurant::class); }
    public function branch(): BelongsTo      { return $this->belongsTo(RestaurantBranch::class, 'branch_id'); }
    public function tables(): BelongsToMany  { return $this->belongsToMany(Table::class, 'group_reservation_tables'); }
}
