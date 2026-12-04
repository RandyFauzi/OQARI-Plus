<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToBranch, BelongsToShop;

    public const StaticQrisChannel = 'qris_static';

    public const ChannelDineIn = 'DINE_IN';

    public const ChannelTakeaway = 'TAKEAWAY';

    public const ChannelGojek = 'GOJEK';

    public const ChannelShopee = 'SHOPEE';

    public const ChannelGrab = 'GRAB';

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
        'order_channel',
        'merchant_order_code',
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

    public function resolvedChannel(): string
    {
        if (! empty($this->order_channel)) {
            return strtoupper((string) $this->order_channel);
        }

        return strtoupper((string) ($this->fulfillment_type ?: self::ChannelDineIn));
    }

    public function channelLabel(): string
    {
        return match ($this->resolvedChannel()) {
            self::ChannelGojek => 'Gojek',
            self::ChannelShopee => 'Shopee',
            self::ChannelGrab => 'Grab',
            self::ChannelTakeaway => 'Takeaway',
            default => $this->fulfillment_type === 'DELIVERY' ? 'Delivery' : 'Dine In',
        };
    }

    public function channelShortCode(): string
    {
        return match ($this->resolvedChannel()) {
            self::ChannelGojek => 'GO',
            self::ChannelShopee => 'SH',
            self::ChannelGrab => 'GR',
            self::ChannelTakeaway => 'TA',
            default => $this->fulfillment_type === 'DELIVERY' ? 'DL' : 'DI',
        };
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
