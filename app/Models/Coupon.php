<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'restaurant_id','code','name','description','discount_type','discount_value',
        'max_discount_amount','minimum_order_amount','usage_limit','usage_per_customer',
        'used_count','is_active','starts_at','expires_at',
    ];

    protected $casts = [
        'discount_type'         => DiscountType::class,
        'discount_value'        => 'float',
        'max_discount_amount'   => 'float',
        'minimum_order_amount'  => 'float',
        'is_active'             => 'boolean',
        'starts_at'             => 'datetime',
        'expires_at'            => 'datetime',
    ];

    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function usages(): HasMany       { return $this->hasMany(CouponUsage::class); }

    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->starts_at && $this->starts_at->isFuture()) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) return false;
        return true;
    }

    public function calculateDiscount(float $orderTotal): float
    {
        if ($this->discount_type === DiscountType::PERCENTAGE) {
            $discount = $orderTotal * ($this->discount_value / 100);
            if ($this->max_discount_amount) {
                $discount = min($discount, $this->max_discount_amount);
            }
            return $discount;
        }
        return min($this->discount_value, $orderTotal);
    }
}
