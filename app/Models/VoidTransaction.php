<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoidTransaction extends Model
{
    public const ScopeOrder = 'order';

    public const ScopeItem = 'item';

    protected $fillable = [
        'shop_id',
        'void_number',
        'order_id',
        'cash_register_session_id',
        'scope',
        'void_reason_id',
        'reason_code',
        'reason_note',
        'total_void_amount',
        'cash_refund_amount',
        'non_cash_refund_amount',
        'idempotency_key',
        'requested_by',
        'approved_by',
        'voided_at',
    ];

    protected $casts = [
        'total_void_amount' => 'decimal:2',
        'cash_refund_amount' => 'decimal:2',
        'non_cash_refund_amount' => 'decimal:2',
        'voided_at' => 'datetime',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(VoidReason::class, 'void_reason_id');
    }

    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(VoidTransactionItem::class);
    }
}
