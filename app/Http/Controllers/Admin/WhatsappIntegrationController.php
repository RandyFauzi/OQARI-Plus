<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\HandcapApiException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Models\WhatsappConnection;
use App\Models\WhatsappMessageLog;
use App\Services\HandcapSaasService;
use App\Services\WhatsappNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WhatsappIntegrationController extends Controller
{
    public function index(Request $request, HandcapSaasService $handcap): View
    {
        $user = $this->authorizeTenantUser($request);
        $shop = $user->shop;
        $tenantId = $handcap->tenantIdForShop($shop->id);

        $connection = Schema::hasTable('whatsapp_connections')
            ? WhatsappConnection::firstOrCreate(
                ['shop_id' => $shop->id, 'session_id' => 'default'],
                ['tenant_id' => $tenantId, 'status' => 'disconnected'],
            )
            : new WhatsappConnection([
                'shop_id' => $shop->id,
                'session_id' => 'default',
                'tenant_id' => $tenantId,
                'status' => 'disconnected',
            ]);

        $settings = $connection->resolvedSettings();
        $customerCount = Order::where('shop_id', $shop->id)
            ->where('payment_status', 'PAID')
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->distinct('customer_phone')
            ->count('customer_phone');

        $outlets = $shop->branches_enabled
            ? $shop->branches()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        $recentLogs = Schema::hasTable('whatsapp_message_logs')
            ? WhatsappMessageLog::where('shop_id', $shop->id)->latest('id')->limit(10)->get()
            : collect();

        return view('Admin.WhatsApp.index', [
            'shop' => $shop,
            'connection' => $connection,
            'settings' => $settings,
            'customerCount' => $customerCount,
            'outlets' => $outlets,
            'recentLogs' => $recentLogs,
            'isConfigured' => filled(config('services.handcap.api_key')),
        ]);
    }

    public function connect(Request $request, HandcapSaasService $handcap): JsonResponse
    {
        $user = $this->authorizeTenantUser($request);
        $shop = $user->shop;
        $tenantId = $handcap->tenantIdForShop($shop->id);
        $sessionId = $this->validatedSessionId($request);

        try {
            $result = $handcap->connectSession($tenantId, $sessionId);
            $status = (string) ($result['data']['status'] ?? 'connecting');

            $this->syncConnection($shop->id, $tenantId, $sessionId, $status);

            return response()->json($result);
        } catch (HandcapApiException $e) {
            return $this->errorResponse($e);
        }
    }

    public function status(Request $request, HandcapSaasService $handcap): JsonResponse
    {
        $user = $this->authorizeTenantUser($request);
        $shop = $user->shop;
        $tenantId = $handcap->tenantIdForShop($shop->id);
        $sessionId = $this->validatedSessionId($request);

        try {
            $result = $handcap->getSessionStatus($tenantId, $sessionId);
            $status = (string) ($result['data']['status'] ?? 'disconnected');
            $phone = $result['data']['phoneNumber'] ?? $result['data']['phone'] ?? null;
            $qrDataUrl = $result['data']['qrDataUrl'] ?? null;

            $this->syncConnection(
                $shop->id,
                $tenantId,
                $sessionId,
                $status,
                is_string($phone) ? $phone : null,
                is_string($qrDataUrl) ? $qrDataUrl : null,
            );

            return response()->json($result);
        } catch (HandcapApiException $e) {
            if ($e->statusCode === 404) {
                $this->syncConnection($shop->id, $tenantId, $sessionId, 'disconnected');

                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'sessionId' => $sessionId,
                        'tenantId' => $tenantId,
                        'status' => 'disconnected',
                        'qr' => null,
                    ],
                ]);
            }

            return $this->errorResponse($e);
        }
    }

    public function disconnect(Request $request, HandcapSaasService $handcap): JsonResponse
    {
        $user = $this->authorizeTenantUser($request);
        $shop = $user->shop;
        $tenantId = $handcap->tenantIdForShop($shop->id);
        $sessionId = $this->validatedSessionId($request);

        try {
            $result = $handcap->disconnectSession($tenantId, $sessionId);
            $this->syncConnection($shop->id, $tenantId, $sessionId, 'disconnected');

            return response()->json($result);
        } catch (HandcapApiException $e) {
            return $this->errorResponse($e);
        }
    }

    public function testSend(Request $request, HandcapSaasService $handcap): JsonResponse
    {
        $user = $this->authorizeTenantUser($request);
        $shop = $user->shop;
        $tenantId = $handcap->tenantIdForShop($shop->id);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:25'],
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'session' => ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'priority' => ['nullable', 'in:high,normal'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = $handcap->sendMessage($tenantId, [
                'phone' => $validated['phone'],
                'message' => $validated['message'],
                'session' => $validated['session'] ?? 'default',
                'priority' => $validated['priority'] ?? 'normal',
                'idempotencyKey' => $validated['idempotency_key'] ?? ('test-'.$shop->id.'-'.Str::uuid()),
            ]);

            if (Schema::hasTable('whatsapp_message_logs')) {
                WhatsappMessageLog::create([
                    'shop_id' => $shop->id,
                    'tenant_id' => $tenantId,
                    'session_id' => $validated['session'] ?? 'default',
                    'direction' => 'outbound',
                    'job_id' => $result['data']['jobId'] ?? null,
                    'phone' => (string) ($result['data']['recipient'] ?? $validated['phone']),
                    'message' => $validated['message'],
                    'priority' => $validated['priority'] ?? 'normal',
                    'status' => (string) ($result['data']['status'] ?? 'queued'),
                ]);
            }

            return response()->json($result, 202);
        } catch (HandcapApiException $e) {
            return $this->errorResponse($e);
        }
    }

    public function saveSettings(Request $request, HandcapSaasService $handcap): JsonResponse
    {
        $user = $this->authorizeTenantUser($request);
        $shop = $user->shop;
        $tenantId = $handcap->tenantIdForShop($shop->id);

        $validated = $request->validate([
            'receipt_enabled' => ['nullable', 'boolean'],
            'receipt_template' => ['required', 'string', 'max:2000'],
            'receipt_include_image' => ['nullable', 'boolean'],
            'receipt_image' => ['nullable', 'image', 'max:3072'],
            'order_ready_enabled' => ['nullable', 'boolean'],
            'order_ready_template' => ['required', 'string', 'max:2000'],
            'promo_enabled' => ['nullable', 'boolean'],
            'promo_template' => ['required', 'string', 'max:2000'],
            'promo_include_image' => ['nullable', 'boolean'],
            'promo_image' => ['nullable', 'image', 'max:3072'],
        ]);

        $connection = WhatsappConnection::firstOrCreate(
            ['shop_id' => $shop->id, 'session_id' => 'default'],
            ['tenant_id' => $tenantId, 'status' => 'disconnected'],
        );

        $current = $connection->resolvedSettings();

        $receiptImageUrl = $current['receipt']['image_url'] ?? null;
        if ($request->hasFile('receipt_image')) {
            $path = $request->file('receipt_image')->store('whatsapp/'.$shop->id, 'public');
            $receiptImageUrl = asset('storage/'.$path);
        }

        $promoImageUrl = $current['promo']['image_url'] ?? null;
        if ($request->hasFile('promo_image')) {
            $path = $request->file('promo_image')->store('whatsapp/'.$shop->id, 'public');
            $promoImageUrl = asset('storage/'.$path);
        }

        $updated = [
            'receipt' => [
                'enabled' => $request->boolean('receipt_enabled'),
                'template' => $validated['receipt_template'],
                'include_image' => $request->boolean('receipt_include_image'),
                'image_url' => $receiptImageUrl,
            ],
            'order_ready' => [
                'enabled' => $request->boolean('order_ready_enabled'),
                'template' => $validated['order_ready_template'],
            ],
            'promo' => [
                'enabled' => $request->boolean('promo_enabled'),
                'template' => $validated['promo_template'],
                'include_image' => $request->boolean('promo_include_image'),
                'image_url' => $promoImageUrl,
            ],
        ];

        $connection->update(['settings' => $updated]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan & template WhatsApp berhasil disimpan.',
            'settings' => $updated,
        ]);
    }

    public function sendPromo(Request $request, HandcapSaasService $handcap, WhatsappNotificationService $wa): JsonResponse
    {
        $user = $this->authorizeTenantUser($request);
        $shop = $user->shop;
        $tenantId = $handcap->tenantIdForShop($shop->id);

        $validated = $request->validate([
            'target' => ['required', 'in:all_customers,manual'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'manual_phone' => ['nullable', 'string', 'min:8', 'max:25'],
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'include_image' => ['nullable', 'boolean'],
        ]);

        $connection = WhatsappConnection::where('shop_id', $shop->id)
            ->where('session_id', 'default')
            ->first();

        if (! $connection || $connection->status !== 'connected') {
            return response()->json([
                'status' => 'error',
                'message' => 'Hubungkan WhatsApp toko terlebih dahulu sebelum mengirim penawaran.',
            ], 422);
        }

        $settings = $connection->resolvedSettings();
        $mediaUrl = $request->boolean('include_image') && ! empty($settings['promo']['image_url'])
            ? (string) $settings['promo']['image_url']
            : null;

        if ($validated['target'] === 'manual') {
            $phone = trim((string) ($validated['manual_phone'] ?? ''));
            if ($phone === '') {
                return response()->json(['status' => 'error', 'message' => 'Masukkan nomor WhatsApp tujuan.'], 422);
            }
            $message = strtr($validated['message'], [
                '{nama_pelanggan}' => 'Kak',
                '{nama_toko}' => $shop->name,
            ]);
            $wa->dispatchMessage($shop->id, $tenantId, $phone, $message, 'normal', 'promo-manual-'.Str::uuid(), $mediaUrl);

            return response()->json([
                'status' => 'success',
                'sent_count' => 1,
                'message' => 'Penawaran berhasil dikirim ke antrean WhatsApp.',
            ], 202);
        }

        $customers = Order::where('shop_id', $shop->id)
            ->where('payment_status', 'PAID')
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->when(! empty($validated['branch_id']), fn ($q) => $q->where('branch_id', (int) $validated['branch_id']))
            ->selectRaw('customer_phone, MAX(customer_name) as customer_name')
            ->groupBy('customer_phone')
            ->limit(100)
            ->get();

        if ($customers->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Belum ada pelanggan dengan nomor WhatsApp yang tercatat.',
            ], 422);
        }

        $campaignKey = 'promo-'.Str::uuid();
        $queued = 0;
        foreach ($customers as $customer) {
            $message = strtr($validated['message'], [
                '{nama_pelanggan}' => $customer->customer_name ?: 'Kak',
                '{nama_toko}' => $shop->name,
            ]);
            if ($wa->dispatchMessage($shop->id, $tenantId, (string) $customer->customer_phone, $message, 'normal', $campaignKey.'-'.$queued, $mediaUrl)) {
                $queued++;
            }
        }

        return response()->json([
            'status' => 'success',
            'sent_count' => $queued,
            'message' => "Penawaran masuk antrean untuk {$queued} pelanggan.",
        ], 202);
    }

    private function authorizeTenantUser(Request $request): User
    {
        $user = $request->user();
        abort_unless(
            $user !== null
            && $user->shop_id !== null
            && $user->role !== 'superadmin'
            && $user->can('manage-settings'),
            403,
        );

        return $user;
    }

    private function validatedSessionId(Request $request): string
    {
        $validated = $request->validate([
            'session' => ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
        ]);

        return $validated['session'] ?? 'default';
    }

    private function syncConnection(int $shopId, string $tenantId, string $sessionId, string $status, ?string $phone = null, ?string $qrDataUrl = null): void
    {
        if (! Schema::hasTable('whatsapp_connections')) {
            return;
        }

        $attributes = [
            'tenant_id' => $tenantId,
            'status' => $status,
            'last_error' => null,
        ];
        if (Schema::hasColumn('whatsapp_connections', 'qr_data_url')) {
            $attributes['qr_data_url'] = $status === 'qr' ? $qrDataUrl : null;
        }
        if ($phone !== null && $phone !== '') {
            $attributes['phone_number'] = $phone;
        }
        if ($status === 'connected') {
            $attributes['last_connected_at'] = now();
        }

        WhatsappConnection::updateOrCreate(
            ['shop_id' => $shopId, 'session_id' => $sessionId],
            $attributes,
        );
    }

    private function errorResponse(HandcapApiException $e): JsonResponse
    {
        $status = $e->statusCode >= 400 && $e->statusCode < 600 ? $e->statusCode : 502;

        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], $status);
    }
}
