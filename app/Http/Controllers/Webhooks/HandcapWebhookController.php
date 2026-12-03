<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\WhatsappConnection;
use App\Models\WhatsappMessageLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class HandcapWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.handcap.webhook_secret', '');
        $timestamp = (string) $request->header('X-Handcap-Timestamp', '');
        $event = (string) $request->header('X-Handcap-Event', '');
        $signature = (string) $request->header('X-Handcap-Signature', '');
        $rawBody = $request->getContent();

        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);

        if ($secret === '' || $timestamp === '' || $signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            $payload = [];
        }

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        match ($event) {
            'session.update' => $this->handleSessionUpdate($data),
            'message.status' => $this->handleMessageStatus($data),
            'message.inbound' => $this->handleMessageInbound($data),
            'webhook.test' => Log::info('HANDCAP webhook test received', ['timestamp' => $timestamp]),
            default => Log::info('HANDCAP webhook event received', ['event' => $event]),
        };

        return response()->json(['received' => true]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleSessionUpdate(array $data): void
    {
        if (! Schema::hasTable('whatsapp_connections')) {
            return;
        }

        $tenantId = (string) ($data['tenantId'] ?? $data['tenant_id'] ?? '');
        $sessionId = (string) ($data['sessionId'] ?? $data['session_id'] ?? 'default');
        $rawStatus = (string) ($data['status'] ?? '');

        if ($tenantId === '') {
            return;
        }

        $mappedStatus = match ($rawStatus) {
            'connected' => 'connected',
            'logged_out', 'disconnected' => 'disconnected',
            'qr' => 'qr',
            'connecting' => 'connecting',
            default => $rawStatus ?: 'disconnected',
        };

        $updates = ['status' => $mappedStatus];
        if ($mappedStatus === 'connected') {
            $updates['last_connected_at'] = now();
            $updates['last_error'] = null;
        }
        if (Schema::hasColumn('whatsapp_connections', 'qr_data_url')) {
            $updates['qr_data_url'] = $mappedStatus === 'qr'
                ? (isset($data['qrDataUrl']) && is_string($data['qrDataUrl']) ? $data['qrDataUrl'] : null)
                : null;
        }
        if (! empty($data['phoneNumber']) || ! empty($data['phone'])) {
            $updates['phone_number'] = (string) ($data['phoneNumber'] ?? $data['phone']);
        }

        $shopId = $this->resolveShopId($tenantId);
        if ($shopId !== null) {
            WhatsappConnection::updateOrCreate(
                ['shop_id' => $shopId, 'session_id' => $sessionId],
                ['tenant_id' => $tenantId] + $updates,
            );

            return;
        }

        WhatsappConnection::where('tenant_id', $tenantId)
            ->where('session_id', $sessionId)
            ->update($updates);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleMessageStatus(array $data): void
    {
        $tenantId = (string) ($data['tenantId'] ?? $data['tenant_id'] ?? '');
        $jobId = (string) ($data['jobId'] ?? $data['job_id'] ?? '');
        $status = (string) ($data['status'] ?? '');
        $msgId = isset($data['msgId']) ? (string) $data['msgId'] : null;
        $error = isset($data['error']) ? (string) $data['error'] : null;

        if ($status === 'failed') {
            Log::warning('HANDCAP message delivery failed', [
                'jobId' => $jobId,
                'tenantId' => $tenantId,
                'error' => $error,
            ]);
        }

        if (! Schema::hasTable('whatsapp_message_logs') || $jobId === '') {
            return;
        }

        $updates = [
            'status' => $status ?: 'unknown',
            'msg_id' => $msgId,
            'error' => $error,
        ];
        if ($status === 'sent') {
            $updates['sent_at'] = now();
        }

        WhatsappMessageLog::where('job_id', $jobId)
            ->when($tenantId !== '', fn ($q) => $q->where('tenant_id', $tenantId))
            ->update($updates);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleMessageInbound(array $data): void
    {
        if (! Schema::hasTable('whatsapp_message_logs')) {
            return;
        }

        $tenantId = (string) ($data['tenantId'] ?? $data['tenant_id'] ?? '');
        $sessionId = (string) ($data['sessionId'] ?? $data['session_id'] ?? 'default');
        $shopId = $this->resolveShopId($tenantId);

        if ($shopId === null || $tenantId === '') {
            return;
        }

        WhatsappMessageLog::create([
            'shop_id' => $shopId,
            'tenant_id' => $tenantId,
            'session_id' => $sessionId,
            'direction' => 'inbound',
            'msg_id' => isset($data['msgId']) ? (string) $data['msgId'] : null,
            'phone' => (string) ($data['from'] ?? ''),
            'message' => (string) ($data['message'] ?? ''),
            'priority' => 'normal',
            'status' => 'received',
        ]);
    }

    private function resolveShopId(string $tenantId): ?int
    {
        if (preg_match('/^tenant_(\d+)$/', $tenantId, $matches)) {
            return (int) $matches[1];
        }

        return WhatsappConnection::where('tenant_id', $tenantId)->value('shop_id');
    }
}
