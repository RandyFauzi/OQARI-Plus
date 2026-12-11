<?php

namespace Tests\Feature;

use App\Actions\Branch\ManageBranches;
use App\Actions\BuildFinancialReport;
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

    public function test_merchant_fee_percent_and_fixed_rate_keep_pos_price_and_deduct_financial_report_gross_profit(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branch = app(ManageBranches::class)->enable($shop, 'Outlet Utama');
        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Burger']);
        $product = Product::factory()->create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'category_name' => $category->name,
            'name' => 'Jawara',
            'price' => 17000,
            'cogs' => 8000,
            'is_sold_out' => false,
        ]);

        // Gojek: harga POS Rp 35.000, komisi 46.62% -> potongan Rp 16.317, bersih Rp 18.683
        // Shopee: harga POS Rp 25.000, fee fix Rp 5.000 -> potongan Rp 5.000, bersih Rp 20.000
        $this->actingAs($owner)->postJson('/admin/api/menu/bulk', [
            'items' => [[
                'id' => $product->id,
                'name' => 'Jawara',
                'price' => 17000,
                'category_id' => $category->id,
                'is_merchant_price_active' => '1',
                'merchant_prices' => json_encode([
                    'GOJEK' => ['type' => 'nominal', 'value' => 35000, 'fee_type' => 'percent', 'fee_value' => 46.62],
                    'SHOPEE' => ['type' => 'nominal', 'value' => 25000, 'fee_type' => 'nominal', 'fee_value' => 5000],
                ]),
            ]],
        ])->assertOk()->assertJsonPath('success', true);

        $product->refresh();
        $this->assertSame(35000.0, $product->priceForChannel('GOJEK'));
        $this->assertSame(16317.0, $product->merchantFeeForChannel('GOJEK'));
        $this->assertSame(25000.0, $product->priceForChannel('SHOPEE'));
        $this->assertSame(5000.0, $product->merchantFeeForChannel('SHOPEE'));

        $register = CashRegister::where('branch_id', $branch->id)->firstOrFail();
        CashRegisterSession::create([
            'cash_register_id' => $register->id,
            'user_id' => $owner->id,
            'opened_at' => now(),
            'status' => 'OPEN',
            'opening_cash' => 100000,
        ]);

        // POS Gojek checkout -> total tetap Rp 35.000, snapshot fee = Rp 16.317
        $gojekRes = $this->actingAs($owner)->postJson(route('branch.admin.pos.orders.submit', ['operatingBranch' => $branch->slug]), [
            'request_id' => (string) Str::uuid(),
            'order_channel' => 'GOJEK',
            'merchant_order_code' => 'GK-777',
            'payment_method' => 'OTHER',
            'amount_paid' => 35000,
            'items' => [['id' => $product->id, 'qty' => 1]],
        ])->assertOk();
        $this->assertSame(35000.0, (float) $gojekRes->json('total'));

        // POS Shopee checkout -> total tetap Rp 25.000, snapshot fee = Rp 5.000
        $shopeeRes = $this->actingAs($owner)->postJson(route('branch.admin.pos.orders.submit', ['operatingBranch' => $branch->slug]), [
            'request_id' => (string) Str::uuid(),
            'order_channel' => 'SHOPEE',
            'merchant_order_code' => 'SP-888',
            'payment_method' => 'OTHER',
            'amount_paid' => 25000,
            'items' => [['id' => $product->id, 'qty' => 1]],
        ])->assertOk();
        $this->assertSame(25000.0, (float) $shopeeRes->json('total'));

        $this->assertDatabaseHas('orders', [
            'id' => $gojekRes->json('order_id'),
            'grand_total' => 35000,
            'merchant_fee_amount' => 16317,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $shopeeRes->json('order_id'),
            'grand_total' => 25000,
            'merchant_fee_amount' => 5000,
        ]);

        // Laporan Keuangan:
        // Gross sales = 60.000, Merchant fee = 21.317, Net sales = 38.683, COGS = 16.000, Gross profit = 22.683
        $report = app(BuildFinancialReport::class)->execute($owner, [
            'date' => now(config('attendance.timezone'))->toDateString(),
            'period' => 'daily',
        ]);

        $this->assertSame(60000.0, (float) $report['grossSales']);
        $this->assertSame(21317.0, (float) $report['merchantFeeTotal']);
        $this->assertSame(38683.0, (float) $report['netSales']);
        $this->assertSame(16000.0, (float) $report['totalCogs']);
        $this->assertSame(22683.0, (float) $report['grossProfit']);
    }

    public function test_addon_items_support_merchant_prices_and_fees_in_pos_and_financial_report(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branch = app(ManageBranches::class)->enable($shop, 'Outlet Utama');
        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Burger']);
        $product = Product::factory()->create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'category_name' => $category->name,
            'name' => 'Jawara',
            'price' => 17000,
            'cogs' => 8000,
            'is_sold_out' => false,
            'is_merchant_price_active' => true,
            'merchant_prices' => [
                'GOJEK' => ['type' => 'nominal', 'value' => 35000, 'fee_type' => 'percent', 'fee_value' => 46.62],
            ],
        ]);

        // Save Addon Group with per-item merchant prices & fees
        // Extra Keju: normal +5.000, Gojek +10.000, komisi 46.62% -> fee Rp 4.662
        // Extra Patty: normal +8.000, Gojek +12.000, fee fix Rp 2.000 -> fee Rp 2.000
        $addonRes = $this->actingAs($owner)->postJson('/admin/api/addons', [
            'name' => 'Topping Tambahan',
            'selection_type' => 'MULTIPLE',
            'category_target' => 'all',
            'is_required' => false,
            'product_ids' => [$product->id],
            'items' => [
                [
                    'name' => 'Extra Keju',
                    'price_adjustment' => 5000,
                    'cogs_adjustment' => 2000,
                    'is_merchant_price_active' => true,
                    'merchant_prices' => [
                        'GOJEK' => ['type' => 'nominal', 'value' => 10000, 'fee_type' => 'percent', 'fee_value' => 46.62],
                    ],
                ],
                [
                    'name' => 'Extra Patty',
                    'price_adjustment' => 8000,
                    'cogs_adjustment' => 3000,
                    'is_merchant_price_active' => true,
                    'merchant_prices' => [
                        'GOJEK' => ['type' => 'nominal', 'value' => 12000, 'fee_type' => 'nominal', 'fee_value' => 2000],
                    ],
                ],
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $modifiers = $addonRes->json('group.modifiers');
        $kejuId = $modifiers[0]['id'];
        $pattyId = $modifiers[1]['id'];

        $register = CashRegister::where('branch_id', $branch->id)->firstOrFail();
        CashRegisterSession::create([
            'cash_register_id' => $register->id,
            'user_id' => $owner->id,
            'opened_at' => now(),
            'status' => 'OPEN',
            'opening_cash' => 100000,
        ]);

        // POS Gojek checkout: Jawara (35.000) + Extra Keju (10.000) + Extra Patty (12.000) = 57.000
        // Fees: 16.317 + 4.662 + 2.000 = 22.979
        $orderRes = $this->actingAs($owner)->postJson(route('branch.admin.pos.orders.submit', ['operatingBranch' => $branch->slug]), [
            'request_id' => (string) Str::uuid(),
            'order_channel' => 'GOJEK',
            'merchant_order_code' => 'GK-ADDON-1',
            'payment_method' => 'OTHER',
            'amount_paid' => 57000,
            'items' => [[
                'id' => $product->id,
                'qty' => 1,
                'modifiers' => [$kejuId, $pattyId],
            ]],
        ])->assertOk();

        $this->assertSame(57000.0, (float) $orderRes->json('total'));
        $this->assertDatabaseHas('orders', [
            'id' => $orderRes->json('order_id'),
            'grand_total' => 57000,
            'merchant_fee_amount' => 22979,
        ]);

        $report = app(BuildFinancialReport::class)->execute($owner, [
            'date' => now(config('attendance.timezone'))->toDateString(),
            'period' => 'daily',
        ]);

        // Net sales = 57.000 - 22.979 = 34.021, COGS = 8.000 + 2.000 + 3.000 = 13.000, Gross profit = 21.021
        $this->assertSame(57000.0, (float) $report['grossSales']);
        $this->assertSame(22979.0, (float) $report['merchantFeeTotal']);
        $this->assertSame(34021.0, (float) $report['netSales']);
        $this->assertSame(13000.0, (float) $report['totalCogs']);
        $this->assertSame(21021.0, (float) $report['grossProfit']);
    }
}
