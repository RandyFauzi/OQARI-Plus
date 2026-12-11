<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'batch_no',
        'batch_request_id',
        'status',
        'product_id',
        'quantity',
        'voided_quantity',
        'unit_price',
        'product_name',
        'discount_amount',
        'tax_amount',
        'subtotal',
        'merchant_fee_amount',
        'voided_amount',
        'voided_at',
        'voided_by',
        'notes',
        'variant_id',
        'variant_name',
        'modifiers',
        'cogs_total',
        'serving_type',
    ];

    protected static function booted(): void
    {
        static::creating(function (OrderItem $item): void {
            if (Schema::hasColumn('order_items', 'price')) {
                if (isset($item->unit_price) && ! isset($item->price)) {
                    $item->price = $item->unit_price;
                }
            } else {
                unset($item->attributes['price']);
            }
        });
    }

    protected $hidden = ['batch_request_id', 'stock_posted_at'];

    protected $casts = [
        'batch_no' => 'integer',
        'modifiers' => 'array',
        'voided_quantity' => 'decimal:3',
        'voided_amount' => 'decimal:2',
        'voided_at' => 'datetime',
    ];

    public function remainingQuantity(): float
    {
        return max(0.0, round((float) $this->quantity - (float) ($this->voided_quantity ?? 0), 3));
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
