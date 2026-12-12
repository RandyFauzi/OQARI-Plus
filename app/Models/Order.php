<?php

namespace App\Models;

use App\Services\SchemaCompatibility;
use App\Traits\BelongsToBranch;
use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToBranch, BelongsToShop;

    public const StaticQrisChannel = 'qris_static';

    public const ChannelDineIn = 'DINE_IN';

    public const ChannelTakeaway = 'TAKEAWAY';

    public const ChannelDelivery = 'DELIVERY';

    public const ChannelGojek = 'GOJEK';

    public const ChannelShopee = 'SHOPEE';

    public const ChannelGrab = 'GRAB';

    public const MerchantChannels = [self::ChannelGojek, self::ChannelShopee, self::ChannelGrab];

    public const PosChannels = [self::ChannelDineIn, self::ChannelTakeaway, self::ChannelDelivery, ...self::MerchantChannels];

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
        'merchant_fee_amount',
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
        'voided_amount',
        'refund_due_amount',
        'voided_at',
        'voided_by',
        'void_approved_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason', ];

    protected $hidden = ['qr_request_id', 'payment_qr_path'];

    protected $casts = [
        'paid_at' => 'datetime',
        'offline_created_at' => 'datetime',
        'synced_at' => 'datetime',
        'voided_at' => 'datetime',
        'merchant_fee_amount' => 'decimal:2',
        'voided_amount' => 'decimal:2',
        'refund_due_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            if (! $order->shop_id) {
                return;
            }

            $timestamp = $order->created_at ?? now();

            Shop::whereKey($order->shop_id)
                ->where(function ($query) use ($timestamp): void {
                    $query->whereNull('last_active_at')
                        ->orWhere('last_active_at', '<', $timestamp);
                })
                ->update(['last_active_at' => $timestamp]);
        });
    }

    public function isVoided(): bool
    {
        return strtoupper((string) $this->order_status) === 'VOIDED';
    }

    public function isPartiallyVoided(): bool
    {
        return strtoupper((string) $this->order_status) === 'PARTIALLY_VOIDED';
    }

    public function isAwaitingStaticQrisPayment(): bool
    {
        return $this->payment_channel === self::StaticQrisChannel
            && $this->payment_status === 'UNPAID'
            && ! in_array($this->order_status, ['CANCELLED', 'VOIDED'], true);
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

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function posChannelChanges(array $data, SchemaCompatibility $schema): array
    {
        $channel = $data['order_channel'] ?? null;
        $changes = [];
        if ($channel && $schema->hasColumn('orders', 'order_channel')) {
            $changes['order_channel'] = $channel;
        }
        if ($schema->hasColumn('orders', 'merchant_order_code')) {
            if ($channel && ! in_array($channel, self::MerchantChannels, true)) {
                $changes['merchant_order_code'] = null;
            } elseif (($channel && $channel !== $this->resolvedChannel()) || array_key_exists('merchant_order_code', $data)) {
                $changes['merchant_order_code'] = $data['merchant_order_code'] ?? null;
            }
        }
        if ($channel && $channel !== self::ChannelDineIn) {
            $changes['table_id'] = null;
        }

        return $changes;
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

    public function voidTransactions()
    {
        return $this->hasMany(VoidTransaction::class);
    }
}
