<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappConnection extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id',
        'session_id',
        'tenant_id',
        'status',
        'phone_number',
        'qr_data_url',
        'last_connected_at',
        'last_error',
        'settings',
    ];

    protected $casts = [
        'last_connected_at' => 'datetime',
        'settings' => 'array',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public static function tenantIdForShop(int $shopId): string
    {
        return 'tenant_'.$shopId;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultSettings(): array
    {
        return [
            'receipt' => [
                'enabled' => false,
                'template' => "Halo {nama_pelanggan}!\nTerima kasih sudah memesan di *{nama_toko}* ({outlet}).\n\nPesanan *#{no_order}*\n{daftar_menu}\n*Total: {total}*\n\nLihat struk: {link_struk}",
                'include_image' => false,
                'image_url' => null,
            ],
            'order_ready' => [
                'enabled' => false,
                'template' => 'Halo {nama_pelanggan}! Pesanan *#{no_order}* di *{nama_toko}* ({outlet}) sudah siap diambil/disajikan. Terima kasih!',
            ],
            'promo' => [
                'enabled' => false,
                'template' => 'Halo {nama_pelanggan}! Ada promo spesial hari ini di *{nama_toko}*. Yuk mampir atau pesan sekarang!',
                'include_image' => false,
                'image_url' => null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resolvedSettings(): array
    {
        $defaults = self::defaultSettings();
        $saved = is_array($this->settings) ? $this->settings : [];

        return [
            'receipt' => array_merge($defaults['receipt'], is_array($saved['receipt'] ?? null) ? $saved['receipt'] : []),
            'order_ready' => array_merge($defaults['order_ready'], is_array($saved['order_ready'] ?? null) ? $saved['order_ready'] : []),
            'promo' => array_merge($defaults['promo'], is_array($saved['promo'] ?? null) ? $saved['promo'] : []),
        ];
    }
}
