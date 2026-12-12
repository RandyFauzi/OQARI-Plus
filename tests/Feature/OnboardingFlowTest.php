<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_owner_registration_provisions_shop_and_redirects_to_onboarding(): void
    {
        $response = $this->post('/admin/register', [
            'name' => 'Kopi Nusantara',
            'email' => 'owner@nusantara.test',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
        ]);

        $response->assertRedirect(route('admin.onboarding', absolute: false));

        $user = User::where('email', 'owner@nusantara.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('owner', $user->role);
        $this->assertNotNull($user->shop_id);

        $shop = Shop::findOrFail($user->shop_id);
        $this->assertSame('pending', $shop->onboarding_status);
        $this->assertSame('welcome', $shop->onboarding_step);
        $this->assertSame('onboarding', $shop->status);

        $this->get(route('admin.onboarding'))
            ->assertOk()
            ->assertSee('Setup Usahamu');
    }

    public function test_owner_can_complete_onboarding_steps_and_enter_dashboard(): void
    {
        $this->post('/admin/register', [
            'name' => 'Randy',
            'email' => 'randy@cafe.test',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
        ])->assertRedirect(route('admin.onboarding', absolute: false));

        $user = User::where('email', 'randy@cafe.test')->firstOrFail();
        $shop = Shop::findOrFail($user->shop_id);

        $this->postJson(route('admin.onboarding.step'), [
            'step' => 'business_profile',
            'data' => [
                'name' => "Kopi Randy's",
                'business_type' => 'Cafe',
                'address' => 'Jl. Merdeka No. 1',
            ],
        ])->assertOk()->assertJsonPath('next_step', 'sales_mode');

        $this->get(route('admin.onboarding'))
            ->assertOk()
            ->assertSee('Setup Usahamu');

        $this->postJson(route('admin.onboarding.step'), [
            'step' => 'sales_mode',
            'data' => [
                'sales_modes' => ['DINE_IN', 'TAKEAWAY'],
            ],
        ])->assertOk()->assertJsonPath('next_step', 'menu');

        $this->postJson('/admin/api/menu', [
            'name' => 'Kopi Susu Gula Aren',
            'categoryId' => 'Minuman',
            'price' => 18000,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertTrue(Product::where('shop_id', $shop->id)->where('name', 'Kopi Susu Gula Aren')->exists());

        $this->postJson(route('admin.onboarding.step'), [
            'step' => 'menu',
            'data' => [],
        ])->assertOk()->assertJsonPath('next_step', 'payment');

        $this->postJson(route('admin.onboarding.step'), [
            'step' => 'payment',
            'data' => ['enable_qris' => true],
        ])->assertOk()->assertJsonPath('next_step', 'receipt');

        $this->assertTrue(PaymentMethod::where('shop_id', $shop->id)->where('code', 'CASH')->where('is_active', true)->exists());
        $this->assertTrue(PaymentMethod::where('shop_id', $shop->id)->where('code', 'QRIS')->where('is_active', true)->exists());

        $this->postJson(route('admin.onboarding.step'), [
            'step' => 'receipt',
            'data' => ['slogan' => 'Terima kasih atas kunjungannya!'],
        ])->assertOk()->assertJsonPath('next_step', 'ready');

        $this->postJson(route('admin.onboarding.complete'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $shop->refresh();
        $this->assertSame('completed', $shop->onboarding_status);
        $this->assertSame('active', $shop->status);

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_onboarding_validation_rejects_invalid_business_profile_and_empty_sales_modes(): void
    {
        $shop = Shop::factory()->create([
            'onboarding_status' => 'pending',
            'onboarding_step' => 'business_profile',
            'status' => 'onboarding',
        ]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);

        $this->actingAs($owner)
            ->postJson(route('admin.onboarding.step'), [
                'step' => 'business_profile',
                'data' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['data.name', 'data.business_type']);

        $this->postJson(route('admin.onboarding.step'), [
            'step' => 'sales_mode',
            'data' => ['sales_modes' => []],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['data.sales_modes']);
    }
}
