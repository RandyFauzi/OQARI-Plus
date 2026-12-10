<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoidTransactionItem extends Model
{
    protected $fillable = [
        'void_transaction_id',
        'order_item_id',
        'product_id',
        'quantity_voided',
        'unit_price',
        'amount_voided',
        'stock_disposition',
    ];

    protected $casts = [
        'quantity_voided' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'amount_voided' => 'decimal:2',
    ];

    public function voidTransaction(): BelongsTo
    {
        return $this->belongsTo(VoidTransaction::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
