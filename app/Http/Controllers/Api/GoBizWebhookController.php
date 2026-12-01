<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GoBizWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secret = (string) config('services.gobiz.webhook_secret', '');
        $signature = (string) $request->header('X-GoBiz-Signature', '');
        if ($secret === '' || $signature === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        Log::info('GoBiz Webhook Received', ['notification_type' => $request->input('notification_type'), 'outlet_id' => $request->input('outlet_id')]);

        $payload = $request->all();

        if (! isset($payload['notification_type'])) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        if ($payload['notification_type'] === 'ORDER_CREATED') {
            $this->processNewOrder($payload);
        }

        return response()->json(['success' => true]);
    }

    protected function processNewOrder(array $payload): void
    {
        $outletId = $payload['outlet_id'] ?? null;
        if (! $outletId) {
            return;
        }

        $shop = Shop::where('gobiz_outlet_id', $outletId)->first();
        if (! $shop) {
            Log::warning("GoBiz Webhook: Shop not found for outlet {$outletId}");

            return;
        }

        $orderData = $payload['order'] ?? [];
        if (empty($orderData) || empty($orderData['order_id'])) {
            return;
        }

        $goBizOrderId = (string) $orderData['order_id'];

        $existingOrder = Order::where('shop_id', $shop->id)
            ->where('customer_name', "GoFood - {$goBizOrderId}")
            ->first();

        if ($existingOrder) {
            return;
        }

        $totalPrice = (float) ($orderData['total_price'] ?? 0);

        $order = Order::create([
            'shop_id' => $shop->id,
            'table_id' => null,
            'customer_name' => "GoFood - {$goBizOrderId}",
            'customer_phone' => null,
            'payment_method' => 'OTHER',
            'fulfillment_type' => 'DELIVERY',
            'order_status' => 'CONFIRMED',
            'payment_status' => 'PAID',
            'subtotal' => $totalPrice,
            'grand_total' => $totalPrice,
            'amount_paid' => $totalPrice,
        ]);

        $items = $orderData['items'] ?? [];
        foreach ($items as $item) {
            $productId = $item['partner_item_id'] ?? null;
            $product = $productId ? Product::where('shop_id', $shop->id)->find($productId) : null;
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $itemSubtotal = (float) ($item['total_price'] ?? 0);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product?->id,
                'product_name' => $product?->name ?? (string) ($item['name'] ?? 'GoFood Item'),
                'quantity' => $qty,
                'unit_price' => $qty > 0 ? $itemSubtotal / $qty : 0,
                'subtotal' => $itemSubtotal,
            ]);
        }
    }
}
