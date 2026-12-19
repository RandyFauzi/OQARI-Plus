<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PrintOrderReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_normal_customer_receipt_print_returns_ok(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Burger']);
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Burger Fiktif',
            'price' => 25000,
        ]);

        $order = Order::create([
            'shop_id' => $shop->id,
            'customer_name' => 'Pelanggan Uji',
            'grand_total' => 25000,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'order_status' => 'COMPLETED',
            'fulfillment_type' => 'TAKEAWAY',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 25000,
            'quantity' => 1,
            'subtotal' => 25000,
        ]);

        $this->actingAs($owner)
            ->get("/admin/api/orders/{$order->id}/print?type=customer")
            ->assertOk()
            ->assertSee('Burger Fiktif')
            ->assertSee('Pelanggan Uji');
    }

    public function test_non_numeric_or_null_order_id_returns_404_instead_of_type_error(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);

        $this->actingAs($owner);

        foreach (['null', 'undefined', 'abc', '0'] as $invalidId) {
            $this->get("/admin/api/orders/{$invalidId}/print?type=customer")
                ->assertNotFound();
        }
    }

    public function test_print_order_preserves_permission_and_shop_branch_scoping(): void
    {
        $shop = Shop::factory()->create([
            'onboarding_status' => 'completed',
            'branches_enabled' => true,
        ]);
        $branchA = Branch::create(['shop_id' => $shop->id, 'name' => 'Cabang A', 'slug' => 'cabang-a', 'is_active' => true, 'is_primary' => true]);
        $branchB = Branch::create(['shop_id' => $shop->id, 'name' => 'Cabang B', 'slug' => 'cabang-b', 'is_active' => true]);

        $crewNoView = User::factory()->create(['shop_id' => $shop->id, 'role' => 'crew']);
        $cashierBranchB = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $branchB->memberships()->create(['user_id' => $cashierBranchB->id, 'role' => 'cashier']);

        $otherShop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $otherOwner = User::factory()->create(['shop_id' => $otherShop->id, 'role' => 'owner']);

        $orderBranchA = Order::create([
            'shop_id' => $shop->id,
            'branch_id' => $branchA->id,
            'customer_name' => 'Tamu A',
            'grand_total' => 15000,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'order_status' => 'COMPLETED',
            'fulfillment_type' => 'TAKEAWAY',
        ]);

        // User without view-orders permission -> 403
        $this->actingAs($crewNoView)
            ->get("/admin/api/orders/{$orderBranchA->id}/print?type=customer")
            ->assertForbidden();

        // User from another shop -> 404
        $this->actingAs($otherOwner)
            ->get("/admin/api/orders/{$orderBranchA->id}/print?type=customer")
            ->assertNotFound();

        // User scoped to Branch B cannot print Branch A order -> 404
        $this->actingAs($cashierBranchB)
            ->withSession(['active_branch_id' => $branchB->id])
            ->get("/admin/api/orders/{$orderBranchA->id}/print?type=customer")
            ->assertNotFound();
    }

    public function test_ui_disables_print_buttons_until_valid_order_id_is_available(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);

        $this->actingAs($owner)
            ->get(route('admin.pos.index'))
            ->assertOk()
            ->assertSee(':disabled="!canPrintSuccessReceipt()"', false);

        $dialogHtml = Blade::render('<x-pos-order-detail />');
        $this->assertStringContainsString(':disabled="pending || loading || !hasValidOrderId"', $dialogHtml);
    }
}
