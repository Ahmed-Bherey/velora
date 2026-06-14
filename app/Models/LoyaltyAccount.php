<?php

namespace App\Models;

use App\Enums\MembershipTier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyAccount extends Model
{
    protected $fillable = [
        'customer_id', 'total_points', 'available_points', 'lifetime_points', 'tier',
    ];

    protected $casts = ['tier' => MembershipTier::class];

    public function customer(): BelongsTo      { return $this->belongsTo(User::class, 'customer_id'); }
    public function transactions(): HasMany    { return $this->hasMany(LoyaltyTransaction::class); }

    public function addPoints(int $points, string $type = 'earned', string $description = '', ?int $orderId = null): LoyaltyTransaction
    {
        $this->increment('total_points', $points);
        $this->increment('available_points', $points);
        $this->increment('lifetime_points', $points);
        $this->updateTier();

        return $this->transactions()->create([
            'type'          => $type,
            'points'        => $points,
            'balance_after' => $this->available_points,
            'description'   => $description,
            'order_id'      => $orderId,
        ]);
    }

    public function redeemPoints(int $points): LoyaltyTransaction
    {
        if ($points > $this->available_points) {
            throw new \InvalidArgumentException('Insufficient loyalty points.');
        }

        $this->decrement('available_points', $points);

        return $this->transactions()->create([
            'type'          => 'redeemed',
            'points'        => -$points,
            'balance_after' => $this->available_points,
            'description'   => 'Points redeemed',
        ]);
    }

    public function updateTier(): void
    {
        $this->update(['tier' => MembershipTier::forPoints($this->lifetime_points)]);
    }
}
