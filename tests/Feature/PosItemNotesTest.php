<?php

namespace Tests\Feature;

use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PosItemNotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_product_keeps_distinct_notes_and_quantities_through_hold_and_recall(): void
    {
        [$cashier, $product] = $this->scenario();
        $items = [['id' => $product->id, 'qty' => 2, 'notes' => 'Tanpa gula'], ['id' => $product->id, 'qty' => 1, 'notes' => "Es sedikit\nBungkus terpisah"]];
        $response = $this->actingAs($cashier)->postJson(route('admin.pos.orders.hold'), ['items' => $items])->assertOk();
        $order = Order::findOrFail($response->json('order_id'));
        $this->assertEquals(75000, $order->grand_total);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'quantity' => 2, 'notes' => 'Tanpa gula']);
        $this->postJson(route('admin.pos.orders.recall', $order->id))->assertOk()
            ->assertJsonPath('order.items.0.notes', 'Tanpa gula')->assertJsonPath('order.items.1.notes', "Es sedikit\nBungkus terpisah");
        $this->getJson(route('admin.pos.orders.held'))->assertOk()->assertJsonPath('0.items.0.notes', 'Tanpa gula');
        $this->get(route('admin.pos.index'))->assertOk()->assertSee('Catatan customer');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_checkout_preserves_notes_and_recall_can_edit_or_clear_them(): void
    {
        [$cashier, $product] = $this->scenario();
        $this->openRegister($cashier);
        $items = [['id' => $product->id, 'qty' => 1, 'notes' => 'Tanpa gula'], ['id' => $product->id, 'qty' => 1, 'notes' => 'Es sedikit']];
        $response = $this->actingAs($cashier)->postJson(route('admin.pos.orders.hold'), ['items' => $items])->assertOk();
        $id = $response->json('order_id');
        $items[0]['notes'] = '  Panas saja  ';
        $items[1]['notes'] = '';
        $payload = $this->payment($items) + ['recalled_order_id' => $id];
        $this->postJson(route('admin.pos.orders.submit'), $payload)->assertOk()->assertJsonPath('order_id', $id);
        $this->assertDatabaseHas('order_items', ['order_id' => $id, 'notes' => 'Panas saja']);
        $this->assertDatabaseHas('order_items', ['order_id' => $id, 'notes' => null]);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('orders', ['id' => $id, 'payment_status' => 'PAID', 'grand_total' => 50000]);
        $this->postJson(route('admin.pos.orders.submit'), $payload)->assertOk();
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_direct_checkout_sends_plain_text_notes_to_kitchen_and_escaped_receipt(): void
    {
        [$cashier, $product] = $this->scenario();
        $this->openRegister($cashier);
        $note = '<img src=x onerror=alert(1)>';
        $response = $this->actingAs($cashier)->postJson(route('admin.pos.orders.submit'), $this->payment([['id' => $product->id, 'qty' => 1, 'notes' => $note]]))->assertOk();
        $id = $response->json('order_id');
        $this->assertDatabaseHas('orders', ['id' => $id, 'order_status' => 'COMPLETED', 'payment_status' => 'PAID']);
        $this->assertDatabaseHas('order_items', ['order_id' => $id, 'notes' => $note]);
        $this->get('/admin/api/orders/'.$id.'/print')->assertOk()->assertSee($note)->assertDontSee($note, false);
        $this->getJson('/admin/api/orders/live')->assertOk()->assertJsonFragment(['notes' => $note]);
        $barista = User::factory()->create(['shop_id' => $cashier->shop_id, 'role' => 'barista']);
        $this->actingAs($barista)->get(route('admin.kitchen.index'))->assertOk()->assertDontSee($note, false);
        // Active kitchen queue excludes already-completed POS orders; verify kitchen notes via an active CONFIRMED order
        $heldId = $this->actingAs($cashier)->postJson(route('admin.pos.orders.hold'), ['items' => [['id' => $product->id, 'qty' => 1, 'notes' => $note]]])->assertOk()->json('order_id');
        Order::whereKey($heldId)->update(['order_status' => 'CONFIRMED']);
        $this->actingAs($barista)->getJson(route('admin.kitchen.orders'))->assertOk()->assertJsonFragment(['id' => $heldId, 'notes' => $note]);
    }

    #[TestWith(['admin.pos.orders.hold'])]
    #[TestWith(['admin.pos.orders.submit'])]
    public function test_note_limit_is_enforced_before_any_order_is_written(string $route): void
    {
        [$cashier, $product] = $this->scenario();
        $payload = $this->payment([['id' => $product->id, 'qty' => 1, 'notes' => str_repeat('a', 256)]]);
        $this->actingAs($cashier)->postJson(route($route), $payload)->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.notes')->assertJsonFragment(['Catatan produk maksimal 255 karakter.']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    #[TestWith(['admin.pos.orders.hold'])]
    #[TestWith(['admin.pos.orders.submit'])]
    public function test_notes_must_be_text(string $route): void
    {
        [$cashier, $product] = $this->scenario();
        $payload = $this->payment([['id' => $product->id, 'qty' => 1, 'notes' => ['unexpected']]]);
        $this->actingAs($cashier)->postJson(route($route), $payload)->assertUnprocessable()->assertJsonValidationErrors('items.0.notes');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_maximum_length_and_empty_notes_are_supported(): void
    {
        [$cashier, $product] = $this->scenario();
        $items = [['id' => $product->id, 'qty' => 1, 'notes' => str_repeat('é', 255)], ['id' => $product->id, 'qty' => 1, 'notes' => '   ']];
        $response = $this->actingAs($cashier)->postJson(route('admin.pos.orders.hold'), ['items' => $items])->assertOk();
        $this->assertDatabaseHas('order_items', ['order_id' => $response->json('order_id'), 'notes' => str_repeat('é', 255)]);
        $this->assertDatabaseHas('order_items', ['order_id' => $response->json('order_id'), 'notes' => null]);
    }

    public function test_notes_cannot_be_used_to_access_another_cafes_order(): void
    {
        [$cashier, $product] = $this->scenario();
        $other = Shop::factory()->create();
        $order = Order::create(['shop_id' => $other->id, 'order_status' => 'HOLD']);
        $this->actingAs($cashier)->postJson(route('admin.pos.orders.recall', $order->id))->assertNotFound();
        $product->update(['shop_id' => $other->id]);
        $this->postJson(route('admin.pos.orders.hold'), ['items' => [['id' => $product->id, 'qty' => 1, 'notes' => 'Secret']]])->assertUnprocessable();
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_pos_supports_merchant_order_channels_gojek_shopee_grab(): void
    {
        [$cashier, $product] = $this->scenario();
        $this->openRegister($cashier);

        $this->actingAs($cashier)->get(route('admin.pos.index'))
            ->assertOk()
            ->assertSee('Gojek')
            ->assertSee('Shopee')
            ->assertSee('Grab');

        // Submit Gojek merchant order
        $gojekPayload = array_merge($this->payment([['id' => $product->id, 'qty' => 2]]), [
            'order_channel' => 'GOJEK',
            'merchant_order_code' => 'GF-8812',
            'fulfillment_type' => 'DELIVERY',
        ]);
        $gojekRes = $this->actingAs($cashier)->postJson(route('admin.pos.orders.submit'), $gojekPayload)->assertOk();
        $this->assertDatabaseHas('orders', [
            'id' => $gojekRes->json('order_id'),
            'order_channel' => 'GOJEK',
            'merchant_order_code' => 'GF-8812',
            'fulfillment_type' => 'DELIVERY',
        ]);

        // Hold & recall Shopee merchant order
        $holdRes = $this->actingAs($cashier)->postJson(route('admin.pos.orders.hold'), [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'order_channel' => 'SHOPEE',
            'merchant_order_code' => 'SF-4421',
            'fulfillment_type' => 'DELIVERY',
        ])->assertOk();

        $this->actingAs($cashier)->postJson(route('admin.pos.orders.recall', $holdRes->json('order_id')))
            ->assertOk()
            ->assertJsonPath('order.order_channel', 'SHOPEE')
            ->assertJsonPath('order.merchant_order_code', 'SF-4421');
    }

    public function test_owner_can_toggle_dine_in_and_sales_modes_in_store_settings(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'sales_modes' => null]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);

        $this->assertFalse($shop->allowsDineIn());
        $this->assertSame(['TAKEAWAY', 'DELIVERY'], $shop->effectiveSalesModes());

        // Owner enables Dine-In
        $this->actingAs($owner)->postJson(route('admin.settings.save'), [
            'name' => $shop->name,
            'sales_modes' => json_encode(['DINE_IN', 'TAKEAWAY', 'DELIVERY']),
        ])->assertOk()->assertJsonPath('success', true);

        $shop->refresh();
        $this->assertTrue($shop->allowsDineIn());
        $this->assertSame(['DINE_IN', 'TAKEAWAY', 'DELIVERY'], $shop->effectiveSalesModes());

        // Owner disables Dine-In again
        $this->actingAs($owner)->postJson(route('admin.settings.save'), [
            'name' => $shop->name,
            'sales_modes' => json_encode(['TAKEAWAY', 'DELIVERY']),
        ])->assertOk();

        $this->assertFalse($shop->fresh()->allowsDineIn());

        // Empty sales_modes rejected
        $this->actingAs($owner)->postJson(route('admin.settings.save'), [
            'name' => $shop->name,
            'sales_modes' => json_encode([]),
        ])->assertUnprocessable();
    }

    public function test_editing_a_merchant_open_bill_keeps_the_new_channel_and_app_payment_out_of_cash(): void
    {
        [$cashier, $product] = $this->scenario();
        $this->openRegister($cashier);
        $items = [['id' => $product->id, 'qty' => 1, 'notes' => 'Tanpa es', 'serving_type' => 'DINE_IN']];
        $this->actingAs($cashier);
        $orderId = $this->postJson(route('admin.pos.orders.hold'), [
            'items' => $items, 'table' => 'A1', 'fulfillment_type' => 'DINE_IN',
        ])->assertOk()->json('order_id');

        $this->postJson(route('admin.pos.orders.hold'), [
            'recalled_order_id' => $orderId,
            'items' => $items,
            'order_channel' => 'GRAB',
            'merchant_order_code' => 'GR-783',
            'table' => 'A1',
            'fulfillment_type' => 'DINE_IN',
        ])->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $orderId, 'order_channel' => 'GRAB', 'merchant_order_code' => 'GR-783',
            'fulfillment_type' => 'DELIVERY', 'table_id' => null,
        ]);
        $this->assertDatabaseHas('order_items', ['order_id' => $orderId, 'serving_type' => 'DELIVERY', 'notes' => 'Tanpa es']);
        $this->postJson(route('admin.pos.orders.recall', $orderId))->assertOk()
            ->assertJsonPath('order.order_channel', 'GRAB')
            ->assertJsonPath('order.merchant_order_code', 'GR-783');

        $this->postJson(route('admin.pos.orders.hold'), [
            'recalled_order_id' => $orderId, 'items' => $items, 'order_channel' => 'SHOPEE',
        ])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'order_channel' => 'SHOPEE', 'merchant_order_code' => null]);

        $payment = array_replace($this->payment($items), [
            'recalled_order_id' => $orderId, 'order_channel' => 'GRAB', 'merchant_order_code' => 'GR-783',
            'payment_method' => 'OTHER', 'amount_paid' => 30000,
        ]);
        $this->postJson(route('admin.pos.orders.submit'), $payment)->assertUnprocessable()->assertJsonValidationErrors('amount_paid');
        $payment['amount_paid'] = 25000;
        $this->postJson(route('admin.pos.orders.submit'), $payment)->assertOk()->assertJsonPath('order_id', $orderId);
        $this->assertDatabaseHas('cash_register_sessions', ['user_id' => $cashier->id, 'total_cash_sales' => 0, 'total_other_sales' => 25000]);
        $this->get('/admin/api/orders/'.$orderId.'/print?type=kitchen')->assertOk()->assertSee('Grab')->assertSee('GR-783');
        $this->get('/admin/api/orders/'.$orderId.'/print?type=customer')->assertOk()->assertSee('Dibayar di aplikasi')->assertSee('GR-783');
    }

    public function test_offline_merchant_payment_keeps_reference_and_replays_without_counting_cash(): void
    {
        [$cashier, $product] = $this->scenario();
        $this->openRegister($cashier);
        $payload = array_replace($this->payment([['id' => $product->id, 'qty' => 1]]), [
            'order_channel' => 'SHOPEE',
            'merchant_order_code' => 'SF-1234',
            'payment_method' => 'OTHER',
            'amount_paid' => 25000,
            'offline_created_at' => now()->toIso8601String(),
        ]);

        $this->actingAs($cashier);
        $endpoint = route('admin.pos.orders.sync-offline');
        $orderId = $this->postJson($endpoint, $payload)->assertOk()->json('order_id');
        $this->postJson($endpoint, $payload)->assertOk()->assertJsonPath('order_id', $orderId);
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'order_channel' => 'SHOPEE', 'merchant_order_code' => 'SF-1234', 'fulfillment_type' => 'DELIVERY']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('cash_register_sessions', ['user_id' => $cashier->id, 'total_cash_sales' => 0, 'total_other_sales' => 25000]);
    }

    public function test_hold_notes_require_authenticated_pos_permission(): void
    {
        $this->postJson(route('admin.pos.orders.hold'), [])->assertUnauthorized();
        [$cashier, $product] = $this->scenario();
        $cashier->update(['role' => 'barista']);
        $this->actingAs($cashier)->postJson(route('admin.pos.orders.hold'), ['items' => [['id' => $product->id, 'qty' => 1, 'notes' => 'Hidden']]])->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pos_order_creation_supports_legacy_price_column_if_present(): void
    {
        if (! Schema::hasColumn('order_items', 'price')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->decimal('price', 12, 2);
            });
        }

        [$cashier, $product] = $this->scenario();
        $this->openRegister($cashier);
        $items = [['id' => $product->id, 'qty' => 1, 'notes' => 'Legacy test']];
        $payload = $this->payment($items);

        $response = $this->actingAs($cashier)->postJson(route('admin.pos.orders.submit'), $payload)->assertOk();
        $orderId = $response->json('order_id');

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'unit_price' => 25000,
            'price' => 25000,
        ]);
    }

    /** @return array{User, Product} */
    private function scenario(): array
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $cashier = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $product = Product::factory()->create(['shop_id' => $shop->id, 'price' => 25000]);

        return [$cashier, $product];
    }

    private function openRegister(User $cashier): void
    {
        $register = CashRegister::create(['shop_id' => $cashier->shop_id, 'name' => 'Test register', 'is_active' => true]);
        CashRegisterSession::create(['cash_register_id' => $register->id, 'user_id' => $cashier->id, 'opened_at' => now(), 'opening_cash' => 0, 'status' => 'OPEN']);
    }

    /** @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    private function payment(array $items): array
    {
        return ['items' => $items, 'request_id' => (string) Str::uuid(), 'payment_method' => 'CASH', 'amount_paid' => 100000];
    }
}
