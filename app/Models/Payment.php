<?php

namespace App\Models;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Payment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'payment_number', 'customer_id', 'order_id', 'reservation_id',
        'amount', 'currency', 'gateway', 'status',
        'gateway_transaction_id', 'gateway_response', 'failure_reason', 'paid_at',
    ];

    protected $casts = [
        'amount'           => 'float',
        'gateway'          => PaymentGateway::class,
        'status'           => PaymentStatus::class,
        'gateway_response' => 'array',
        'paid_at'          => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(fn ($p) => $p->payment_number ??= 'PAY-' . strtoupper(Str::random(12)));
    }

    public function customer(): BelongsTo   { return $this->belongsTo(User::class, 'customer_id'); }
    public function order(): BelongsTo      { return $this->belongsTo(Order::class); }
    public function reservation(): BelongsTo{ return $this->belongsTo(Reservation::class); }
    public function logs(): HasMany         { return $this->hasMany(PaymentLog::class); }
    public function refunds(): HasMany      { return $this->hasMany(Refund::class); }
    public function invoice(): HasOne       { return $this->hasOne(Invoice::class); }

    public function log(string $event, array $payload = []): void
    {
        $this->logs()->create(['event' => $event, 'payload' => $payload]);
    }
}
