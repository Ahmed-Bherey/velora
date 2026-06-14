<?php

namespace App\Models;

use App\Enums\PlanTier;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'tier', 'price_monthly', 'price_yearly',
        'max_branches', 'max_tables', 'max_users', 'features', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'tier'          => PlanTier::class,
        'features'      => 'array',
        'is_active'     => 'boolean',
        'price_monthly' => 'float',
        'price_yearly'  => 'float',
    ];

    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }
}
