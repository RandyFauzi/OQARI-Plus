<?php

namespace Tests\Feature;

use App\Models\McpConnection;
use App\Models\Order;
use App\Models\PlatformAnnouncement;
use App\Models\Shop;
use App\Models\SuperAdminAuditLog;
use App\Models\User;
use App\Models\WhatsappConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperAdminPlatformModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_access_new_superadmin_modules(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);

        $this->actingAs($owner)->get(route('superadmin.audit-logs.index'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('superadmin.retention.index'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('superadmin.integrations.index'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('superadmin.system.index'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_audit_log_page_filters_by_actor_action_and_search(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null, 'name' => 'Alpha Admin']);
        $otherAdmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null, 'name' => 'Beta Admin']);

        SuperAdminAuditLog::create([
            'actor_id' => $superadmin->id,
            'action' => 'shop.suspended',
            'target_type' => 'Shop',
            'target_id' => 1,
            'target_label' => 'Kopi Terlambat',
            'ip_address' => '127.0.0.1',
        ]);

        SuperAdminAuditLog::create([
            'actor_id' => $otherAdmin->id,
            'action' => 'user.created',
            'target_type' => 'User',
            'target_id' => 2,
            'target_label' => 'Budi Santoso',
            'ip_address' => '127.0.0.2',
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.audit-logs.index', ['action' => 'shop.suspended', 'search' => 'Kopi Terlambat']))
            ->assertOk()
            ->assertSee('Kopi Terlambat')
            ->assertDontSee('Budi Santoso');
    }

    public function test_retention_monitor_lists_onboarding_trial_expiring_and_dormant_shops(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null]);

        $onboardingShop = Shop::factory()->create([
            'name' => 'Toko Onboarding Macet',
            'onboarding_status' => 'in_progress',
            'onboarding_step' => 'sales_mode',
            'status' => 'onboarding',
        ]);

        $trialShop = Shop::factory()->create([
            'name' => 'Toko Trial Hampir Habis',
            'onboarding_status' => 'completed',
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(2),
        ]);

        $dormantShop = Shop::factory()->create([
            'name' => 'Toko Dormant Lama',
            'onboarding_status' => 'completed',
            'status' => 'active',
            'last_active_at' => now()->subDays(20),
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.retention.index', ['tab' => 'onboarding']))
            ->assertOk()
            ->assertSee($onboardingShop->name)
            ->assertDontSee($trialShop->name);

        $this->get(route('superadmin.retention.index', ['tab' => 'trial_expiring']))
            ->assertOk()
            ->assertSee($trialShop->name)
            ->assertDontSee($dormantShop->name);

        $this->get(route('superadmin.retention.index', ['tab' => 'dormant']))
            ->assertOk()
            ->assertSee($dormantShop->name)
            ->assertDontSee($onboardingShop->name);
    }

    public function test_integrations_monitor_displays_whatsapp_and_can_revoke_mcp(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null]);
        $shop = Shop::factory()->create(['name' => 'Kopi Terkoneksi']);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);

        WhatsappConnection::create([
            'shop_id' => $shop->id,
            'session_id' => 'default',
            'tenant_id' => 'tenant_'.$shop->id,
            'status' => 'disconnected',
            'phone_number' => '628123456789',
            'last_error' => 'Session expired',
        ]);

        $mcp = McpConnection::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'name' => 'Claude Desktop Toko',
            'role' => 'owner',
            'token_hash' => hash('sha256', 'secret-token'),
            'token_suffix' => 'abcd',
            'token_encrypted' => 'secret-token',
            'abilities' => ['read'],
            'account_version' => 0,
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.integrations.index', ['tab' => 'whatsapp']))
            ->assertOk()
            ->assertSee('Kopi Terkoneksi')
            ->assertSee('Session expired');

        $this->get(route('superadmin.integrations.index', ['tab' => 'mcp']))
            ->assertOk()
            ->assertSee('Claude Desktop Toko');

        $this->post(route('superadmin.integrations.mcp.revoke', $mcp))
            ->assertSessionHas('success');

        $this->assertNotNull($mcp->fresh()->revoked_at);
    }

    public function test_superadmin_can_publish_announcements_visible_on_owner_dashboard_and_manage_failed_jobs(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null]);
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);

        $this->actingAs($superadmin)
            ->post(route('superadmin.system.announcements.store'), [
                'title' => 'Pemeliharaan Terjadwal',
                'message' => 'Sistem akan update pukul 02.00 WITA.',
                'type' => 'warning',
            ])
            ->assertSessionHas('success');

        $announcement = PlatformAnnouncement::firstOrFail();

        $this->actingAs($owner)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pemeliharaan Terjadwal')
            ->assertSee('Sistem akan update pukul 02.00 WITA.');

        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\SendOrderReceiptEmail']),
            'exception' => 'RuntimeException: SMTP timeout',
            'failed_at' => now(),
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.system.index'))
            ->assertOk()
            ->assertSee($uuid)
            ->assertSee('SMTP timeout');

        $this->delete(route('superadmin.system.failed-jobs.delete', $uuid))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('failed_jobs', ['uuid' => $uuid]);

        $this->post(route('superadmin.system.announcements.toggle', $announcement))
            ->assertSessionHas('success');

        $this->assertFalse($announcement->fresh()->is_active);
    }

    public function test_recent_order_updates_last_active_at_and_prevents_false_dormant_flag(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null]);

        $activeShop = Shop::factory()->create([
            'name' => 'Burgerkat Demo Aktif',
            'onboarding_status' => 'completed',
            'status' => 'active',
            'last_active_at' => null,
            'created_at' => now()->subDays(25),
        ]);

        Order::create([
            'shop_id' => $activeShop->id,
            'customer_name' => 'Pelanggan Kemarin',
            'payment_method' => 'CASH',
            'fulfillment_type' => 'TAKEAWAY',
            'order_status' => 'COMPLETED',
            'payment_status' => 'PAID',
            'subtotal' => 25000,
            'grand_total' => 25000,
            'amount_paid' => 25000,
        ]);

        $activeShop->refresh();
        $this->assertNotNull($activeShop->last_active_at);
        $this->assertFalse($activeShop->isDormant());

        $this->actingAs($superadmin)
            ->get(route('superadmin.retention.index', ['tab' => 'dormant']))
            ->assertOk()
            ->assertDontSee('Burgerkat Demo Aktif');

        $this->get(route('superadmin.shops.index'))
            ->assertOk()
            ->assertSee('Burgerkat Demo Aktif')
            ->assertDontSee('Tidak ada order 14 hari+');
    }
}
