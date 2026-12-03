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
    ];

    protected $casts = [
        'last_connected_at' => 'datetime',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public static function tenantIdForShop(int $shopId): string
    {
        return 'tenant_'.$shopId;
    }
}
