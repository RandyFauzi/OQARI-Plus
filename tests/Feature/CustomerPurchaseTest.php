<?php

namespace Tests\Feature;

use App\Actions\Branch\ManageBranches;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_search_and_review_paid_customer_orders_across_outlets(): void
    {
        [$owner, $first, $second] = $this->business();
        $older = $this->order($first, ['customer_name' => 'Rani Lama', 'customer_phone' => '0812-3456-7890', 'customer_email' => 'RANI@example.test', 'grand_total' => 25000]);
        $latest = $this->order($second, ['customer_phone' => '+62 812 3456 7890', 'grand_total' => 35000, 'created_at' => '2026-12-02 12:00:00']);
        $latest->items()->create(['product_id' => null, 'product_name' => 'Es Kopi Uji', 'quantity' => 2, 'unit_price' => 17500, 'subtotal' => 35000]);
        $this->order($first, ['customer_phone' => '081234567890', 'order_status' => 'CANCELLED', 'grand_total' => 90000]);
        $this->order($second, ['customer_phone' => '081234567890', 'payment_status' => 'UNPAID', 'grand_total' => 90000]);
        $namedOnly = $this->order($second, ['customer_name' => 'Tamu Tunai']);
        $this->order($second, ['customer_name' => 'Tamu Tunai']);
        $this->order(Branch::factory()->create(), ['customer_phone' => '081234567890', 'customer_email' => 'tenant-lain@example.test']);

        $index = route('admin.owner.customers.index');
        $detail = route('admin.owner.customers.show', $latest->id);
        $this->actingAs($owner)->get($index.'?q=RANI%40example.test')->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('rani@example.test')->assertSee('Rp 60.000')->assertSee($second->name)
            ->assertDontSee('tenant-lain@example.test')->assertDontSee('Tamu Tunai')
            ->assertViewHas('customers', fn ($customers) => $customers->total() === 1 && (int) $customers->first()->purchase_count === 2);

        $this->get($detail)->assertOk()->assertSee('2 transaksi')->assertSee('Rp 60.000')
            ->assertSee($first->name)->assertSee($second->name)->assertSee('Es Kopi Uji')
            ->assertSee((string) $older->id)->assertSee('02/12/2026');
        $this->get(route('admin.owner.customers.index', ['outlet' => $first->id, 'q' => '+62 812-3456-7890']))
            ->assertOk()->assertSee('Rp 25.000')->assertDontSee('Rp 60.000');
        $this->get(route('admin.owner.customers.show', ['purchase' => $latest->id, 'outlet' => $first->id]))->assertNotFound();
        $this->get(route('admin.owner.customers.index', ['q' => 'Tamu Tunai']))->assertOk()
            ->assertViewHas('customers', fn ($customers) => $customers->total() === 2);
        $this->get(route('admin.owner.customers.show', $namedOnly->id))->assertOk()->assertSee('1 transaksi');
    }

    public function test_outlet_history_and_contact_data_are_limited_by_permission_and_outlet(): void
    {
        [$owner, $first, $second] = $this->business();
        $manager = User::factory()->create(['shop_id' => $owner->shop_id, 'role' => 'manager']);
        $cashier = User::factory()->create(['shop_id' => $owner->shop_id, 'role' => 'cashier']);
        app(ManageBranches::class)->assign($first, $manager, 'manager');
        app(ManageBranches::class)->assign($first, $cashier, 'cashier');
        $visible = $this->order($first, ['customer_email' => 'Rani@EXAMPLE.TEST']);
        $this->order($first, ['customer_email' => 'rani@example.test']);
        $hidden = $this->order($second, ['customer_email' => 'rani@example.test', 'customer_name' => 'Data Outlet Lain']);
        $foreign = $this->order(Branch::factory()->create(), ['customer_email' => 'rani@example.test']);
        $url = fn (Branch $outlet, ?Order $order = null) => '/cabang/'.$outlet->slug.'/admin/customers'.($order ? '/'.$order->id : '');

        $this->get($url($first))->assertRedirect(route('login'));
        $this->actingAs($cashier)->get($url($first))->assertForbidden();
        $this->actingAs($manager)->get($url($first))->assertOk()
            ->assertSee('rani@example.test')->assertDontSee('Data Outlet Lain');
        $this->get($url($first, $visible))->assertOk()->assertSee('2 transaksi')->assertDontSee('Data Outlet Lain');
        $this->get($url($first, $hidden))->assertNotFound();
        $this->get($url($second))->assertNotFound();
        $this->get(route('admin.owner.customers.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.owner.customers.show', $foreign->id))->assertNotFound();
        $this->get(route('admin.owner.customers.index', ['outlet' => $foreign->branch_id]))->assertNotFound();
    }

    /** @return array{User, Branch, Branch} */
    private function business(): array
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branches = app(ManageBranches::class);

        return [$owner, $branches->enable($shop, 'Outlet Utama Uji'), $branches->create($shop, 'Outlet Selatan Uji')];
    }

    /** @param  array<string, mixed>  $attributes */
    private function order(Branch $outlet, array $attributes): Order
    {
        return OrderFactory::new()->create($attributes + [
            'shop_id' => $outlet->shop_id,
            'branch_id' => $outlet->id,
            'customer_name' => 'Rani',
            'grand_total' => 10000,
            'payment_status' => 'PAID',
            'order_status' => 'CONFIRMED',
            'payment_method' => 'QRIS',
            'created_at' => '2026-12-01 12:00:00',
        ]);
    }
}
