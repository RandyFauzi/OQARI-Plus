<?php

namespace Tests\Feature;

use App\Exceptions\HandcapApiException;
use App\Models\Shop;
use App\Models\User;
use App\Models\WhatsappConnection;
use App\Models\WhatsappMessageLog;
use App\Services\HandcapSaasService;
use App\Services\WhatsappNotificationService;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HandcapWhatsappIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.handcap.base_url' => 'https://handcap.appku.site',
            'services.handcap.api_key' => 'hc_test_secret_key',
            'services.handcap.webhook_secret' => 'hc_webhook_secret_123',
            'services.handcap.timeout' => 15,
        ]);
    }

    public function test_owner_can_connect_poll_qr_send_test_message_and_disconnect_with_tenant_isolation(): void
    {
        $shopA = Shop::factory()->create(['name' => 'Shop A']);
        $shopB = Shop::factory()->create(['name' => 'Shop B']);
        $ownerA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'owner']);
        $cashierA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'cashier']);

        Http::fake([
            'https://handcap.appku.site/api/v1/sessions' => Http::response([
                'status' => 'success',
                'data' => ['sessionId' => 'default', 'tenantId' => 'tenant_'.$shopA->id, 'status' => 'connecting'],
            ], 200),
            'https://handcap.appku.site/api/v1/sessions/default' => Http::sequence()
                ->push([
                    'status' => 'success',
                    'data' => [
                        'sessionId' => 'default',
                        'tenantId' => 'tenant_'.$shopA->id,
                        'status' => 'qr',
                        'qr' => '2@mock-qr-string',
                        'qrDataUrl' => 'data:image/png;base64,iVBORw0KGgo=',
                    ],
                ], 200)
                ->push(['status' => 'success', 'data' => ['status' => 'disconnected']], 200),
            'https://handcap.appku.site/api/v2/messages' => Http::response([
                'status' => 'success',
                'data' => [
                    'jobId' => 'JOB_12345',
                    'recipient' => '628123456789',
                    'status' => 'queued',
                    'deduplicated' => false,
                ],
            ], 202),
        ]);

        // Cashier without manage-settings is forbidden
        $this->actingAs($cashierA)->get(route('admin.integrations.whatsapp'))->assertForbidden();
        $this->actingAs($cashierA)->postJson(route('api.wa.connect'))->assertForbidden();

        // Owner loads dashboard page (cafe-owner friendly, no developer jargon)
        $this->actingAs($ownerA)
            ->get(route('admin.integrations.whatsapp'))
            ->assertOk()
            ->assertSee('WhatsApp Toko')
            ->assertSee('Pesan Otomatis &amp; Template Chat', false)
            ->assertDontSee('tenant_'.$shopA->id)
            ->assertDontSee('HANDCAP');

        // Connect session
        $this->actingAs($ownerA)
            ->postJson(route('api.wa.connect'))
            ->assertOk()
            ->assertJsonPath('data.status', 'connecting');

        // Poll QR status
        $this->actingAs($ownerA)
            ->getJson(route('api.wa.status'))
            ->assertOk()
            ->assertJsonPath('data.status', 'qr')
            ->assertJsonPath('data.qrDataUrl', 'data:image/png;base64,iVBORw0KGgo=');

        // Test send message (v2 queue + Idempotency-Key)
        $this->actingAs($ownerA)
            ->postJson(route('api.wa.test-send'), [
                'phone' => '08123456789',
                'message' => 'Halo OTP 1234',
                'priority' => 'high',
                'idempotency_key' => 'otp-test-1',
            ])
            ->assertStatus(202)
            ->assertJsonPath('data.jobId', 'JOB_12345');

        // Disconnect session
        $this->actingAs($ownerA)
            ->postJson(route('api.wa.disconnect'))
            ->assertOk();

        // Verify strict X-Tenant-Id & Bearer token headers on every request
        Http::assertSent(function (HttpClientRequest $request) use ($shopA, $shopB): bool {
            $hasAuth = $request->hasHeader('Authorization', 'Bearer hc_test_secret_key');
            $hasTenant = $request->hasHeader('X-Tenant-Id', 'tenant_'.$shopA->id)
                && ! $request->hasHeader('X-Tenant-Id', 'tenant_'.$shopB->id);

            return $hasAuth && $hasTenant;
        });

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://handcap.appku.site/api/v2/messages'
                && $request->hasHeader('Idempotency-Key', 'otp-test-1')
                && $request['phone'] === '628123456789'
                && $request['priority'] === 'high';
        });
    }

    public function test_handcap_service_handles_v2_error_codes_and_tenant_admin_methods(): void
    {
        Http::fake([
            'https://handcap.appku.site/api/v1/tenants' => Http::response(['status' => 'success'], 200),
            'https://handcap.appku.site/api/v1/tenants/tenant_101' => Http::response(['status' => 'success'], 200),
            'https://handcap.appku.site/api/v2/messages/JOB_99' => Http::response(['status' => 'success', 'data' => ['status' => 'sent']], 200),
            'https://handcap.appku.site/api/v2/messages' => Http::sequence()
                ->push(['message' => 'Suspended'], 403)
                ->push(['message' => 'Conflict'], 409)
                ->push(['message' => 'Rate limited'], 429),
        ]);

        $service = app(HandcapSaasService::class);
        $service->upsertTenant('tenant_101', ['name' => 'Toko 101', 'rateLimitPerMin' => 30]);
        $service->updateTenantStatus('tenant_101', ['status' => 'active', 'rateLimitPerMin' => 60]);
        $job = $service->getMessageJobStatus('JOB_99', 'tenant_101');
        $this->assertSame('sent', $job['data']['status']);

        foreach ([403, 409, 429] as $expectedCode) {
            try {
                $service->sendMessage('tenant_101', [
                    'phone' => '628111111111',
                    'message' => 'Test',
                    'idempotencyKey' => 'key-'.$expectedCode,
                ]);
                $this->fail('Expected HandcapApiException for HTTP '.$expectedCode);
            } catch (HandcapApiException $e) {
                $this->assertSame($expectedCode, $e->statusCode);
            }
        }
    }

    public function test_handcap_webhook_verifies_hmac_signature_and_updates_connection_status(): void
    {
        $shop = Shop::factory()->create();
        $tenantId = 'tenant_'.$shop->id;

        WhatsappConnection::create([
            'shop_id' => $shop->id,
            'session_id' => 'default',
            'tenant_id' => $tenantId,
            'status' => 'qr',
        ]);

        $payload = json_encode([
            'data' => [
                'tenantId' => $tenantId,
                'sessionId' => 'default',
                'status' => 'connected',
                'phoneNumber' => '628123456789',
            ],
        ], JSON_THROW_ON_ERROR);

        $timestamp = (string) time();
        $validSig = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$payload, 'hc_webhook_secret_123');

        // Invalid signature -> 401
        $this->call('POST', '/api/webhooks/handcap', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HANDCAP_TIMESTAMP' => $timestamp,
            'HTTP_X_HANDCAP_EVENT' => 'session.update',
            'HTTP_X_HANDCAP_SIGNATURE' => 'sha256=invalid',
        ], $payload)->assertStatus(401);

        // Valid signature -> 200 & updates DB
        $this->call('POST', '/api/webhooks/handcap', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HANDCAP_TIMESTAMP' => $timestamp,
            'HTTP_X_HANDCAP_EVENT' => 'session.update',
            'HTTP_X_HANDCAP_SIGNATURE' => $validSig,
        ], $payload)
            ->assertOk()
            ->assertJson(['received' => true]);

        $this->assertDatabaseHas('whatsapp_connections', [
            'shop_id' => $shop->id,
            'tenant_id' => $tenantId,
            'status' => 'connected',
            'phone_number' => '628123456789',
        ]);

        // session.update with status=qr stores qrDataUrl
        $qrPayload = json_encode([
            'data' => [
                'tenantId' => $tenantId,
                'sessionId' => 'default',
                'status' => 'qr',
                'qrDataUrl' => 'data:image/png;base64,QR123',
            ],
        ], JSON_THROW_ON_ERROR);
        $qrSig = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$qrPayload, 'hc_webhook_secret_123');

        $this->call('POST', '/api/webhooks/handcap', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HANDCAP_TIMESTAMP' => $timestamp,
            'HTTP_X_HANDCAP_EVENT' => 'session.update',
            'HTTP_X_HANDCAP_SIGNATURE' => $qrSig,
        ], $qrPayload)->assertOk();

        $this->assertDatabaseHas('whatsapp_connections', [
            'shop_id' => $shop->id,
            'status' => 'qr',
            'qr_data_url' => 'data:image/png;base64,QR123',
        ]);

        // message.status updates outbound log
        WhatsappMessageLog::create([
            'shop_id' => $shop->id,
            'tenant_id' => $tenantId,
            'session_id' => 'default',
            'direction' => 'outbound',
            'job_id' => 'JOB_WEBHOOK_1',
            'phone' => '628123456789',
            'message' => 'Test status',
            'priority' => 'high',
            'status' => 'queued',
        ]);

        $msgStatusPayload = json_encode([
            'data' => [
                'tenantId' => $tenantId,
                'sessionId' => 'default',
                'jobId' => 'JOB_WEBHOOK_1',
                'msgId' => 'MSG_ABC_1',
                'recipient' => '628123456789',
                'status' => 'sent',
            ],
        ], JSON_THROW_ON_ERROR);
        $msgStatusSig = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$msgStatusPayload, 'hc_webhook_secret_123');

        $this->call('POST', '/api/webhooks/handcap', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HANDCAP_TIMESTAMP' => $timestamp,
            'HTTP_X_HANDCAP_EVENT' => 'message.status',
            'HTTP_X_HANDCAP_SIGNATURE' => $msgStatusSig,
        ], $msgStatusPayload)->assertOk();

        $this->assertDatabaseHas('whatsapp_message_logs', [
            'job_id' => 'JOB_WEBHOOK_1',
            'msg_id' => 'MSG_ABC_1',
            'status' => 'sent',
        ]);

        // message.inbound stores incoming chat
        $inboundPayload = json_encode([
            'data' => [
                'tenantId' => $tenantId,
                'sessionId' => 'default',
                'msgId' => 'INBOUND_1',
                'from' => '628999888777',
                'message' => 'Halo kak, pesanan saya ready?',
            ],
        ], JSON_THROW_ON_ERROR);
        $inboundSig = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$inboundPayload, 'hc_webhook_secret_123');

        $this->call('POST', '/api/webhooks/handcap', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HANDCAP_TIMESTAMP' => $timestamp,
            'HTTP_X_HANDCAP_EVENT' => 'message.inbound',
            'HTTP_X_HANDCAP_SIGNATURE' => $inboundSig,
        ], $inboundPayload)->assertOk();

        $this->assertDatabaseHas('whatsapp_message_logs', [
            'shop_id' => $shop->id,
            'direction' => 'inbound',
            'msg_id' => 'INBOUND_1',
            'phone' => '628999888777',
            'status' => 'received',
        ]);
    }

    public function test_owner_can_save_automation_templates_and_send_promo_or_order_receipt(): void
    {
        $shop = Shop::factory()->create(['name' => 'Burgerkat Cafe']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $tenantId = 'tenant_'.$shop->id;

        WhatsappConnection::create([
            'shop_id' => $shop->id,
            'session_id' => 'default',
            'tenant_id' => $tenantId,
            'status' => 'connected',
            'phone_number' => '628111111111',
        ]);

        Http::fake([
            'https://handcap.appku.site/api/v2/messages' => Http::response([
                'status' => 'success',
                'data' => ['jobId' => 'JOB_AUTO_1', 'recipient' => '628123456789', 'status' => 'queued'],
            ], 202),
        ]);

        $this->actingAs($owner)
            ->postJson(route('api.wa.settings'), [
                'receipt_enabled' => true,
                'receipt_template' => 'Struk #{no_order} di {nama_toko} total {total}',
                'receipt_include_image' => false,
                'order_ready_enabled' => true,
                'order_ready_template' => 'Pesanan #{no_order} siap diambil!',
                'promo_enabled' => true,
                'promo_template' => 'Halo {nama_pelanggan}, promo {nama_toko}!',
                'promo_include_image' => false,
            ])
            ->assertOk()
            ->assertJsonPath('settings.receipt.enabled', true)
            ->assertJsonPath('settings.order_ready.enabled', true);

        $this->actingAs($owner)
            ->postJson(route('api.wa.promo'), [
                'target' => 'manual',
                'manual_phone' => '08123456789',
                'message' => 'Halo {nama_pelanggan}, promo {nama_toko}!',
                'include_image' => false,
            ])
            ->assertStatus(202)
            ->assertJsonPath('sent_count', 1);

        $order = OrderFactory::new()->create([
            'shop_id' => $shop->id,
            'customer_name' => 'Budi',
            'customer_phone' => '08123456789',
            'grand_total' => 45000,
            'payment_status' => 'PAID',
        ]);

        app(WhatsappNotificationService::class)->sendOrderReceipt($order);

        Http::assertSent(fn (HttpClientRequest $req): bool => str_contains((string) $req['message'], 'Struk #'.$order->id.' di Burgerkat Cafe total Rp 45.000'));
    }
}
