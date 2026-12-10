<?php

namespace Tests\Feature;

use App\Events\OrderItemVoided;
use App\Events\OrderVoided;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\CashDrawerTransaction;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\InventoryLocation;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\RawMaterial;
use App\Models\Shop;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderVoidTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_order_void_refunds_cash_session_restocks_inventory_and_dispatches_event(): void
    {
        Event::fake([OrderVoided::class]);

        [$shop, $manager, $cashier, $product, $material, $session] = $this->scenario();
        [$order] = $this->createPaidOrder($shop, $product, $material, $manager, qty: 2, method: 'CASH');

        $response = $this->actingAs($manager)
            ->withHeader('Idempotency-Key', 'void-full-001')
            ->postJson(route('admin.orders.void', $order->id), [
                'reason_code' => 'CUSTOMER_CANCEL',
                'stock_disposition' => 'restock',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $order->refresh();
        $session->refresh();

        $this->assertSame('VOIDED', $order->order_status);
        $this->assertSame('REFUNDED', $order->payment_status);
        $this->assertEquals(0.0, (float) $order->grand_total);
        $this->assertEquals(50000.0, (float) $order->voided_amount);
        $this->assertEquals(50000.0, (float) $order->refund_due_amount);

        // Stock restored back from 60 to 100
        $this->assertEquals(100.0, (float) $material->fresh()->current_stock);
        $this->assertTrue(StockMutation::where('shop_id', $shop->id)->where('type', 'in')->where('reference_type', 'VoidTransaction')->exists());

        // Cash drawer adjusted
        $this->assertEquals(0.0, (float) $session->expected_cash);
        $this->assertTrue(CashDrawerTransaction::where('cash_register_session_id', $session->id)->where('type', 'VOID_REFUND')->exists());

        // Audit log recorded
        $this->assertTrue(ActivityLog::where('shop_id', $shop->id)->where('action', 'order.voided')->exists());
        Event::assertDispatched(OrderVoided::class);

        // Cash register closing page displays Void & Refund summary for the active shift
        $this->actingAs($manager)
            ->get(route('admin.register.index'))
            ->assertOk()
            ->assertSee('Ringkasan Void &amp; Refund', false)
            ->assertSee($response->json('void_transaction.void_number'));

        // Idempotency retry returns same VoidTransaction without duplicating stock/cash
        $retry = $this->actingAs($manager)
            ->withHeader('Idempotency-Key', 'void-full-001')
            ->postJson(route('admin.orders.void', $order->id), [
                'reason_code' => 'CUSTOMER_CANCEL',
                'stock_disposition' => 'restock',
            ])
            ->assertOk();

        $this->assertSame($response->json('void_transaction.id'), $retry->json('void_transaction.id'));
        $this->assertEquals(100.0, (float) $material->fresh()->current_stock);

        // Second void with new key is rejected (double-void prevention)
        $this->actingAs($manager)
            ->withHeader('Idempotency-Key', 'void-full-002')
            ->postJson(route('admin.orders.void', $order->id), [
                'reason_code' => 'CUSTOMER_CANCEL',
            ])
            ->assertUnprocessable();
    }

    public function test_partial_item_void_updates_order_to_partially_voided_and_records_waste_without_restocking(): void
    {
        Event::fake([OrderItemVoided::class]);

        [$shop, $manager, $cashier, $product, $material] = $this->scenario();
        [$order, $item1] = $this->createPaidOrder($shop, $product, $material, $manager, qty: 2, method: 'QRIS');

        $this->actingAs($manager)
            ->postJson(route('admin.order-items.void', $item1->id), [
                'quantity' => 1,
                'reason_code' => 'SPOILED_WASTE',
                'stock_disposition' => 'waste',
            ])
            ->assertOk();

        $order->refresh();
        $item1->refresh();

        $this->assertSame('PARTIALLY_VOIDED', $order->order_status);
        $this->assertEquals(25000.0, (float) $order->grand_total);
        $this->assertEquals(25000.0, (float) $order->voided_amount);
        $this->assertEquals(25000.0, (float) $order->refund_due_amount);
        $this->assertSame('partially_voided', $item1->status);
        $this->assertEquals(1.0, (float) $item1->voided_quantity);
        $this->assertEquals(1.0, $item1->remainingQuantity());

        // Waste keeps stock deducted (60) and creates append-only waste mutation
        $this->assertEquals(60.0, (float) $material->fresh()->current_stock);
        $this->assertTrue(StockMutation::where('shop_id', $shop->id)->where('type', 'waste')->where('reference_type', 'VoidTransaction')->exists());
        Event::assertDispatched(OrderItemVoided::class);
    }

    public function test_cashier_requires_valid_supervisor_pin_and_logs_denied_attempts(): void
    {
        [$shop, $manager, $cashier, $product, $material] = $this->scenario();
        $manager->setSupervisorPin('654321');
        [$order] = $this->createPaidOrder($shop, $product, $material, $cashier, qty: 1, method: 'CASH');

        // Without PIN -> rejected & logged
        $this->actingAs($cashier)
            ->postJson(route('admin.orders.void', $order->id), [
                'reason_code' => 'WRONG_INPUT',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('supervisor_pin');

        $this->assertTrue(ActivityLog::where('shop_id', $shop->id)->where('action', 'void.denied')->exists());

        // Wrong PIN -> rejected
        $this->actingAs($cashier)
            ->postJson(route('admin.orders.void', $order->id), [
                'reason_code' => 'WRONG_INPUT',
                'supervisor_pin' => '000000',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('supervisor_pin');

        // Valid supervisor PIN -> approved
        $this->actingAs($cashier)
            ->postJson(route('admin.orders.void', $order->id), [
                'reason_code' => 'WRONG_INPUT',
                'supervisor_pin' => '654321',
            ])
            ->assertOk()
            ->assertJsonPath('void_transaction.approved_by', $manager->id);
    }

    public function test_tenant_isolation_blocks_voiding_other_shop_order(): void
    {
        [$shopA, $managerA, $cashierA, $productA, $materialA] = $this->scenario();
        [$orderA] = $this->createPaidOrder($shopA, $productA, $materialA, $managerA, qty: 1, method: 'CASH');

        $shopB = Shop::factory()->create(['onboarding_status' => 'completed']);
        $managerB = User::factory()->create(['shop_id' => $shopB->id, 'role' => 'manager']);

        $this->actingAs($managerB)
            ->postJson(route('admin.orders.void', $orderA->id), [
                'reason_code' => 'CUSTOMER_CANCEL',
            ])
            ->assertNotFound();
    }

    public function test_branch_scoped_completed_qris_order_can_be_voided_via_branch_route(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $shop->forceFill(['branches_enabled' => true])->save();
        $branch = Branch::create([
            'shop_id' => $shop->id,
            'name' => 'Outlet Demo',
            'slug' => 'outlet-demo',
            'is_primary' => true,
            'is_active' => true,
        ]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $product = Product::factory()->create(['shop_id' => $shop->id, 'price' => 21000]);
        $material = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Patty Ayam',
            'unit' => 'pcs',
            'current_stock' => 50,
            'min_stock' => 5,
            'cost_per_unit' => 5000,
        ]);
        ProductRecipe::create([
            'product_id' => $product->id,
            'raw_material_id' => $material->id,
            'amount' => 1,
        ]);

        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-BR001',
            'order_status' => 'COMPLETED',
            'payment_status' => 'PAID',
            'payment_method' => 'QRIS',
            'subtotal' => 21000,
            'grand_total' => 21000,
            'paid_at' => now(),
            'user_id' => $owner->id,
        ]);
        $order->forceFill(['branch_id' => $branch->id])->save();

        $modifierGroup = ModifierGroup::create([
            'shop_id' => $shop->id,
            'name' => 'Topping',
            'selection_type' => 'MULTIPLE',
        ]);
        $modifier = Modifier::create([
            'modifier_group_id' => $modifierGroup->id,
            'name' => 'Keju Saos',
            'price' => 3000,
        ]);
        $modifier->ingredients()->attach($material->id, ['amount' => 1]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 21000,
            'subtotal' => 21000,
            'modifiers' => [['id' => $modifier->id, 'name' => 'Keju Saos']],
            'status' => 'completed',
            'stock_posted_at' => now(),
        ]);

        Payment::create([
            'order_id' => $order->id,
            'shop_id' => $shop->id,
            'payment_method' => 'QRIS',
            'amount' => 21000,
            'reference_number' => 'QRIS-001',
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(route('branch.admin.orders.void', ['operatingBranch' => 'outlet-demo', 'order' => $order->id]), [
                'reason_code' => 'CUSTOMER_CANCEL',
                'reason_note' => 'Kada jadi ae',
                'stock_disposition' => 'restock',
                'supervisor_pin' => null,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.order_status', 'VOIDED');
    }

    /**
     * @return array{Shop, User, User, Product, RawMaterial, CashRegisterSession}
     */
    private function scenario(): array
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $manager = User::factory()->create(['shop_id' => $shop->id, 'role' => 'manager']);
        $cashier = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $product = Product::factory()->create(['shop_id' => $shop->id, 'price' => 25000]);
        $material = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Susu Segar',
            'unit' => 'ml',
            'current_stock' => 100,
            'min_stock' => 10,
            'cost_per_unit' => 20,
        ]);
        ProductRecipe::create([
            'product_id' => $product->id,
            'raw_material_id' => $material->id,
            'amount' => 20,
        ]);

        $register = CashRegister::create(['shop_id' => $shop->id, 'name' => 'Kasir 1', 'is_active' => true]);
        $session = CashRegisterSession::create([
            'cash_register_id' => $register->id,
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'expected_cash' => 0,
            'total_cash_sales' => 0,
            'status' => 'OPEN',
        ]);

        return [$shop, $manager, $cashier, $product, $material, $session];
    }

    /**
     * @return array{Order, OrderItem}
     */
    private function createPaidOrder(Shop $shop, Product $product, RawMaterial $material, User $actor, int $qty, string $method): array
    {
        $total = 25000 * $qty;
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-'.strtoupper(Str::random(6)),
            'order_status' => 'CONFIRMED',
            'payment_status' => 'PAID',
            'payment_method' => $method,
            'subtotal' => $total,
            'grand_total' => $total,
            'paid_at' => now(),
            'user_id' => $actor->id,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $qty,
            'unit_price' => 25000,
            'subtotal' => $total,
            'status' => 'pending',
            'stock_posted_at' => now(),
        ]);

        Payment::create([
            'order_id' => $order->id,
            'shop_id' => $shop->id,
            'payment_method' => $method,
            'amount' => $total,
            'reference_number' => 'PAY-'.Str::random(6),
            'paid_at' => now(),
        ]);

        $inventory = app(InventoryService::class);
        $outlet = $inventory->location($shop->id, InventoryLocation::Outlet);
        $inventory->move($material, $outlet, -(20 * $qty), 'out_order', 'Order', $order->id, "Pesanan #{$order->id}", $actor->id);

        if ($method === 'CASH') {
            $session = CashRegisterSession::where('status', 'OPEN')->latest('id')->first();
            if ($session) {
                $session->update([
                    'expected_cash' => (float) $session->expected_cash + $total,
                    'total_cash_sales' => (float) $session->total_cash_sales + $total,
                ]);
            }
        }

        return [$order, $item];
    }
}
