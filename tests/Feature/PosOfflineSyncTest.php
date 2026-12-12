<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\RawMaterial;
use App\Models\Shop;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PosOfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_sync_creates_paid_order_with_metadata_and_updates_stock(): void
    {
        [$cashier, $product, $material] = $this->scenario(stock: 50);
        $this->openRegister($cashier);

        $offlineAt = now()->subMinutes(15)->toIso8601String();
        $requestId = (string) Str::uuid();

        $response = $this->actingAs($cashier)->postJson(route('admin.pos.orders.sync-offline'), [
            'request_id' => $requestId,
            'items' => [['id' => $product->id, 'qty' => 2]],
            'payment_method' => 'CASH',
            'amount_paid' => 100000,
            'offline_created_at' => $offlineAt,
            'local_receipt_no' => 'OFF-1700000000-ABCD',
            'is_offline_sync' => true,
        ])->assertOk();

        $orderId = $response->json('order_id');
        $order = Order::findOrFail($orderId);

        $this->assertSame('PAID', $order->payment_status);
        $this->assertSame('OFF-1700000000-ABCD', $order->local_receipt_no);
        $this->assertNotNull($order->offline_created_at);
        $this->assertNotNull($order->synced_at);
        $this->assertDatabaseCount('payments', 1);
        $this->assertEquals(10.0, (float) $material->fresh()->current_stock);
        $this->assertTrue(
            ActivityLog::where('shop_id', $cashier->shop_id)
                ->where('action', 'pos.offline_order_synced')
                ->where('description', 'like', '%[SYNC OFFLINE]%')
                ->exists()
        );
    }

    public function test_offline_sync_is_idempotent_on_duplicate_request_id(): void
    {
        [$cashier, $product, $material] = $this->scenario(stock: 50);
        $this->openRegister($cashier);

        $payload = [
            'request_id' => (string) Str::uuid(),
            'items' => [['id' => $product->id, 'qty' => 1]],
            'payment_method' => 'CASH',
            'amount_paid' => 50000,
            'offline_created_at' => now()->subMinutes(5)->toIso8601String(),
            'local_receipt_no' => 'OFF-DUP-0001',
            'is_offline_sync' => true,
        ];

        $first = $this->actingAs($cashier)->postJson(route('admin.pos.orders.sync-offline'), $payload)->assertOk();
        $second = $this->actingAs($cashier)->postJson(route('admin.pos.orders.sync-offline'), $payload)->assertOk();

        $this->assertSame($first->json('order_id'), $second->json('order_id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('stock_mutations', 1);
        $this->assertEquals(30.0, (float) $material->fresh()->current_stock);
    }

    public function test_offline_sync_allows_negative_stock_while_online_submit_rejects(): void
    {
        [$cashier, $product, $material] = $this->scenario(stock: 5);
        $this->openRegister($cashier);

        $onlinePayload = [
            'request_id' => (string) Str::uuid(),
            'items' => [['id' => $product->id, 'qty' => 1]],
            'payment_method' => 'CASH',
            'amount_paid' => 50000,
        ];

        $this->actingAs($cashier)
            ->postJson(route('admin.pos.orders.submit'), $onlinePayload)
            ->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);

        $offlinePayload = [
            'request_id' => (string) Str::uuid(),
            'items' => [['id' => $product->id, 'qty' => 1]],
            'payment_method' => 'CASH',
            'amount_paid' => 50000,
            'offline_created_at' => now()->subMinutes(3)->toIso8601String(),
            'local_receipt_no' => 'OFF-NEG-0001',
            'is_offline_sync' => true,
        ];

        $this->actingAs($cashier)
            ->postJson(route('admin.pos.orders.sync-offline'), $offlinePayload)
            ->assertOk();

        $this->assertDatabaseCount('orders', 1);
        $this->assertEquals(-15.0, (float) $material->fresh()->current_stock);
        $this->assertTrue(
            ActivityLog::where('shop_id', $cashier->shop_id)
                ->where('description', 'like', '%Stok minus%')
                ->exists()
        );
    }

    public function test_offline_sync_requires_authentication_permissions_and_tenant_isolation(): void
    {
        [$cashier, $product] = $this->scenario(stock: 50);
        $this->openRegister($cashier);

        $payload = [
            'request_id' => (string) Str::uuid(),
            'items' => [['id' => $product->id, 'qty' => 1]],
            'payment_method' => 'CASH',
            'amount_paid' => 50000,
            'is_offline_sync' => true,
        ];

        $this->postJson(route('admin.pos.orders.sync-offline'), $payload)->assertUnauthorized();

        $barista = User::factory()->create(['shop_id' => $cashier->shop_id, 'role' => 'barista']);
        $this->actingAs($barista)
            ->postJson(route('admin.pos.orders.sync-offline'), $payload)
            ->assertForbidden();

        $otherShop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $otherCashier = User::factory()->create(['shop_id' => $otherShop->id, 'role' => 'cashier']);
        $this->actingAs($otherCashier);
        $this->openRegister($otherCashier);

        $this->postJson(route('admin.pos.orders.sync-offline'), $payload)
            ->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_late_offline_payment_is_recorded_on_its_original_uncounted_shift(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 23:50:00', 'Asia/Makassar')->utc());
        [$cashier, $product] = $this->scenario(100);
        $this->openRegister($cashier);
        $original = CashRegisterSession::sole();
        $recordedAt = now()->addMinutes(5)->toIso8601String();

        $this->travel(12)->minutes();
        $this->artisan('register:close-expired')->assertSuccessful();
        $this->actingAs($cashier)->postJson(route('shift.open'), ['opening_cash' => 10000])->assertOk();
        $new = CashRegisterSession::where('status', 'OPEN')->sole();
        $payload = [
            'request_id' => (string) Str::uuid(),
            'payment_method' => 'CASH',
            'amount_paid' => 25000,
            'items' => [['id' => $product->id, 'qty' => 1]],
            'offline_created_at' => $recordedAt,
            'register_session_id' => $original->id,
        ];

        $this->postJson(route('admin.pos.orders.sync-offline'), $payload)->assertOk();
        $this->assertSame('25000.00', $original->fresh()->expected_cash);
        $this->assertSame('0.00', $new->fresh()->total_cash_sales);
        $this->postJson(route('shift.close'), ['session_id' => $original->id, 'actual_cash' => 25000])->assertOk();
        $this->postJson(route('admin.pos.orders.sync-offline'), [...$payload, 'request_id' => (string) Str::uuid()])
            ->assertUnprocessable()->assertJsonValidationErrors('amount_paid');
        $this->assertDatabaseCount('payments', 1);
    }

    /**
     * @return array{User, Product, RawMaterial}
     */
    private function scenario(float $stock): array
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $cashier = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $product = Product::factory()->create(['shop_id' => $shop->id, 'price' => 25000]);
        $material = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Biji Kopi',
            'unit' => 'gram',
            'current_stock' => $stock,
            'min_stock' => 10,
            'cost_per_unit' => 100,
        ]);
        ProductRecipe::create([
            'product_id' => $product->id,
            'raw_material_id' => $material->id,
            'amount' => 20,
        ]);

        return [$cashier, $product, $material];
    }

    private function openRegister(User $cashier): void
    {
        $register = CashRegister::create([
            'shop_id' => $cashier->shop_id,
            'name' => 'Offline Test Register',
            'is_active' => true,
        ]);
        CashRegisterSession::create([
            'cash_register_id' => $register->id,
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'OPEN',
        ]);
    }
}
