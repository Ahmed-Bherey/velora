<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number', 'customer_id', 'restaurant_id', 'branch_id',
        'reservation_id', 'table_id', 'type', 'status',
        'subtotal', 'discount_amount', 'tax_amount', 'delivery_fee', 'total',
        'coupon_code', 'notes', 'cancellation_reason', 'cancelled_at',
        'accepted_at', 'ready_at', 'completed_at',
    ];

    protected $casts = [
        'status'       => OrderStatus::class,
        'type'         => OrderType::class,
        'subtotal'     => 'float',
        'discount_amount' => 'float',
        'tax_amount'   => 'float',
        'delivery_fee' => 'float',
        'total'        => 'float',
        'cancelled_at' => 'datetime',
        'accepted_at'  => 'datetime',
        'ready_at'     => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-' . strtoupper(Str::random(10));
            }
        });
    }

    public function customer(): BelongsTo       { return $this->belongsTo(User::class, 'customer_id'); }
    public function restaurant(): BelongsTo     { return $this->belongsTo(Restaurant::class); }
    public function branch(): BelongsTo         { return $this->belongsTo(RestaurantBranch::class, 'branch_id'); }
    public function reservation(): BelongsTo    { return $this->belongsTo(Reservation::class); }
    public function table(): BelongsTo          { return $this->belongsTo(Table::class); }
    public function items(): HasMany            { return $this->hasMany(OrderItem::class); }
    public function statusHistories(): HasMany  { return $this->hasMany(OrderStatusHistory::class); }
    public function payments(): HasMany         { return $this->hasMany(Payment::class); }

    public function scopeActive($q)             { return $q->whereIn('status', ['pending','accepted','preparing','ready','served']); }

    public function recalculateTotals(): void
    {
        $subtotal = $this->items()->sum('total_price');
        $tax      = round($subtotal * 0.14, 2); // 14% VAT example
        $this->update([
            'subtotal'   => $subtotal,
            'tax_amount' => $tax,
            'total'      => $subtotal + $tax - $this->discount_amount + $this->delivery_fee,
        ]);
    }
}
