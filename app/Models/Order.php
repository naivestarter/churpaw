<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'New',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'number', 'status', 'name', 'email', 'phone', 'address', 'address2', 'city', 'region', 'postal_code', 'country',
        'notes', 'payment_method', 'subtotal', 'discount_total', 'shipping', 'total', 'ip',
    ];

    protected function casts(): array
    {
        return ['subtotal' => 'float', 'discount_total' => 'float', 'shipping' => 'float', 'total' => 'float'];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? Str::headline($this->status);
    }

    /** CP-YYMMDD-NNNN, unique. */
    public static function newNumber(): string
    {
        do {
            $number = 'CP-'.now()->format('ymd').'-'.random_int(1000, 9999);
        } while (static::where('number', $number)->exists());

        return $number;
    }
}
