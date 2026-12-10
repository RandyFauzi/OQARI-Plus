<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'shop_id',
        'payment_method',
        'amount',
        'refunded_amount',
        'refund_status',
        'reference_number',

        'cancelled_at',
        'cancelled_by',
        'cancellation_reason', ];

    protected $casts = [
        'paid_at' => 'datetime',
        'refunded_amount' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
