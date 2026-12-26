<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'menu_item_id', 'quantity', 'unit_price', 'unit_hpp', 'subtotal', 'subtotal_hpp'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'unit_hpp' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'subtotal_hpp' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
