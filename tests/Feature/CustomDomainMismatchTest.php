<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\ShopDomain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomDomainMismatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_other_shop_user_visiting_custom_domain_admin_sees_branded_403_with_oqari_panel_link(): void
    {
        $burgerkat = Shop::factory()->create(['name' => 'Burgerkat', 'onboarding_status' => 'completed']);
        ShopDomain::create([
            'shop_id' => $burgerkat->id,
            'domain' => 'burgerkat.id',
            'verification_token' => 'test-token',
            'status' => ShopDomain::STATUS_ACTIVE,
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        $otherShop = Shop::factory()->create(['name' => 'Kopi Lain', 'onboarding_status' => 'completed']);
        $otherUser = User::factory()->create(['shop_id' => $otherShop->id, 'role' => 'owner']);

        $response = $this->actingAs($otherUser)
            ->get('https://burgerkat.id/admin/dashboard');

        $response->assertForbidden()
            ->assertSee('OQARI Plus')
            ->assertSee('logo-oqari.webp')
            ->assertSee('Burgerkat')
            ->assertSee('Masuk ke Panel OQARI Plus')
            ->assertSee('https://oqariplus.appku.site/admin/login');

        $this->assertGuest();
    }

    public function test_other_shop_user_making_json_request_on_custom_domain_receives_403_json(): void
    {
        $burgerkat = Shop::factory()->create(['name' => 'Burgerkat', 'onboarding_status' => 'completed']);
        ShopDomain::create([
            'shop_id' => $burgerkat->id,
            'domain' => 'burgerkat.id',
            'verification_token' => 'test-token',
            'status' => ShopDomain::STATUS_ACTIVE,
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        $otherShop = Shop::factory()->create(['name' => 'Kopi Lain', 'onboarding_status' => 'completed']);
        $otherUser = User::factory()->create(['shop_id' => $otherShop->id, 'role' => 'owner']);

        $this->actingAs($otherUser)
            ->getJson('https://burgerkat.id/admin/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda tidak terdaftar pada toko domain ini.');

        $this->assertGuest();
    }
}
