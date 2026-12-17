<?php

namespace App\Actions\POS;

use App\Actions\Order\CreateOrder;
use App\Actions\Payment\ProcessPayment;
use App\Events\OrderCreated;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Shop;
use App\Models\Table;
use App\Models\User;
use App\Models\Voucher;
use App\Services\InventoryService;
use App\Services\OutletCrewSession;
use App\Services\SchemaCompatibility;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitPosOrder
{
    public function __construct(
        private CalculateCart $calculateCart,
        private ApplyDiscount $applyDiscount,
        private CreateOrder $createOrder,
        private ProcessPayment $processPayment,
        private InventoryService $inventory,
        private SchemaCompatibility $schema,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(User $cashier, array $data): Order
    {
        return DB::transaction(function () use ($cashier, $data): Order {
            $shop = Shop::whereKey($cashier->shop_id)->lockForUpdate()->firstOrFail();
            abort_if($shop->isSuspended(), 403, 'Toko dinonaktifkan.');

            $existingOrder = Order::where('shop_id', $shop->id)
                ->where('checkout_request_id', $data['request_id'])->first();
            if ($existingOrder) {
                return $existingOrder;
            }

            $isOfflineSync = ! empty($data['is_offline_sync']);
            $operatorId = app(OutletCrewSession::class)->paymentOperator($cashier, $data);
            $order = null;
            if (! empty($data['recalled_order_id'])) {
                $order = Order::where('shop_id', $shop->id)
                    ->whereKey($data['recalled_order_id'])->lockForUpdate()->firstOrFail();
                abort_if($order->isAwaitingStaticQrisPayment(), 422, 'Konfirmasi pembayaran QRIS dari daftar pembayaran masuk.');
                if ($order->payment_status !== 'UNPAID' || in_array($order->order_status, ['COMPLETED', 'CANCELLED'], true)) {
                    throw ValidationException::withMessages(['recalled_order_id' => 'Pesanan sudah diproses atau lunas.']);
                }
            }

            $alreadyReleased = $order?->items()->whereNotNull('stock_posted_at')->exists() ?? false;
            $cart = $alreadyReleased ? null : $this->applyDiscount->execute($shop, $this->calculateCart->execute($shop, $data['items'], $data['order_channel'] ?? null), $data);

            if ($order && ! $alreadyReleased) {
                $order->items()->delete();
                $hasPriceColumn = $this->schema->hasColumn('order_items', 'price');
                foreach ($cart['items'] as $item) {
                    if ($hasPriceColumn && ! isset($item['price'])) {
                        $item['price'] = $item['unit_price'] ?? 0;
                    }
                    $order->items()->create($item);
                }
                $tableId = $order->table_id;
                if (! empty($data['table'])) {
                    $tableModel = Table::where('shop_id', $shop->id)
                        ->where('name', $data['table'])
                        ->first()
                        ?? Table::create(['shop_id' => $shop->id, 'name' => $data['table']]);
                    $tableId = $tableModel->id;
                }

                $updateData = [
                    'table_id' => $tableId,
                    'customer_name' => $data['customer_name'] ?? $order->customer_name,
                    'subtotal' => $cart['subtotal'],
                    'grand_total' => $cart['net_sales'] ?? $cart['subtotal'],
                    'total_cogs' => $cart['total_cogs'],
                    'discount_amount' => $cart['discount_amount'] ?? 0,
                    'voucher_code' => $cart['voucher_code'] ?? null,
                    'discount_reason' => $cart['discount_reason'] ?? null,
                    'tax_amount' => 0,
                    'service_charge_amount' => 0,
                    'order_status' => 'CONFIRMED',
                    'fulfillment_type' => $data['fulfillment_type'] ?? $order->fulfillment_type ?? 'DINE_IN',
                ];
                $order->update([...$updateData, ...$order->posChannelChanges($data, $this->schema)]);
                $order->unsetRelation('items');
            } elseif (! $order) {
                $order = $this->createOrder->execute($shop, $cart, $data);
            }

            if ($data['payment_method'] === 'OTHER' && in_array($order->resolvedChannel(), Order::MerchantChannels, true)
                && round((float) $data['amount_paid'] * 100) !== round((float) $order->grand_total * 100)) {
                throw ValidationException::withMessages(['amount_paid' => 'Pembayaran di aplikasi harus sama dengan total pesanan.']);
            }

            $syncAttributes = ['checkout_request_id' => $data['request_id']];
            if ($isOfflineSync) {
                if ($this->schema->hasColumn('orders', 'offline_created_at') && ! empty($data['offline_created_at'])) {
                    $syncAttributes['offline_created_at'] = Carbon::parse($data['offline_created_at'])->utc();
                }
                if ($this->schema->hasColumn('orders', 'synced_at')) {
                    $syncAttributes['synced_at'] = now();
                }
                if ($this->schema->hasColumn('orders', 'local_receipt_no') && ! empty($data['local_receipt_no'])) {
                    $syncAttributes['local_receipt_no'] = $data['local_receipt_no'];
                }
            }

            if ($operatorId !== null) {
                $order->operator_id = $operatorId;
            }
            $order->fill($syncAttributes)->save();
            $offlineCreatedAt = $isOfflineSync && ! empty($data['offline_created_at'])
                ? Carbon::parse($data['offline_created_at'])->utc()
                : null;
            $this->processPayment->execute(
                $order,
                $data['payment_method'],
                (float) $data['amount_paid'],
                registerSessionId: $isOfflineSync && isset($data['register_session_id']) ? (int) $data['register_session_id'] : null,
                offlineCreatedAt: $offlineCreatedAt,
            );
            $order->refresh();
            $order->order_status = 'COMPLETED';
            $order->save();
            if ($this->schema->hasColumn('order_items', 'status')) {
                $order->items()->where('status', '!=', 'cancelled')->update(['status' => 'completed']);
            }

            if (! empty($cart['voucher'])) {
                $cart['voucher']->increment('used_count');
            } elseif (! $alreadyReleased && ! empty($order->voucher_code)) {
                Voucher::where('shop_id', $shop->id)
                    ->where('code', $order->voucher_code)
                    ->increment('used_count');
            }

            $shortages = $this->inventory->deductStockForOrder(
                $order,
                allowNegativeStock: $isOfflineSync || (bool) $shop->allow_negative_stock,
            );
            if (! $alreadyReleased) {
                OrderCreated::dispatch($order);
            }

            if (class_exists(ActivityLog::class)) {
                $fulfillment = match ($order->fulfillment_type) {
                    'TAKEAWAY' => 'Takeaway',
                    'DELIVERY' => 'Delivery',
                    default => ($order->table?->name ? 'Meja '.$order->table->name : 'Dine In'),
                };
                $itemsCount = (int) $order->items()->sum('quantity');
                $prefix = $isOfflineSync ? '[SYNC OFFLINE] ' : '';
                $shortageNote = $shortages !== [] ? ' [Stok minus: '.implode(', ', $shortages).']' : '';
                ActivityLog::create([
                    'shop_id' => $shop->id,
                    'user_id' => $operatorId ?? $cashier->id,
                    'action' => $isOfflineSync ? 'pos.offline_order_synced' : 'pos.order_completed',
                    'entity_type' => Order::class,
                    'entity_id' => $order->id,
                    'description' => $prefix.'Transaksi kasir selesai untuk pesanan #'.$order->id.' ('.$fulfillment.' · '.$itemsCount.' item) - Metode: '.$data['payment_method'].' - Total: Rp '.number_format((float) $order->grand_total, 0, ',', '.').$shortageNote,
                    'ip_address' => request()->ip(),
                    'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
                ]);
            }

            return $order;
        });
    }
}
