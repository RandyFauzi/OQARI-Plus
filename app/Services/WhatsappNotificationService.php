<?php

namespace App\Services;

use App\Exceptions\HandcapApiException;
use App\Models\Order;
use App\Models\Shop;
use App\Models\WhatsappConnection;
use App\Models\WhatsappMessageLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class WhatsappNotificationService
{
    public function __construct(private HandcapSaasService $handcap) {}

    public function sendOrderReceipt(Order $order): void
    {
        $this->sendForOrder($order, 'receipt', 'order-receipt-'.$order->id);
    }

    public function sendOrderReady(Order $order): void
    {
        $this->sendForOrder($order, 'order_ready', 'order-ready-'.$order->id);
    }

    public function sendOtp(Shop $shop, string $phone, string $otpCode, string $idempotencyKey): void
    {
        $connection = $this->connectedSession($shop->id);
        if (! $connection || trim($phone) === '') {
            return;
        }

        $message = "Kode OTP *{$shop->name}* Anda: *{$otpCode}*. Jangan bagikan kode ini kepada siapa pun.";

        $this->dispatchMessage(
            $shop->id,
            $connection->tenant_id,
            $phone,
            $message,
            'high',
            $idempotencyKey,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function dispatchMessage(
        int $shopId,
        string $tenantId,
        string $phone,
        string $message,
        string $priority = 'normal',
        ?string $idempotencyKey = null,
        ?string $mediaUrl = null,
    ): ?array {
        if (! config('services.handcap.api_key') || trim($phone) === '') {
            return null;
        }

        $key = $idempotencyKey ?: ('wa-'.$shopId.'-'.md5($phone.$message.microtime(true)));

        try {
            $result = $this->handcap->sendMessage($tenantId, array_filter([
                'phone' => $phone,
                'message' => $message,
                'session' => 'default',
                'priority' => $priority,
                'idempotencyKey' => $key,
                'mediaUrl' => $mediaUrl,
                'mediaType' => $mediaUrl ? 'image' : null,
            ], fn ($value) => $value !== null));

            if (Schema::hasTable('whatsapp_message_logs')) {
                WhatsappMessageLog::create([
                    'shop_id' => $shopId,
                    'tenant_id' => $tenantId,
                    'session_id' => 'default',
                    'direction' => 'outbound',
                    'job_id' => $result['data']['jobId'] ?? null,
                    'phone' => (string) ($result['data']['recipient'] ?? $phone),
                    'message' => $message,
                    'priority' => $priority,
                    'status' => (string) ($result['data']['status'] ?? 'queued'),
                ]);
            }

            return $result;
        } catch (HandcapApiException $e) {
            Log::warning('WhatsApp notification skipped/failed', [
                'shop_id' => $shopId,
                'status' => $e->statusCode,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function sendForOrder(Order $order, string $featureKey, string $idempotencyKey): void
    {
        $phone = trim((string) ($order->customer_phone ?? ''));
        if ($phone === '') {
            return;
        }

        $connection = $this->connectedSession((int) $order->shop_id);
        if (! $connection) {
            return;
        }

        $settings = $connection->resolvedSettings();
        $feature = $settings[$featureKey] ?? null;
        if (! is_array($feature) || empty($feature['enabled'])) {
            return;
        }

        $order->loadMissing(['shop', 'branch', 'items']);
        $template = (string) ($feature['template'] ?? '');
        if (trim($template) === '') {
            return;
        }

        $itemsSummary = $order->items->map(function ($item): string {
            $name = $item->product_name ?? 'Menu';

            return "• {$item->quantity}x {$name}";
        })->implode("\n");

        $receiptUrl = URL::signedRoute('receipt.web', ['order' => $order->id]);
        $replacements = [
            '{nama_pelanggan}' => $order->customer_name ?: 'Kak',
            '{nama_toko}' => $order->shop?->name ?? 'Toko',
            '{outlet}' => $order->branch?->name ?? ($order->shop?->name ?? 'Outlet'),
            '{no_order}' => (string) $order->id,
            '{total}' => 'Rp '.number_format((float) $order->grand_total, 0, ',', '.'),
            '{daftar_menu}' => $itemsSummary ?: '-',
            '{link_struk}' => $receiptUrl,
        ];

        $message = strtr($template, $replacements);
        $mediaUrl = ! empty($feature['include_image']) && ! empty($feature['image_url'])
            ? (string) $feature['image_url']
            : null;

        $this->dispatchMessage(
            (int) $order->shop_id,
            $connection->tenant_id,
            $phone,
            $message,
            'normal',
            $idempotencyKey,
            $mediaUrl,
        );
    }

    private function connectedSession(int $shopId): ?WhatsappConnection
    {
        if (! Schema::hasTable('whatsapp_connections')) {
            return null;
        }

        return WhatsappConnection::where('shop_id', $shopId)
            ->where('session_id', 'default')
            ->where('status', 'connected')
            ->first();
    }
}
