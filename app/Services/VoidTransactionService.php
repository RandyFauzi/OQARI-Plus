<?php

namespace App\Services;

use App\Events\OrderItemVoided;
use App\Events\OrderVoided;
use App\Models\ActivityLog;
use App\Models\CashDrawerTransaction;
use App\Models\CashRegisterSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\VoidReason;
use App\Models\VoidTransaction;
use App\Models\VoidTransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VoidTransactionService
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * Void an entire order (all remaining active items) inside a locked transaction.
     *
     * @param  array{reason_code: string, reason_note?: ?string, stock_disposition?: ?string, supervisor_pin?: ?string, idempotency_key?: ?string}  $payload
     */
    public function voidOrder(User $actor, int $orderId, array $payload): VoidTransaction
    {
        return $this->execute($actor, $orderId, null, null, $payload);
    }

    /**
     * Void a specific order item (full or partial quantity) inside a locked transaction.
     *
     * @param  array{reason_code: string, reason_note?: ?string, stock_disposition?: ?string, supervisor_pin?: ?string, idempotency_key?: ?string}  $payload
     */
    public function voidOrderItem(User $actor, int $orderItemId, float $quantityToVoid, array $payload): VoidTransaction
    {
        $item = OrderItem::whereKey($orderItemId)->firstOrFail();

        return $this->execute($actor, (int) $item->order_id, $orderItemId, round($quantityToVoid, 3), $payload);
    }

    /**
     * @param  array{reason_code: string, reason_note?: ?string, stock_disposition?: ?string, supervisor_pin?: ?string, idempotency_key?: ?string}  $payload
     */
    private function execute(User $actor, int $orderId, ?int $targetItemId, ?float $quantityToVoid, array $payload): VoidTransaction
    {
        $shopId = (int) $actor->shop_id;
        $idempotencyKey = filled($payload['idempotency_key'] ?? null) ? trim((string) $payload['idempotency_key']) : null;

        if ($idempotencyKey !== null) {
            $existing = VoidTransaction::where('shop_id', $shopId)
                ->where('idempotency_key', $idempotencyKey)
                ->with('items')
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $reasonCode = strtoupper(trim((string) ($payload['reason_code'] ?? '')));
        $reasonNote = filled($payload['reason_note'] ?? null) ? trim((string) $payload['reason_note']) : null;
        $reasons = VoidReason::ensureDefaultsForShop($shopId);
        $reason = $reasons->firstWhere('code', $reasonCode);

        if (! $reason) {
            throw ValidationException::withMessages(['reason_code' => 'Alasan void tidak valid atau tidak aktif.']);
        }

        if ($reason->requires_note && $reasonNote === null) {
            throw ValidationException::withMessages(['reason_note' => 'Catatan alasan wajib diisi untuk alasan ini.']);
        }

        $orderSnapshot = Order::where('shop_id', $shopId)->whereKey($orderId)->firstOrFail();
        $requiresApproval = $reason->requires_approval
            || strtoupper((string) $orderSnapshot->payment_status) === 'PAID'
            || ! $actor->can('void-orders');

        $approver = $this->authorizeVoid($actor, $shopId, $requiresApproval, $payload['supervisor_pin'] ?? null, $orderSnapshot);

        return DB::transaction(function () use (
            $actor,
            $approver,
            $shopId,
            $orderId,
            $targetItemId,
            $quantityToVoid,
            $payload,
            $reason,
            $reasonNote,
            $idempotencyKey
        ): VoidTransaction {
            if ($idempotencyKey !== null) {
                $existing = VoidTransaction::where('shop_id', $shopId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->with('items')
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $order = Order::where('shop_id', $shopId)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array(strtoupper((string) $order->order_status), ['VOIDED', 'CANCELLED'], true)) {
                throw ValidationException::withMessages(['order_id' => 'Pesanan ini sudah di-void atau dibatalkan sebelumnya.']);
            }

            $items = OrderItem::where('order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $targets = [];
            if ($targetItemId === null) {
                foreach ($items as $item) {
                    $remaining = $item->remainingQuantity();
                    if ($remaining > 0 && $item->status !== 'voided') {
                        $targets[] = ['item' => $item, 'qty' => $remaining];
                    }
                }
                if ($targets === []) {
                    throw ValidationException::withMessages(['order_id' => 'Tidak ada item aktif yang dapat di-void pada pesanan ini.']);
                }
            } else {
                $item = $items->firstWhere('id', $targetItemId);
                if (! $item) {
                    throw ValidationException::withMessages(['order_item_id' => 'Item pesanan tidak ditemukan pada pesanan ini.']);
                }
                $remaining = $item->remainingQuantity();
                if ($item->status === 'voided' || $remaining <= 0) {
                    throw ValidationException::withMessages(['order_item_id' => 'Item pesanan ini sudah di-void seluruhnya.']);
                }
                $qty = $quantityToVoid ?? $remaining;
                if ($qty <= 0 || $qty > $remaining) {
                    throw ValidationException::withMessages(['quantity' => "Jumlah void harus antara 0.001 hingga {$remaining}."]);
                }
                $targets[] = ['item' => $item, 'qty' => $qty];
            }

            $oldOrderValues = [
                'order_status' => $order->order_status,
                'payment_status' => $order->payment_status,
                'subtotal' => (float) $order->subtotal,
                'grand_total' => (float) $order->grand_total,
                'voided_amount' => (float) ($order->voided_amount ?? 0),
            ];

            $requestedDisposition = $payload['stock_disposition'] ?? $reason->default_stock_action;
            if (! in_array($requestedDisposition, ['none', 'restock', 'waste'], true)) {
                $requestedDisposition = VoidReason::StockRestock;
            }

            $openSession = CashRegisterSession::whereHas('register', function ($q) use ($shopId, $order): void {
                $q->where('shop_id', $shopId);
                if ($order->branch_id) {
                    $q->where('branch_id', $order->branch_id);
                }
            })
                ->where('status', 'OPEN')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $voidNumber = 'VOID-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            $now = now();

            $voidTx = VoidTransaction::create([
                'shop_id' => $shopId,
                'void_number' => $voidNumber,
                'order_id' => $order->id,
                'cash_register_session_id' => $openSession?->id,
                'scope' => $targetItemId === null ? VoidTransaction::ScopeOrder : VoidTransaction::ScopeItem,
                'void_reason_id' => $reason->id,
                'reason_code' => $reason->code,
                'reason_note' => $reasonNote,
                'total_void_amount' => 0,
                'cash_refund_amount' => 0,
                'non_cash_refund_amount' => 0,
                'idempotency_key' => $idempotencyKey,
                'requested_by' => $actor->id,
                'approved_by' => $approver->id,
                'voided_at' => $now,
            ]);

            $totalVoidThisTx = 0.0;
            foreach ($targets as $entry) {
                /** @var OrderItem $item */
                $item = $entry['item'];
                $qty = (float) $entry['qty'];
                $remainingBefore = $item->remainingQuantity();
                $remainingAmountBefore = round((float) $item->subtotal - (float) ($item->voided_amount ?? 0), 2);

                if (abs($qty - $remainingBefore) < 0.0001) {
                    $amountVoided = max(0.0, $remainingAmountBefore);
                } else {
                    $effectiveUnit = (float) $item->quantity > 0
                        ? ((float) $item->subtotal / (float) $item->quantity)
                        : (float) $item->unit_price;
                    $amountVoided = round($effectiveUnit * $qty, 2);
                }

                $newVoidedQty = round((float) ($item->voided_quantity ?? 0) + $qty, 3);
                $newVoidedAmount = round((float) ($item->voided_amount ?? 0) + $amountVoided, 2);
                $isItemFullyVoided = $newVoidedQty >= round((float) $item->quantity, 3) - 0.0001;

                $itemUpdate = [
                    'voided_quantity' => $newVoidedQty,
                    'voided_amount' => $newVoidedAmount,
                    'status' => $isItemFullyVoided ? 'voided' : 'partially_voided',
                    'voided_at' => $now,
                    'voided_by' => $actor->id,
                ];

                if ((float) ($item->merchant_fee_amount ?? 0) > 0 && Schema::hasColumn('order_items', 'merchant_fee_amount')) {
                    if ($isItemFullyVoided) {
                        $itemUpdate['merchant_fee_amount'] = 0.0;
                    } else {
                        $remainingRatio = max(0.0, 1 - ($newVoidedQty / max(0.001, (float) $item->quantity)));
                        $itemUpdate['merchant_fee_amount'] = round((float) $item->merchant_fee_amount * ($remainingRatio / max(0.001, ($item->remainingQuantity() / max(0.001, (float) $item->quantity)))), 2);
                    }
                }

                $item->update($itemUpdate);

                $stockWasDeducted = $item->stock_posted_at !== null
                    || (! in_array(strtoupper((string) $order->order_status), ['HOLD', 'DRAFT'], true) && $order->payment_status === 'PAID');
                $effectiveDisposition = $stockWasDeducted ? $requestedDisposition : VoidReason::StockNone;

                VoidTransactionItem::create([
                    'void_transaction_id' => $voidTx->id,
                    'order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity_voided' => $qty,
                    'unit_price' => (float) $item->unit_price,
                    'amount_voided' => $amountVoided,
                    'stock_disposition' => $effectiveDisposition,
                ]);

                if ($effectiveDisposition !== VoidReason::StockNone) {
                    $this->inventory->reverseStockForVoidItem($order, $item, $qty, $effectiveDisposition, $voidTx->id, $actor->id);
                }

                $totalVoidThisTx = round($totalVoidThisTx + $amountVoided, 2);
            }

            $freshItems = $order->items()->get();
            $hasRemainingActiveItems = $freshItems->contains(fn (OrderItem $i): bool => $i->remainingQuantity() > 0 && $i->status !== 'voided');

            $oldSubtotal = (float) $order->subtotal;
            $newTotalVoided = round((float) ($order->voided_amount ?? 0) + $totalVoidThisTx, 2);
            $newSubtotal = $hasRemainingActiveItems
                ? max(0.0, round($oldSubtotal - $totalVoidThisTx, 2))
                : 0.0;

            if ($hasRemainingActiveItems && $oldSubtotal > 0) {
                $remainingRatio = max(0.0, min(1.0, $newSubtotal / $oldSubtotal));
                $newDiscount = round((float) ($order->discount_amount ?? 0) * $remainingRatio, 2);
                $newTax = round((float) ($order->tax_amount ?? 0) * $remainingRatio, 2);
                $newServiceCharge = round((float) ($order->service_charge_amount ?? 0) * $remainingRatio, 2);
                $newCogs = round((float) ($order->total_cogs ?? 0) * $remainingRatio, 2);
                $newGrandTotal = max(0.0, round($newSubtotal - $newDiscount + $newTax + $newServiceCharge, 2));
            } else {
                $newDiscount = 0.0;
                $newTax = 0.0;
                $newServiceCharge = 0.0;
                $newCogs = 0.0;
                $newGrandTotal = 0.0;
            }

            $newMerchantFee = Schema::hasColumn('order_items', 'merchant_fee_amount')
                ? ($hasRemainingActiveItems ? round((float) $freshItems->sum('merchant_fee_amount'), 2) : 0.0)
                : (float) ($order->merchant_fee_amount ?? 0);

            $payments = Payment::where('order_id', $order->id)
                ->whereNull('cancelled_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $paidTotal = round((float) $payments->sum('amount'), 2);
            $alreadyRefunded = round((float) $payments->sum('refunded_amount'), 2);
            $refundDueTotal = $paidTotal > $newGrandTotal ? round($paidTotal - $newGrandTotal, 2) : 0.0;
            $refundDelta = max(0.0, round($refundDueTotal - $alreadyRefunded, 2));

            $cashRefund = 0.0;
            $nonCashRefund = 0.0;
            $remainingToRefund = $refundDelta;

            foreach ($payments as $payment) {
                if ($remainingToRefund <= 0) {
                    break;
                }
                $availableForRefund = max(0.0, round((float) $payment->amount - (float) ($payment->refunded_amount ?? 0), 2));
                if ($availableForRefund <= 0) {
                    continue;
                }

                $apply = min($remainingToRefund, $availableForRefund);
                $newPaymentRefunded = round((float) ($payment->refunded_amount ?? 0) + $apply, 2);
                $payment->update([
                    'refunded_amount' => $newPaymentRefunded,
                    'refund_status' => $newPaymentRefunded >= (float) $payment->amount - 0.01 ? 'REFUNDED' : 'PARTIAL',
                ]);

                if (strtoupper((string) $payment->payment_method) === 'CASH') {
                    $cashRefund = round($cashRefund + $apply, 2);
                } else {
                    $nonCashRefund = round($nonCashRefund + $apply, 2);
                }

                $remainingToRefund = round($remainingToRefund - $apply, 2);
            }

            if ($cashRefund > 0 && $openSession) {
                $currentCashSales = (float) $openSession->total_cash_sales;
                $deductFromSales = min($currentCashSales, $cashRefund);
                $excessRefund = round($cashRefund - $deductFromSales, 2);

                CashDrawerTransaction::create([
                    'shop_id' => $shopId,
                    'user_id' => $actor->id,
                    'cash_register_session_id' => $openSession->id,
                    'type' => 'VOID_REFUND',
                    'amount' => $cashRefund,
                    'description' => "Refund Void {$voidNumber} (Pesanan #{$order->id})",
                ]);

                if ($excessRefund > 0) {
                    CashDrawerTransaction::create([
                        'shop_id' => $shopId,
                        'user_id' => $actor->id,
                        'cash_register_session_id' => $openSession->id,
                        'type' => 'CASH_OUT',
                        'amount' => $excessRefund,
                        'description' => "[Refund Lintas Shift] {$voidNumber} (Pesanan #{$order->id})",
                    ]);
                }

                $openSession->update([
                    'expected_cash' => round((float) $openSession->expected_cash - $cashRefund, 2),
                    'total_cash_sales' => round($currentCashSales - $deductFromSales, 2),
                ]);
            }

            $voidTx->update([
                'total_void_amount' => $totalVoidThisTx,
                'cash_refund_amount' => $cashRefund,
                'non_cash_refund_amount' => $nonCashRefund,
            ]);

            $newOrderStatus = $hasRemainingActiveItems ? 'PARTIALLY_VOIDED' : 'VOIDED';
            $newPaymentStatus = (! $hasRemainingActiveItems && $order->payment_status === 'PAID')
                ? 'REFUNDED'
                : $order->payment_status;

            $orderUpdate = [
                'order_status' => $newOrderStatus,
                'payment_status' => $newPaymentStatus,
                'subtotal' => $newSubtotal,
                'discount_amount' => $newDiscount,
                'tax_amount' => $newTax,
                'service_charge_amount' => $newServiceCharge,
                'grand_total' => $newGrandTotal,
                'total_cogs' => $newCogs,
                'voided_amount' => $newTotalVoided,
                'refund_due_amount' => $refundDueTotal,
                'voided_at' => $hasRemainingActiveItems ? $order->voided_at : $now,
                'voided_by' => $actor->id,
                'void_approved_by' => $approver->id,
            ];
            if (Schema::hasColumn('orders', 'merchant_fee_amount')) {
                $orderUpdate['merchant_fee_amount'] = $newMerchantFee;
            }
            $order->update($orderUpdate);

            ActivityLog::create([
                'shop_id' => $shopId,
                'user_id' => $actor->id,
                'action' => $targetItemId === null ? 'order.voided' : 'order_item.voided',
                'entity_type' => VoidTransaction::class,
                'entity_id' => $voidTx->id,
                'description' => "{$voidNumber} pada Pesanan #{$order->id} ({$reason->label}) sebesar Rp ".number_format($totalVoidThisTx, 0, ',', '.').($reasonNote ? " — {$reasonNote}" : ''),
                'old_values' => $oldOrderValues,
                'new_values' => [
                    'order_status' => $newOrderStatus,
                    'payment_status' => $newPaymentStatus,
                    'subtotal' => $newSubtotal,
                    'grand_total' => $newGrandTotal,
                    'voided_amount' => $newTotalVoided,
                    'refund_due_amount' => $refundDueTotal,
                    'approved_by' => $approver->id,
                ],
                'ip_address' => request()?->ip(),
                'user_agent' => mb_substr((string) request()?->userAgent(), 0, 255),
            ]);

            $voidTx->load('items');

            DB::afterCommit(function () use ($order, $voidTx, $targetItemId, $targets): void {
                if ($targetItemId === null) {
                    event(new OrderVoided($order->fresh(), $voidTx));
                } else {
                    event(new OrderItemVoided($order->fresh(), $targets[0]['item']->fresh(), $voidTx));
                }
            });

            return $voidTx;
        }, 3);
    }

    private function authorizeVoid(User $actor, int $shopId, bool $requiresApproval, ?string $supervisorPin, Order $order): User
    {
        $pin = is_string($supervisorPin) ? trim($supervisorPin) : '';
        $rateKey = 'void-supervisor-pin:'.$shopId.':'.$actor->id;

        if ($pin !== '') {
            if (RateLimiter::tooManyAttempts($rateKey, 5)) {
                $this->logDeniedVoid($actor, $shopId, $order, 'Terlalu banyak percobaan PIN supervisor.');
                throw ValidationException::withMessages(['supervisor_pin' => 'Terlalu banyak percobaan PIN supervisor. Coba lagi beberapa menit.']);
            }

            $candidates = User::where('shop_id', $shopId)
                ->whereNull('archived_at')
                ->whereNotNull('supervisor_pin_hash')
                ->get();

            foreach ($candidates as $candidate) {
                if ($candidate->can('void-orders') && $candidate->verifySupervisorPin($pin)) {
                    RateLimiter::clear($rateKey);

                    return $candidate;
                }
            }

            RateLimiter::hit($rateKey, 300);
            $this->logDeniedVoid($actor, $shopId, $order, 'PIN supervisor tidak valid atau tidak memiliki izin void.');
            throw ValidationException::withMessages(['supervisor_pin' => 'PIN supervisor tidak valid atau tidak memiliki izin void.']);
        }

        if ($actor->can('void-orders')) {
            return $actor;
        }

        if ($requiresApproval) {
            $this->logDeniedVoid($actor, $shopId, $order, 'Otorisasi PIN supervisor diperlukan untuk melakukan void.');
            throw ValidationException::withMessages(['supervisor_pin' => 'Otorisasi PIN supervisor diperlukan. Minta Owner/Manager untuk masuk dengan PIN Crew-nya atau atur PIN Supervisor di menu Profil.']);
        }

        return $actor;
    }

    private function logDeniedVoid(User $actor, int $shopId, Order $order, string $reason): void
    {
        ActivityLog::create([
            'shop_id' => $shopId,
            'user_id' => $actor->id,
            'action' => 'void.denied',
            'entity_type' => Order::class,
            'entity_id' => $order->id,
            'description' => "Percobaan void ditolak pada Pesanan #{$order->id}: {$reason}",
            'ip_address' => request()?->ip(),
            'user_agent' => mb_substr((string) request()?->userAgent(), 0, 255),
        ]);
    }
}
