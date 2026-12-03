<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PickupOnlyModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_switch_ordering_mode_and_pickup_mode_renders_outlet_selector_with_address(): void
    {
        $shop = Shop::factory()->create(['name' => 'Burgerkat App', 'slug' => 'burgerkat-app']);
        $shop->forceFill(['branches_enabled' => true])->save();

        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branchA = Branch::create([
            'shop_id' => $shop->id,
            'name' => 'Outlet Tamalanrea',
            'slug' => 'tamalanrea',
            'address' => 'Jl. Perintis Kemerdekaan No. 10',
            'is_active' => true,
            'is_primary' => true,
        ]);
        $branchB = Branch::create([
            'shop_id' => $shop->id,
            'name' => 'Outlet Panakkukang',
            'slug' => 'panakkukang',
            'address' => 'Jl. Boulevard Raya No. 88',
            'static_qris_path' => 'qris/panakkukang.png',
            'is_active' => true,
        ]);

        // Default mode is qr_menu
        $this->get(route('shop.menu', ['slug' => $shop->slug]))
            ->assertOk()
            ->assertSee('Deliver To / Meja');

        $this->get(route('shop.cart', ['slug' => $shop->slug]))
            ->assertOk()
            ->assertSee('Informasi Meja &amp; Pemesan', false)
            ->assertSee('Dine In (Di Tempat)')
            ->assertSee('Nomor Meja');

        // Owner switches to pickup_only
        $this->actingAs($owner)
            ->postJson('/admin/api/settings', [
                'name' => $shop->name,
                'ordering_mode' => Shop::ORDERING_MODE_PICKUP_ONLY,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue($shop->fresh()->isPickupOnly());

        // Menu now displays app-like Pick Up di Outlet pill
        $this->get(route('shop.menu', ['slug' => $shop->slug]))
            ->assertOk()
            ->assertSee('Pick Up di Outlet')
            ->assertDontSee('Deliver To / Meja');

        // Cart now displays outlet selector with addresses and no table input
        $this->get(route('shop.branch.cart', ['slug' => $shop->slug, 'branchSlug' => $branchA->slug]))
            ->assertOk()
            ->assertSee('Informasi Pick Up &amp; Pemesan', false)
            ->assertSee('Pilih Outlet Pengambilan')
            ->assertSee('Outlet Tamalanrea')
            ->assertSee('Jl. Perintis Kemerdekaan No. 10')
            ->assertSee('Outlet Panakkukang')
            ->assertSee('Jl. Boulevard Raya No. 88')
            ->assertDontSee('Dine In (Di Tempat)')
            ->assertDontSee('Nomor Meja');

        // Submitting order enforces TAKEAWAY and routes to selected pickup outlet
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_name' => 'Burgers',
            'name' => 'Sultan Burger',
            'price' => 30000,
        ]);

        $response = $this->postJson(route('shop.branch.order.submit', ['slug' => $shop->slug, 'branchSlug' => $branchA->slug]), [
            'request_id' => (string) Str::uuid(),
            'branch_slug' => $branchB->slug,
            'customer_name' => 'Randy',
            'payment_method' => 'CASH',
            'fulfillment_type' => 'DINE_IN',
            'items' => [
                ['id' => $product->id, 'qty' => 1],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('orders', [
            'shop_id' => $shop->id,
            'branch_id' => $branchB->id,
            'fulfillment_type' => 'TAKEAWAY',
        ]);

        // Stock check returns available=true on Branch A and available=false when sold out on Branch B
        BranchProduct::create([
            'branch_id' => $branchB->id,
            'product_id' => $product->id,
            'is_available' => true,
            'is_sold_out' => true,
        ]);

        $this->postJson(route('shop.branch.stock-check', ['slug' => $shop->slug, 'branchSlug' => $branchA->slug]), [
            'branch_slug' => $branchA->slug,
            'items' => [['id' => $product->id, 'qty' => 1]],
        ])->assertOk()->assertJsonPath('available', true);

        $this->postJson(route('shop.branch.stock-check', ['slug' => $shop->slug, 'branchSlug' => $branchB->slug]), [
            'branch_slug' => $branchB->slug,
            'items' => [['id' => $product->id, 'qty' => 1]],
        ])->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonPath('unavailable_items.0.id', $product->id);
    }
}
