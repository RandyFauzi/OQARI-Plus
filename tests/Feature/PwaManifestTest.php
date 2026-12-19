<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Shop;
use App\Models\ShopDomain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_manifest_uses_authenticated_shop_logo_name_and_branch_start_url(): void
    {
        $shop = Shop::factory()->create([
            'name' => 'Burgerkat',
            'logo_path' => 'logos/burgerkat-icon.png',
            'primary_color' => '#c94d00',
            'branches_enabled' => true,
            'onboarding_status' => 'completed',
        ]);
        $branch = Branch::create([
            'shop_id' => $shop->id,
            'name' => 'Burgerkat Veteran',
            'slug' => 'burgerkat-veteran',
            'is_active' => true,
        ]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);

        $this->actingAs($owner)
            ->get('/app.webmanifest?branch=burgerkat-veteran')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->assertJsonPath('name', 'Burgerkat — POS Kasir')
            ->assertJsonPath('theme_color', '#c94d00')
            ->assertJsonPath('start_url', '/cabang/burgerkat-veteran/admin/pos')
            ->assertJsonPath('icons.0.src', $shop->logo_url)
            ->assertJsonPath('icons.0.type', 'image/png');
    }

    public function test_pwa_manifest_uses_custom_domain_shop_logo_and_falls_back_to_default_when_no_logo(): void
    {
        config(['custom_domains.enabled' => true]);

        $shop = Shop::factory()->create([
            'name' => 'Kopi Nusantara',
            'logo_path' => null,
            'primary_color' => '#df5826',
        ]);
        ShopDomain::create([
            'shop_id' => $shop->id,
            'domain' => 'kopinusantara.id',
            'status' => ShopDomain::STATUS_ACTIVE,
            'verification_token' => 'tok-pwa',
            'verified_at' => now(),
            'approved_at' => now(),
        ]);

        $this->get('http://kopinusantara.id/app.webmanifest')
            ->assertOk()
            ->assertJsonPath('name', 'Kopi Nusantara — POS Kasir')
            ->assertJsonPath('theme_color', '#df5826')
            ->assertJsonPath('icons.0.src', 'http://kopinusantara.id/logo-oqari.webp')
            ->assertJsonPath('icons.0.type', 'image/webp');
    }
}
