<?php namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Invoice extends Model {
    use SoftDeletes;
    protected $fillable = [
        'invoice_number', 'customer_id', 'order_id', 'reservation_id', 'payment_id',
        'subtotal', 'tax', 'discount', 'delivery_fee', 'total',
        'currency', 'status', 'issued_at', 'due_at',
    ];
    protected $casts = [
        'subtotal'     => 'float',
        'tax'          => 'float',
        'discount'     => 'float',
        'delivery_fee' => 'float',
        'total'        => 'float',
        'issued_at'    => 'datetime',
        'due_at'       => 'datetime',
    ];
    protected static function boot(): void {
        parent::boot();
        static::creating(fn ($i) => $i->invoice_number ??= 'INV-' . strtoupper(Str::random(10)));
    }
    public function customer(): BelongsTo    { return $this->belongsTo(User::class, 'customer_id'); }
    public function order(): BelongsTo       { return $this->belongsTo(Order::class); }
    public function reservation(): BelongsTo { return $this->belongsTo(Reservation::class); }
    public function payment(): BelongsTo     { return $this->belongsTo(Payment::class); }
}
