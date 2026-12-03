<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'product_id', 'name', 'image', 'unit_price', 'original_price', 'discount_percent', 'quantity', 'line_total'];

    protected function casts(): array
    {
        return ['unit_price' => 'float', 'original_price' => 'float', 'discount_percent' => 'float', 'line_total' => 'float'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
