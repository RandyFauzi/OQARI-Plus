<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToBranch, BelongsToShop;

    public const StaticQrisChannel = 'qris_static';

    protected $fillable = [
        'shop_id',
        'checkout_request_id',
        'qr_request_id',
        'table_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'payment_method',
        'payment_channel',
        'payment_qr_path',
        'subtotal',
        'discount_amount',
        'voucher_code',
        'discount_reason',
        'tax_amount',
        'service_charge_amount',
        'rounding',
        'grand_total',
        'amount_paid',
        'change_amount',
        'order_status',
        'payment_status',
        'fulfillment_type',
        'payment_reference',
        'paid_at',
        'offline_created_at',
        'synced_at',
        'local_receipt_no',

        'total_cogs',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason', ];

    protected $hidden = ['qr_request_id', 'payment_qr_path'];

    protected $casts = [
        'paid_at' => 'datetime',
        'offline_created_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function isAwaitingStaticQrisPayment(): bool
    {
        return $this->payment_channel === self::StaticQrisChannel
            && $this->payment_status === 'UNPAID'
            && $this->order_status !== 'CANCELLED';
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
