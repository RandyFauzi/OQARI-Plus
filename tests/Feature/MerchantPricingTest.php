<?php

namespace Tests\Feature;

use App\Actions\Branch\ManageBranches;
use App\Models\BranchProduct;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_configure_per_merchant_nominal_and_percent_prices_and_pos_applies_outlet_price_markup(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branch = app(ManageBranches::class)->enable($shop, 'Outlet Utama');
        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Burger']);
        $product = Product::factory()->create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'category_name' => $category->name,
            'name' => 'Jagoan',
            'price' => 12000,
            'is_sold_out' => false,
        ]);

        // Save merchant prices via bulk menu endpoint (GOJEK +25%, SHOPEE nominal 18000, GRAB +20%)
        $this->actingAs($owner)->postJson('/admin/api/menu/bulk', [
            'items' => [[
                'id' => $product->id,
                'name' => 'Jagoan',
                'price' => 12000,
                'category_id' => $category->id,
                'is_merchant_price_active' => '1',
                'merchant_prices' => json_encode([
                    'GOJEK' => ['type' => 'percent', 'value' => 25],
                    'SHOPEE' => ['type' => 'nominal', 'value' => 18000],
                    'GRAB' => ['type' => 'percent', 'value' => 20],
                ]),
            ]],
        ])->assertOk()->assertJsonPath('success', true);

        $product->refresh();
        $this->assertTrue($product->is_merchant_price_active);
        $this->assertSame(15000.0, $product->priceForChannel('GOJEK'));
        $this->assertSame(18000.0, $product->priceForChannel('SHOPEE'));
        $this->assertSame(14400.0, $product->priceForChannel('GRAB'));
        $this->assertSame(12000.0, $product->priceForChannel('TAKEAWAY'));

        // Outlet overrides base price to 20.000 -> GOJEK +25% must become 25.000, SHOPEE nominal stays 18.000
        BranchProduct::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'is_available' => true,
            'price_override' => 20000,
        ]);

        $register = CashRegister::where('branch_id', $branch->id)->firstOrFail();
        CashRegisterSession::create([
            'cash_register_id' => $register->id,
            'user_id' => $owner->id,
            'opened_at' => now(),
            'status' => 'OPEN',
            'opening_cash' => 100000,
        ]);

        // POS Gojek checkout -> 25.000
        $gojekRes = $this->actingAs($owner)->postJson(route('branch.admin.pos.orders.submit', ['operatingBranch' => $branch->slug]), [
            'request_id' => (string) Str::uuid(),
            'order_channel' => 'GOJEK',
            'merchant_order_code' => 'GK-101',
            'payment_method' => 'OTHER',
            'amount_paid' => 25000,
            'items' => [['id' => $product->id, 'qty' => 1]],
        ])->assertOk();
        $this->assertSame(25000.0, (float) $gojekRes->json('total'));

        // POS Shopee checkout -> 18.000 (fixed nominal)
        $shopeeRes = $this->actingAs($owner)->postJson(route('branch.admin.pos.orders.submit', ['operatingBranch' => $branch->slug]), [
            'request_id' => (string) Str::uuid(),
            'order_channel' => 'SHOPEE',
            'merchant_order_code' => 'SP-202',
            'payment_method' => 'OTHER',
            'amount_paid' => 18000,
            'items' => [['id' => $product->id, 'qty' => 1]],
        ])->assertOk();
        $this->assertSame(18000.0, (float) $shopeeRes->json('total'));

        // POS Takeaway checkout -> 20.000 (outlet regular price)
        $taRes = $this->actingAs($owner)->postJson(route('branch.admin.pos.orders.submit', ['operatingBranch' => $branch->slug]), [
            'request_id' => (string) Str::uuid(),
            'order_channel' => 'TAKEAWAY',
            'payment_method' => 'CASH',
            'amount_paid' => 20000,
            'items' => [['id' => $product->id, 'qty' => 1]],
        ])->assertOk();
        $this->assertSame(20000.0, (float) $taRes->json('total'));
    }
}
