<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class VoidReason extends Model
{
    public const StockNone = 'none';

    public const StockRestock = 'restock';

    public const StockWaste = 'waste';

    protected $fillable = [
        'shop_id',
        'code',
        'label',
        'requires_note',
        'requires_approval',
        'default_stock_action',
        'is_active',
    ];

    protected $casts = [
        'requires_note' => 'boolean',
        'requires_approval' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function voidTransactions(): HasMany
    {
        return $this->hasMany(VoidTransaction::class);
    }

    /**
     * @return Collection<int, self>
     */
    public static function ensureDefaultsForShop(int $shopId): Collection
    {
        $defaults = [
            ['code' => 'WRONG_INPUT', 'label' => 'Salah Input Kasir', 'requires_note' => false, 'requires_approval' => false, 'default_stock_action' => self::StockRestock],
            ['code' => 'CUSTOMER_CANCEL', 'label' => 'Pembatalan Pelanggan', 'requires_note' => false, 'requires_approval' => true, 'default_stock_action' => self::StockRestock],
            ['code' => 'OUT_OF_STOCK', 'label' => 'Stok Habis', 'requires_note' => false, 'requires_approval' => false, 'default_stock_action' => self::StockNone],
            ['code' => 'WRONG_VARIANT', 'label' => 'Salah Varian / Modifier', 'requires_note' => false, 'requires_approval' => true, 'default_stock_action' => self::StockRestock],
            ['code' => 'SPOILED_WASTE', 'label' => 'Sudah Dimasak / Rusak (Waste)', 'requires_note' => false, 'requires_approval' => true, 'default_stock_action' => self::StockWaste],
            ['code' => 'OTHER', 'label' => 'Alasan Lainnya', 'requires_note' => true, 'requires_approval' => true, 'default_stock_action' => self::StockRestock],
        ];

        foreach ($defaults as $row) {
            static::firstOrCreate(
                ['shop_id' => $shopId, 'code' => $row['code']],
                [...$row, 'is_active' => true],
            );
        }

        return static::where('shop_id', $shopId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }
}
