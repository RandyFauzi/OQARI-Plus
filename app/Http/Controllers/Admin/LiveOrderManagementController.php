<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityLogs\RecordActivityLog;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\BranchContext;
use App\Services\BranchStorefrontResolver;
use App\Services\InventoryService;
use App\Services\Receipt\ReceiptData;
use App\Services\Receipt\ReceiptService;
use App\Services\SchemaCompatibility;
use App\Services\WhatsappNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LiveOrderManagementController extends Controller
{
    public function __construct(
        private InventoryService $inventory,
        private ReceiptService $receipts,
        private SchemaCompatibility $schema,
        private RecordActivityLog $activityLog,
    ) {}

    public function getLiveOrders(): JsonResponse
    {
        $shopId = Auth::user()?->shop_id;
        if (! $shopId) {
            return response()->json([]);
        }

        $orders = Order::where('shop_id', $shopId)
            ->with(['items.product', 'table'])
            ->orderBy('created_at', 'desc')
            ->limit(150)
            ->get();

        return response()->json($orders);
    }

    public function show(int $order): JsonResponse
    {
        $order = Order::where('shop_id', Auth::user()?->shop_id)
            ->with(['items.product', 'table'])->findOrFail($order);

        return response()->json([
            'id' => $order->id,
            'customer_name' => $order->customer_name,
            'table' => $order->table?->name,
            'total' => (float) $order->grand_total,
            'amount_paid' => (float) $order->amount_paid,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'voided_amount' => (float) ($order->voided_amount ?? 0),
            'refund_due_amount' => (float) ($order->refund_due_amount ?? 0),
            'payment_channel' => $order->payment_channel,
            'payment_method' => $order->payment_method,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'order_channel' => $order->resolvedChannel(),
            'merchant_order_code' => $order->merchant_order_code,
            'items' => $order->items->map(fn ($item): array => [
                'id' => $item->id,
                'name' => $item->product_name ?: $item->product?->name,
                'image' => $item->product?->image_url,
                'variant' => $item->variant_name,
                'modifiers' => $item->modifiers,
                'notes' => $item->notes,
                'quantity' => (float) $item->quantity,
                'voided_quantity' => (float) ($item->voided_quantity ?? 0),
                'subtotal' => (float) $item->subtotal,
                'status' => $item->status,
                'batch_no' => (int) ($item->batch_no ?: 1),
            ])->values(),
        ]);
    }

    public function updateOrderStatus(Request $request, int $orderId): JsonResponse
    {
        return DB::transaction(fn (): JsonResponse => $this->setOrderStatus($request, $orderId), 3);
    }

    public function updateBatchStatus(Request $request, int $orderId): JsonResponse
    {
        return DB::transaction(fn (): JsonResponse => $this->setBatchStatus($request, $orderId), 3);
    }

    public function printOrder(int $orderId, Request $request, BranchStorefrontResolver $storefront): View
    {
        abort_if($orderId <= 0, 404);

        $order = Order::with('items.product.category', 'table', 'shop', 'branch')
            ->where('shop_id', Auth::user()->shop_id)
            ->findOrFail($orderId);

        if (Auth::user()->shop_id !== $order->shop_id) {
            abort(403, 'Unauthorized');
        }

        $receiptData = $this->receipts->build($order);
        $shop = ($order->branch && $order->shop?->branches_enabled)
            ? $storefront->apply($order->shop, $order->branch)
            : $order->shop;
        $printType = $request->query('type', 'customer');
        $paperWidth = $request->query('width', ($receiptData->receiptSettings['paper_width'] ?? '58mm'));
        $categoryId = $request->query('category_id');

        if ($printType === 'kitchen') {
            if ($categoryId) {
                $categoryIds = array_map('intval', explode(',', (string) $categoryId));
                $receiptData->items = array_values(array_filter(
                    $receiptData->items,
                    fn (array $item): bool => isset($item['category_id']) && in_array((int) $item['category_id'], $categoryIds, true),
                ));
            }

            return view('receipts.kitchen', compact('receiptData', 'shop', 'paperWidth'));
        }

        return view('receipts.thermal', compact('receiptData', 'shop', 'paperWidth'));
    }

    public function receiptPayload(int $orderId, Request $request, BranchStorefrontResolver $storefront): JsonResponse
    {
        $order = Order::with('items.product.category', 'table', 'shop', 'branch')
            ->where('shop_id', Auth::user()->shop_id)
            ->findOrFail($orderId);

        $receiptData = $this->receipts->build($order);
        $shop = ($order->branch && $order->shop?->branches_enabled)
            ? $storefront->apply($order->shop, $order->branch)
            : $order->shop;

        $receiptSettings = $shop->receipt_settings ?? [];

        return response()->json([
            'order_id' => $order->id,
            'order_number' => $receiptData->orderNumber,
            'created_at' => $receiptData->date,
            'cashier_name' => $receiptData->cashierName,
            'customer_name' => $receiptData->customer['name'] ?? $order->customer_name ?? 'Walk-in',
            'table_name' => $receiptData->tableName,
            'fulfillment_type' => $receiptData->fulfillmentType,
            'order_status' => $receiptData->orderStatus,
            'merchant_label' => $receiptData->merchantLabel,
            'merchant_order_code' => $receiptData->merchantOrderCode,
            'payment_method' => $receiptData->paymentMethod,
            'payment_status' => $receiptData->paymentStatus,
            'subtotal' => (float) $receiptData->subtotal,
            'discount' => (float) $receiptData->discount,
            'discount_reason' => $receiptData->discountReason,
            'tax' => (float) $receiptData->tax,
            'service_charge' => (float) $receiptData->serviceCharge,
            'grand_total' => (float) $receiptData->grandTotal,
            'amount_paid' => (float) $receiptData->amountPaid,
            'change_amount' => (float) $receiptData->change,
            'shop' => [
                'name' => $shop->name ?? 'OQARI POS',
                'address' => $receiptData->shop['address'] ?? $shop->address ?? $order->branch?->address ?? null,
                'phone' => $receiptData->shop['phone'] ?? $shop->whatsapp_number ?? $shop->phone ?? null,
                'slogan' => $shop->slogan ?? null,
                'instagram_link' => $shop->instagram_link ?? null,
                'logo_url' => $receiptData->shop['logo_url'] ?? $shop->logo_url ?? null,
                'receipt_header' => $receiptSettings['header_text'] ?? $shop->receipt_header ?? null,
                'receipt_footer' => $receiptSettings['footer_text'] ?? $shop->receipt_footer ?? 'Terima kasih atas kunjungan Anda!',
            ],
            'receipt_settings' => [
                'paper_width' => $receiptSettings['paper_width'] ?? '58mm',
                'font_size' => $receiptSettings['font_size'] ?? 'normal',
                'show_logo' => (bool) ($receiptSettings['show_logo'] ?? true),
                'show_address' => (bool) ($receiptSettings['show_address'] ?? true),
                'show_phone' => (bool) ($receiptSettings['show_phone'] ?? true),
                'show_social' => (bool) ($receiptSettings['show_social'] ?? true),
                'show_wifi' => ! empty($receiptSettings['show_wifi']),
                'wifi_ssid' => $receiptSettings['wifi_ssid'] ?? '',
                'wifi_password' => $receiptSettings['wifi_password'] ?? '',
            ],
            'items' => $receiptData->items,
        ]);
    }

    public function testPrint(Request $request, BranchContext $branches, BranchStorefrontResolver $storefront): View
    {
        $shop = Auth::user()->shop;
        abort_unless($shop, 404);

        $branch = $branches->branch();
        if ($branch && $shop->branches_enabled) {
            $shop = $storefront->apply($shop, $branch);
        }

        $printType = $request->query('type', 'customer');
        $paperWidth = $request->query('width', ($shop->receipt_settings['paper_width'] ?? '58mm'));

        $sampleItems = [
            [
                'id' => 1,
                'name' => 'Americano (Ice)',
                'variant' => 'Regular',
                'category_id' => 1,
                'quantity' => 2,
                'price' => 25000,
                'subtotal' => 50000,
                'modifiers' => [['name' => 'Less Sugar']],
                'notes' => 'Gelas take-away',
            ],
            [
                'id' => 2,
                'name' => 'Sate Kambing Mix Tahu',
                'variant' => 'Porsi Sedang',
                'category_id' => 2,
                'quantity' => 1,
                'price' => 55000,
                'subtotal' => 55000,
                'modifiers' => [],
                'notes' => 'Bumbu kacang dipisah, tanpa bawang goreng',
            ],
        ];

        $receiptData = new ReceiptData(
            shop: [
                'name' => $shop->name ?? 'OQARI CAFE',
                'logo_url' => $shop->logo_url,
                'address' => $shop->address ?? $branch?->address ?? 'Jl. Utama Kopi No. 12',
                'phone' => $shop->whatsapp_number ?? '08123456789',
                'slogan' => $shop->slogan,
                'receipt_header' => $shop->receipt_header,
                'receipt_footer' => $shop->receipt_footer,
            ],
            customer: ['name' => 'Pelanggan Uji Coba'],
            items: $sampleItems,
            subtotal: 105000,
            discount: 0,
            tax: 10500,
            grandTotal: 115500,
            paymentMethod: 'CASH',
            paymentStatus: 'PAID',
            orderStatus: 'CONFIRMED',
            orderNumber: 'TEST-'.now()->format('Ymd').'-0001',
            date: now()->format('d M Y, H:i'),
            fulfillmentType: 'DINE_IN',
            tableName: '04',
            amountPaid: 150000,
            change: 34500,
            serviceCharge: 0,
            cashierName: Auth::user()->name,
            receiptSettings: $shop->receipt_settings ?? [],
        );

        if ($printType === 'kitchen') {
            return view('receipts.kitchen', compact('receiptData', 'shop', 'paperWidth'));
        }

        return view('receipts.thermal', compact('receiptData', 'shop', 'paperWidth'));
    }

    private function setOrderStatus(Request $request, int $orderId): JsonResponse
    {
        $order = Order::where('shop_id', Auth::user()->shop_id)->whereKey($orderId)->lockForUpdate()->firstOrFail();
        $oldStatus = $order->order_status;

        $newStatus = $request->status;
        $statusMap = [
            'Masuk' => 'CONFIRMED',
            'In Progress' => 'PREPARING',
            'Ready' => 'READY',
            'Completed' => 'COMPLETED',
            'Dibatalkan' => 'CANCELLED',
        ];
        if (array_key_exists($newStatus, $statusMap)) {
            $newStatus = $statusMap[$newStatus];
        }
        abort_if($order->isAwaitingStaticQrisPayment() && $newStatus !== 'CANCELLED', 422, 'Konfirmasi pembayaran QRIS sebelum memproses pesanan.');

        if ($newStatus === 'CANCELLED') {
            $this->inventory->reverseUnpreparedOrder($order, Auth::id());
        } elseif (in_array($newStatus, ['CONFIRMED', 'PREPARING', 'READY', 'COMPLETED'], true)) {
            abort_if($oldStatus === 'CANCELLED', 422, 'Pesanan yang dibatalkan tidak bisa dikirim kembali.');
            $this->inventory->deductStockForOrder($order);
        }
        $order->order_status = $newStatus;
        $order->save();

        if ($this->schema->hasColumn('order_items', 'status')) {
            $itemStatusMap = [
                'CONFIRMED' => 'new',
                'PREPARING' => 'cooking',
                'READY' => 'ready',
                'COMPLETED' => 'completed',
                'CANCELLED' => 'cancelled',
            ];
            if (isset($itemStatusMap[$newStatus])) {
                $targetItemStatus = $itemStatusMap[$newStatus];
                if (in_array($targetItemStatus, ['cooking', 'ready'], true)) {
                    $order->items()->whereNotIn('status', ['completed', 'cancelled'])->update(['status' => $targetItemStatus]);
                } elseif ($targetItemStatus === 'completed') {
                    $order->items()->where('status', '!=', 'cancelled')->update(['status' => 'completed']);
                } elseif ($targetItemStatus === 'cancelled') {
                    $order->items()->update(['status' => 'cancelled']);
                }
            }
        }

        $desc = in_array($newStatus, ['Batal', 'CANCELLED'], true)
            ? 'Membatalkan pesanan #'.$order->id
            : 'Mengubah status pesanan #'.$order->id.' dari '.$oldStatus.' menjadi '.$newStatus;

        $this->activityLog->execute('update_order_status', $desc, Order::class, $order->id);

        if ($order->order_status === 'READY') {
            DB::afterCommit(fn () => rescue(fn () => app(WhatsappNotificationService::class)->sendOrderReady($order)));
        }

        return response()->json(['success' => true]);
    }

    private function setBatchStatus(Request $request, int $orderId): JsonResponse
    {
        $order = Order::where('shop_id', Auth::user()->shop_id)->whereKey($orderId)->lockForUpdate()->firstOrFail();
        abort_if($order->isAwaitingStaticQrisPayment(), 422, 'Konfirmasi pembayaran QRIS sebelum memproses pesanan.');

        $validated = $request->validate([
            'batch_no' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'string'],
            'expected_status' => ['sometimes', 'in:new'],
        ]);

        $batchNo = (int) $validated['batch_no'];
        $rawStatus = $validated['status'];

        $itemStatusMap = [
            'new' => 'new',
            'Masuk' => 'new',
            'CONFIRMED' => 'new',
            'cooking' => 'cooking',
            'In Progress' => 'cooking',
            'PREPARING' => 'cooking',
            'ready' => 'ready',
            'Ready' => 'ready',
            'READY' => 'ready',
            'completed' => 'completed',
            'Completed' => 'completed',
            'COMPLETED' => 'completed',
            'cancelled' => 'cancelled',
            'Dibatalkan' => 'cancelled',
            'CANCELLED' => 'cancelled',
        ];
        $itemStatus = $itemStatusMap[$rawStatus] ?? 'new';

        $hasStatus = $this->schema->hasColumn('order_items', 'status');
        $hasBatch = $this->schema->hasColumn('order_items', 'batch_no');

        if (isset($validated['expected_status'])) {
            $batch = $order->items()->when($hasBatch, fn ($items) => $items->where('batch_no', $batchNo));
            abort_unless($hasStatus && $batch->exists() && ! $batch->where(fn ($items) => $items
                ->whereNull('status')->orWhere('status', '!=', $validated['expected_status']))->exists(), 409,
                'Status pesanan berubah. Muat ulang detail sebelum melanjutkan.');
        }

        if ($hasStatus) {
            if (in_array($itemStatus, ['cooking', 'ready', 'completed'], true)) {
                abort_if($order->order_status === 'CANCELLED', 422, 'Pesanan yang dibatalkan tidak bisa dikirim kembali.');
                $this->inventory->deductStockForOrder($order, $hasBatch ? $batchNo : null);
            } elseif ($itemStatus === 'cancelled' && ! $order->items()->where('batch_no', '!=', $batchNo)->where('status', '!=', 'cancelled')->exists()) {
                $this->inventory->reverseUnpreparedOrder($order, Auth::id());
            }

            $query = $order->items();
            if ($hasBatch) {
                $query->where('batch_no', $batchNo);
            }
            $query->update(['status' => $itemStatus]);

            $statuses = $order->items()->pluck('status')->all();
            if ($statuses !== []) {
                if (collect($statuses)->every(fn ($s): bool => $s === 'cancelled')) {
                    $order->order_status = 'CANCELLED';
                } elseif (collect($statuses)->every(fn ($s): bool => $s === 'completed')) {
                    $order->order_status = 'COMPLETED';
                } elseif (collect($statuses)->contains(fn ($s): bool => $s === 'cooking')) {
                    $order->order_status = 'PREPARING';
                } elseif (collect($statuses)->every(fn ($s): bool => in_array($s, ['ready', 'completed'], true))) {
                    $order->order_status = 'READY';
                } elseif (collect($statuses)->contains(fn ($s): bool => $s === 'new')) {
                    $order->order_status = ($order->payment_status === 'UNPAID' && $order->order_status === 'HOLD') ? 'HOLD' : 'CONFIRMED';
                }
                $order->save();
            }
        }

        $this->activityLog->execute(
            'update_order_batch_status',
            "Mengubah status batch #{$batchNo} pesanan #{$order->id} menjadi {$itemStatus}",
            Order::class,
            $order->id,
        );

        if ($order->order_status === 'READY') {
            DB::afterCommit(fn () => rescue(fn () => app(WhatsappNotificationService::class)->sendOrderReady($order)));
        }

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'batch_no' => $batchNo,
            'batch_status' => $itemStatus,
            'order_status' => $order->order_status,
        ]);
    }
}
