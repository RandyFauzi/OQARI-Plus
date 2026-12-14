<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_analytics_handles_empty_phone_returning_customers_cancelled_orders_and_branch_isolation(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 14:00:00'));

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,ONLY_FULL_GROUP_BY'");
        }

        $shop = Shop::factory()->create([
            'branches_enabled' => true,
            'onboarding_status' => 'completed',
        ]);
        $owner = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        $branchA = Branch::factory()->create([
            'shop_id' => $shop->id,
            'name' => 'Cabang A',
            'slug' => 'cabang-a',
            'is_primary' => true,
            'is_active' => true,
        ]);
        $branchB = Branch::factory()->create([
            'shop_id' => $shop->id,
            'name' => 'Cabang B',
            'slug' => 'cabang-b',
            'is_active' => true,
        ]);

        $otherShop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $otherBranch = Branch::factory()->create(['shop_id' => $otherShop->id, 'is_primary' => true, 'is_active' => true]);

        // 1. Returning customer by phone in Branch A (yesterday + today)
        $this->createOrder($shop->id, $branchA->id, [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'grand_total' => 25000,
            'created_at' => Carbon::yesterday()->setTime(10, 0),
        ]);
        $this->createOrder($shop->id, $branchA->id, [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'grand_total' => 30000,
            'created_at' => Carbon::today()->setTime(11, 0),
        ]);

        // 2. Returning customer with empty phone (falls back to customer_name) in Branch A
        $this->createOrder($shop->id, $branchA->id, [
            'customer_name' => 'Siti Fallback',
            'customer_phone' => '',
            'grand_total' => 20000,
            'created_at' => Carbon::now()->startOfMonth()->setTime(9, 0),
        ]);
        $this->createOrder($shop->id, $branchA->id, [
            'customer_name' => 'Siti Fallback',
            'customer_phone' => null,
            'grand_total' => 40000,
            'created_at' => Carbon::today()->setTime(12, 0),
        ]);

        // 3. New customer with 1 paid order + 1 cancelled order (must remain NEW, not returning)
        $this->createOrder($shop->id, $branchA->id, [
            'customer_name' => 'Andi Baru',
            'customer_phone' => '089999999999',
            'grand_total' => 15000,
            'created_at' => Carbon::today()->setTime(13, 0),
        ]);
        $this->createOrder($shop->id, $branchA->id, [
            'customer_name' => 'Andi Baru',
            'customer_phone' => '089999999999',
            'order_status' => 'CANCELLED',
            'payment_status' => 'UNPAID',
            'grand_total' => 99000,
            'created_at' => Carbon::today()->setTime(13, 5),
        ]);

        // 4. Anonymous walk-in order today (both phone and name empty)
        $this->createOrder($shop->id, $branchA->id, [
            'customer_name' => '',
            'customer_phone' => '',
            'grand_total' => 10000,
            'created_at' => Carbon::today()->setTime(13, 30),
        ]);

        // 5. Branch B orders (must be isolated when querying Branch A)
        $this->createOrder($shop->id, $branchB->id, [
            'customer_name' => 'Pelanggan Cabang B',
            'customer_phone' => '087777777777',
            'grand_total' => 500000,
            'created_at' => Carbon::today()->setTime(10, 0),
        ]);

        // 6. Other shop order (must always be excluded)
        $this->createOrder($otherShop->id, $otherBranch->id, [
            'customer_name' => 'Pelanggan Toko Lain',
            'customer_phone' => '081111111111',
            'grand_total' => 900000,
            'created_at' => Carbon::today()->setTime(10, 0),
        ]);

        $response = $this->actingAs($owner)
            ->getJson('/cabang/'.$branchA->slug.'/admin/api/dashboard/analytics')
            ->assertOk();

        $response->assertJsonStructure([
            'orders',
            'ordersYesterday',
            'ordersChange',
            'revenue',
            'revenueYesterday',
            'revenueChange',
            'topProduct' => ['name', 'sold', 'change', 'image', 'description'],
            'todayReturningCount',
            'todayVisitors',
            'returningCustomers',
            'newCustomersPct',
            'returningCount',
            'newCount',
            'totalCustomers',
            'topProducts',
            'topProductsByPeriod' => ['today', 'week', 'month'],
            'hourlySales',
            'busyHours' => ['peakHour', 'peakVisitors', 'hasData', 'bars'],
            'monthlyTrend' => ['periodLabel', 'unitLabel', 'yAxisLabels', 'points', 'hasData'],
        ]);

        // Branch A today: 4 non-cancelled orders (Budi, Siti Fallback, Andi Baru, Anonymous) -> 95.000
        $response->assertJsonPath('orders', 4);
        $response->assertJsonPath('ordersYesterday', 1);
        $response->assertJsonPath('revenue', 95000);
        $response->assertJsonPath('revenueYesterday', 25000);

        // Today returning: Budi + Siti Fallback = 2
        $response->assertJsonPath('todayReturningCount', 2);
        // Monthly returning: Budi + Siti Fallback = 2; Monthly new: Andi Baru + Anonymous = 2
        $response->assertJsonPath('returningCount', 2);
        $response->assertJsonPath('newCount', 2);
        $response->assertJsonPath('returningCustomers', 50);
        $response->assertJsonPath('newCustomersPct', 50);
    }

    /** @param array<string, mixed> $overrides */
    private function createOrder(int $shopId, int $branchId, array $overrides = []): Order
    {
        $order = new Order(array_merge([
            'shop_id' => $shopId,
            'customer_name' => 'Guest',
            'customer_phone' => null,
            'order_status' => 'COMPLETED',
            'payment_status' => 'PAID',
            'subtotal' => $overrides['grand_total'] ?? 10000,
            'grand_total' => $overrides['grand_total'] ?? 10000,
            'amount_paid' => $overrides['grand_total'] ?? 10000,
        ], $overrides));
        $order->branch_id = $branchId;
        if (isset($overrides['created_at'])) {
            $order->created_at = $overrides['created_at'];
            $order->updated_at = $overrides['created_at'];
        }
        $order->save();

        return $order;
    }
}
