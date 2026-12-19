<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Shop;
use App\Models\ShopDomain;
use App\Models\ShopFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontLandingAndFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_domain_root_renders_landing_page_with_order_feedback_and_admin_whatsapp(): void
    {
        config(['custom_domains.enabled' => true]);

        $shop = Shop::factory()->create([
            'name' => 'Burgerkat Master',
            'slug' => 'burgerkat-master',
            'logo_path' => 'logos/burgerkat-logo.png',
        ]);

        ShopDomain::create([
            'shop_id' => $shop->id,
            'domain' => 'burgerkat.id',
            'status' => ShopDomain::STATUS_ACTIVE,
            'verification_token' => 'tok-123',
            'verified_at' => now(),
            'approved_at' => now(),
        ]);

        $this->get('http://burgerkat.id/')
            ->assertOk()
            ->assertSee('Burgerkat Master')
            ->assertSee('https://wa.me/6285252035523')
            ->assertSee('http://burgerkat.id/menu')
            ->assertSee('Kritik & Saran')
            ->assertSee('Hubungi Admin')
            ->assertSee('rel="icon" href="'.$shop->logo_url.'"', false);
    }

    public function test_burgerkat_custom_landing_template_renders_100_percent_design_with_live_links(): void
    {
        config(['custom_domains.enabled' => true]);

        $shop = Shop::factory()->create([
            'name' => 'Burgerkat',
            'slug' => 'burgerkat',
            'landing_page_settings' => [
                'enabled' => true,
                'template' => 'burgerkat',
                'admin_whatsapp' => '085252035523',
            ],
        ]);

        ShopDomain::create([
            'shop_id' => $shop->id,
            'domain' => 'burgerkat.id',
            'status' => ShopDomain::STATUS_ACTIVE,
            'verification_token' => 'tok-burgerkat',
            'verified_at' => now(),
            'approved_at' => now(),
        ]);

        $this->get('http://burgerkat.id/')
            ->assertOk()
            ->assertSee('DAGING ASLI')
            ->assertSee('BUNGKUS<br />AJA BANG!', false)
            ->assertSee('Garuda')
            ->assertSee('Jawara Sultan')
            ->assertSee('Kentangkat')
            ->assertSee('http://burgerkat.id/menu')
            ->assertSee('https://wa.me/6285252035523')
            ->assertSee('http://burgerkat.id/kritik-saran')
            ->assertSee('Login Staf');
    }

    public function test_customer_can_submit_feedback_and_owner_can_manage_it_with_tenant_isolation(): void
    {
        config(['custom_domains.enabled' => true]);

        $shop = Shop::factory()->create([
            'name' => 'Burgerkat Master',
            'slug' => 'burgerkat-master',
            'branches_enabled' => true,
        ]);
        $branch = Branch::create([
            'shop_id' => $shop->id,
            'name' => 'Outlet Kemang',
            'slug' => 'outlet-kemang',
            'is_active' => true,
        ]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner', 'is_active' => true]);

        $otherShop = Shop::factory()->create(['name' => 'Other Cafe']);
        $otherOwner = User::factory()->create(['shop_id' => $otherShop->id, 'role' => 'owner', 'is_active' => true]);

        ShopDomain::create([
            'shop_id' => $shop->id,
            'domain' => 'burgerkat.id',
            'status' => ShopDomain::STATUS_ACTIVE,
            'verification_token' => 'tok-456',
            'verified_at' => now(),
            'approved_at' => now(),
        ]);

        $this->post('http://burgerkat.id/kritik-saran', [
            'sender_name' => 'Budi Santoso',
            'sender_phone' => '081234567890',
            'branch_id' => $branch->id,
            'message' => 'Burgernya enak sekali, pelayanan cepat!',
        ])->assertRedirect('http://burgerkat.id');

        $feedback = ShopFeedback::where('shop_id', $shop->id)->firstOrFail();
        $this->assertSame('Budi Santoso', $feedback->sender_name);
        $this->assertSame($branch->id, $feedback->branch_id);
        $this->assertSame(ShopFeedback::STATUS_UNREAD, $feedback->status);

        // Owner sees it in Dashboard Kritik & Saran
        $this->actingAs($owner)
            ->get('http://localhost/admin/feedbacks')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Burgernya enak sekali, pelayanan cepat!')
            ->assertSee('Outlet Kemang');

        // Other shop owner cannot see, mark read, or delete it
        $this->actingAs($otherOwner)
            ->get('http://localhost/admin/feedbacks')
            ->assertOk()
            ->assertDontSee('Budi Santoso');

        $this->actingAs($otherOwner)
            ->patch('http://localhost/admin/feedbacks/'.$feedback->id.'/read')
            ->assertNotFound();

        $this->actingAs($otherOwner)
            ->delete('http://localhost/admin/feedbacks/'.$feedback->id)
            ->assertNotFound();

        // Owner marks as read then deletes
        $this->actingAs($owner)
            ->patch('http://localhost/admin/feedbacks/'.$feedback->id.'/read')
            ->assertRedirect();
        $this->assertSame(ShopFeedback::STATUS_READ, $feedback->fresh()->status);

        $this->actingAs($owner)
            ->delete(route('admin.feedbacks.destroy', $feedback->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('shop_feedback', ['id' => $feedback->id]);
    }

    public function test_owner_can_customize_landing_page_settings_and_disable_redirect_to_menu(): void
    {
        config(['custom_domains.enabled' => true]);

        $shop = Shop::factory()->create(['name' => 'Kopi Kita', 'slug' => 'kopi-kita']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner', 'is_active' => true]);

        ShopDomain::create([
            'shop_id' => $shop->id,
            'domain' => 'kopikita.id',
            'status' => ShopDomain::STATUS_ACTIVE,
            'verification_token' => 'tok-789',
            'verified_at' => now(),
            'approved_at' => now(),
        ]);

        $this->actingAs($owner)->postJson(route('admin.settings.save'), [
            'name' => 'Kopi Kita',
            'landing_page_settings' => json_encode([
                'enabled' => true,
                'admin_whatsapp' => '081122334455',
                'headline' => 'Selamat Datang di Kopi Kita',
                'subheadline' => 'Kopi pilihan setiap hari.',
                'template' => '',
            ]),
        ])->assertOk();

        $this->actingAs($owner)->post(route('logout'));

        $this->get('http://kopikita.id/')
            ->assertOk()
            ->assertSee('Selamat Datang di Kopi Kita')
            ->assertSee('https://wa.me/6281122334455');

        // Disable landing page -> root / redirects to /menu
        $shop->update(['landing_page_settings' => ['enabled' => false]]);
        $this->get('http://kopikita.id/')
            ->assertRedirect('http://kopikita.id/menu');
    }
}
