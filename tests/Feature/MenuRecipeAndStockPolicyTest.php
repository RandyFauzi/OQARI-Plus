<?php

namespace Tests\Feature;

use App\Actions\POS\SubmitPosOrder;
use App\Models\Category;
use App\Models\InventoryLocation;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Shop;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MenuRecipeAndStockPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_menu_saves_recipes_syncs_hpp_and_enforces_shop_isolation(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Burger']);

        $patty = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Patty Sapi',
            'unit' => 'pcs',
            'cost_per_unit' => 6000,
        ]);
        $bun = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Roti Burger',
            'unit' => 'pcs',
            'cost_per_unit' => 2000,
        ]);

        $otherShop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $foreignMaterial = RawMaterial::create([
            'shop_id' => $otherShop->id,
            'name' => 'Foreign Material',
            'unit' => 'pcs',
            'cost_per_unit' => 5000,
        ]);

        $this->actingAs($owner)->postJson('/admin/api/menu/bulk', [
            'items' => [
                [
                    'name' => 'Burger Spesial',
                    'price' => 30000,
                    'category_id' => $category->id,
                    'recipes' => json_encode([
                        ['raw_material_id' => $patty->id, 'amount' => 2],
                        ['raw_material_id' => $bun->id, 'amount' => 1],
                        ['raw_material_id' => $foreignMaterial->id, 'amount' => 5],
                    ]),
                ],
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $product = Product::where('shop_id', $shop->id)->where('name', 'Burger Spesial')->firstOrFail();
        $this->assertSame(14000.0, (float) $product->cogs);
        $this->assertDatabaseHas('product_recipes', [
            'product_id' => $product->id,
            'raw_material_id' => $patty->id,
            'amount' => 2,
        ]);
        $this->assertDatabaseMissing('product_recipes', [
            'product_id' => $product->id,
            'raw_material_id' => $foreignMaterial->id,
        ]);
    }

    public function test_pos_deducts_outlet_stock_and_respects_strict_vs_flexible_stock_policy(): void
    {
        $shop = Shop::factory()->create([
            'onboarding_status' => 'completed',
            'allow_negative_stock' => false,
        ]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Burger']);
        $patty = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Patty Sapi',
            'unit' => 'pcs',
            'cost_per_unit' => 5000,
            'current_stock' => 0,
        ]);
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Jagoan Burger',
            'price' => 25000,
            'cogs' => 5000,
        ]);
        $product->recipes()->create([
            'raw_material_id' => $patty->id,
            'amount' => 1,
        ]);

        // Strict mode with 0 outlet stock: POS shows "Bahan Habis" and order is rejected
        $this->actingAs($owner)->get(route('admin.pos.index'))
            ->assertOk()
            ->assertSee('Bahan Habis');

        try {
            app(SubmitPosOrder::class)->execute($owner, [
                'request_id' => (string) Str::uuid(),
                'fulfillment_type' => 'TAKEAWAY',
                'payment_method' => 'CASH',
                'amount_paid' => 25000,
                'items' => [['id' => $product->id, 'qty' => 1]],
            ]);
            $this->fail('Expected ValidationException when outlet stock is insufficient in strict mode.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        // Toggle flexible mode ON via settings endpoint
        $this->actingAs($owner)->postJson(route('admin.settings.save'), [
            'name' => $shop->name,
            'allow_negative_stock' => 1,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertTrue((bool) $shop->fresh()->allow_negative_stock);

        // Flexible mode allows order and deducts outlet stock into negative
        $order = app(SubmitPosOrder::class)->execute($owner, [
            'request_id' => (string) Str::uuid(),
            'fulfillment_type' => 'TAKEAWAY',
            'payment_method' => 'CASH',
            'amount_paid' => 50000,
            'items' => [['id' => $product->id, 'qty' => 2]],
        ]);

        $inventory = app(InventoryService::class);
        $outlet = $inventory->location($shop->id, InventoryLocation::Outlet);
        $this->assertSame(-2.0, (float) $outlet->balances()->where('raw_material_id', $patty->id)->value('quantity'));
        $this->assertDatabaseHas('stock_mutations', [
            'shop_id' => $shop->id,
            'raw_material_id' => $patty->id,
            'reference_type' => 'Order',
            'reference_id' => $order->id,
            'amount' => -2,
        ]);

        // Add 5 stock to outlet -> max_sellable = 3 -> POS shows "Sisa ~3 porsi"
        $inventory->move($patty->fresh(), $outlet, 5, 'in', 'Adjustment', null, 'Stok Masuk', $owner->id);
        $this->actingAs($owner)->get(route('admin.pos.index'))
            ->assertOk()
            ->assertSee('Sisa ~3 porsi');
    }

    public function test_web_order_menu_marks_items_sold_out_when_material_is_empty_in_strict_mode(): void
    {
        $shop = Shop::factory()->create([
            'onboarding_status' => 'completed',
            'allow_negative_stock' => false,
        ]);
        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Burger', 'is_active' => true]);
        $patty = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Patty Sapi',
            'unit' => 'pcs',
            'cost_per_unit' => 5000,
            'current_stock' => 0,
        ]);
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Jagoan Burger',
            'price' => 25000,
            'cogs' => 5000,
            'is_sold_out' => false,
        ]);
        $product->recipes()->create([
            'raw_material_id' => $patty->id,
            'amount' => 1,
        ]);

        // Strict mode with 0 stock -> is_material_sold_out is true on web order menu
        $this->get(route('shop.menu', ['slug' => $shop->slug]))
            ->assertOk()
            ->assertSee('"is_material_sold_out":true', false);

        // Flexible mode -> is_material_sold_out is false even with 0 stock
        $shop->update(['allow_negative_stock' => true]);
        $this->get(route('shop.menu', ['slug' => $shop->slug]))
            ->assertOk()
            ->assertSee('"is_material_sold_out":false', false);
    }
}
