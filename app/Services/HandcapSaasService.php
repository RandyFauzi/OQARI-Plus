<?php

namespace App\Services;

use App\Exceptions\HandcapApiException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HandcapSaasService
{
    private string $baseUrl;

    private string $apiKey;

    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.handcap.base_url', 'https://handcap.appku.site'), '/');
        $this->apiKey = (string) config('services.handcap.api_key', '');
        $this->timeout = max(10, (int) config('services.handcap.timeout', 15));
    }

    public function tenantIdForShop(int $shopId): string
    {
        return 'tenant_'.$shopId;
    }

    /**
     * @return array<string, mixed>
     */
    public function connectSession(string $tenantId, string $sessionId = 'default'): array
    {
        $response = $this->client($tenantId)->post('/api/v1/sessions', [
            'sessionId' => $sessionId,
        ]);

        return $this->decodeResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSessionStatus(string $tenantId, string $sessionId = 'default'): array
    {
        $response = $this->client($tenantId)->get('/api/v1/sessions/'.rawurlencode($sessionId));

        return $this->decodeResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function listTenantSessions(string $tenantId): array
    {
        $response = $this->client($tenantId)->get('/api/v1/sessions');

        return $this->decodeResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function disconnectSession(string $tenantId, string $sessionId = 'default'): array
    {
        $response = $this->client($tenantId)->delete('/api/v1/sessions/'.rawurlencode($sessionId));

        return $this->decodeResponse($response);
    }

    /**
     * @param  array{phone: string, message: string, session?: string, priority?: string, idempotencyKey: string, mediaUrl?: ?string, mediaType?: ?string}  $payload
     * @return array<string, mixed>
     */
    public function sendMessage(string $tenantId, array $payload): array
    {
        $client = $this->client($tenantId);
        if (! empty($payload['idempotencyKey'])) {
            $client = $client->withHeaders([
                'Idempotency-Key' => (string) $payload['idempotencyKey'],
            ]);
        }

        $priority = (string) ($payload['priority'] ?? 'normal');

        $body = [
            'phone' => $this->normalizePhone((string) $payload['phone']),
            'message' => (string) $payload['message'],
            'session' => (string) ($payload['session'] ?? 'default'),
            'priority' => in_array($priority, ['high', 'normal'], true) ? $priority : 'normal',
        ];

        if (! empty($payload['mediaUrl'])) {
            $body['mediaUrl'] = (string) $payload['mediaUrl'];
            $body['mediaType'] = (string) ($payload['mediaType'] ?? 'image');
        }

        $response = $client->post('/api/v2/messages', $body);

        if ($response->status() === 403) {
            throw new HandcapApiException('Tenant sedang disuspend di WhatsApp Gateway.', 403, $response->json());
        }
        if ($response->status() === 409) {
            throw new HandcapApiException('Idempotency-Key sama dipakai untuk pesan berbeda.', 409, $response->json());
        }
        if ($response->status() === 429) {
            throw new HandcapApiException('Batas pengiriman pesan per menit (rate limit) tercapai. Silakan coba lagi sesaat lagi.', 429, $response->json());
        }

        return $this->decodeResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function getMessageJobStatus(string $jobId, ?string $tenantId = null): array
    {
        $client = $tenantId ? $this->client($tenantId) : $this->adminClient();
        $response = $client->get('/api/v2/messages/'.rawurlencode($jobId));

        return $this->decodeResponse($response);
    }

    /**
     * @param  array{name: string, rateLimitPerMin?: int}  $attributes
     * @return array<string, mixed>
     */
    public function upsertTenant(string $externalTenantId, array $attributes): array
    {
        $this->assertValidTenantId($externalTenantId);

        $response = $this->adminClient()->post('/api/v1/tenants', array_filter([
            'externalTenantId' => $externalTenantId,
            'name' => $attributes['name'] ?? null,
            'rateLimitPerMin' => $attributes['rateLimitPerMin'] ?? null,
        ], fn ($value) => $value !== null));

        return $this->decodeResponse($response);
    }

    /**
     * @param  array{status?: string, rateLimitPerMin?: int}  $attributes
     * @return array<string, mixed>
     */
    public function updateTenantStatus(string $externalTenantId, array $attributes): array
    {
        $this->assertValidTenantId($externalTenantId);

        $response = $this->adminClient()->patch('/api/v1/tenants/'.rawurlencode($externalTenantId), array_filter([
            'status' => $attributes['status'] ?? null,
            'rateLimitPerMin' => $attributes['rateLimitPerMin'] ?? null,
        ], fn ($value) => $value !== null));

        return $this->decodeResponse($response);
    }

    private function client(string $tenantId): PendingRequest
    {
        $this->assertConfigured();
        $this->assertValidTenantId($tenantId);

        return Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->acceptJson()
            ->asJson()
            ->withToken($this->apiKey)
            ->withHeaders([
                'X-Tenant-Id' => $tenantId,
            ]);
    }

    private function adminClient(): PendingRequest
    {
        $this->assertConfigured();

        return Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->acceptJson()
            ->asJson()
            ->withToken($this->apiKey);
    }

    private function assertConfigured(): void
    {
        if ($this->baseUrl === '' || $this->apiKey === '') {
            throw new HandcapApiException('Konfigurasi HANDCAP_BASE_URL atau HANDCAP_API_KEY belum diisi di .env.', 503);
        }
    }

    private function assertValidTenantId(string $tenantId): void
    {
        if (! preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $tenantId)) {
            throw new HandcapApiException('Format X-Tenant-Id tidak valid (1-64 karakter alfanumerik, - atau _).', 422);
        }
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(Response $response): array
    {
        $json = $response->json();

        if ($response->failed()) {
            $message = is_array($json) && isset($json['message'])
                ? (string) $json['message']
                : 'Gagal terhubung ke HANDCAP WhatsApp Gateway (HTTP '.$response->status().').';

            throw new HandcapApiException($message, $response->status(), is_array($json) ? $json : null);
        }

        return is_array($json) ? $json : [];
    }
}
