<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\HandcapApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WhatsappConnection;
use App\Models\WhatsappMessageLog;
use App\Services\HandcapSaasService;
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

        return view('Admin.WhatsApp.index', [
            'shop' => $shop,
            'tenantId' => $tenantId,
            'connection' => $connection,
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
