<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code', 'tracking_token', 'customer_id', 'user_id', 'event_date', 'event_time',
        'delivery_address', 'status', 'total_amount', 'total_hpp', 'stock_deducted_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'stock_deducted_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'total_hpp' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
