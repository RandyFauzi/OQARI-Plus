<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\WhatsappConnection;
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

        $mappedStatus = match ($rawStatus) {
            'connected' => 'connected',
            'logged_out', 'disconnected' => 'disconnected',
            'qr' => 'qr',
            'connecting' => 'connecting',
            default => $rawStatus ?: 'disconnected',
        };

        if ($tenantId === '') {
            return;
        }

        $updates = ['status' => $mappedStatus];
        if ($mappedStatus === 'connected') {
            $updates['last_connected_at'] = now();
            $updates['last_error'] = null;
        }
        if (! empty($data['phoneNumber']) || ! empty($data['phone'])) {
            $updates['phone_number'] = (string) ($data['phoneNumber'] ?? $data['phone']);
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
        $status = (string) ($data['status'] ?? '');
        if ($status === 'failed') {
            Log::warning('HANDCAP message delivery failed', [
                'jobId' => $data['jobId'] ?? null,
                'tenantId' => $data['tenantId'] ?? null,
                'error' => $data['error'] ?? null,
            ]);
        }
    }
}
