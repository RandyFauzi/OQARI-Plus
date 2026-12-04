<?php

namespace Tests\Feature;

use App\Actions\Branch\ManageBranches;
use App\Actions\Inventory\ManagePurchasing;
use App\Models\Branch;
use App\Models\InventoryLocation;
use App\Models\RawMaterial;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WarehouseDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_po_receipt_adds_warehouse_stock_and_dispatch_moves_stock_to_selected_outlet(): void
    {
        $shop = Shop::factory()->create();
        $shop->forceFill(['branches_enabled' => true])->save();

        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branchA = Branch::create(['shop_id' => $shop->id, 'name' => 'Outlet Tamalanrea', 'slug' => 'tamalanrea', 'is_active' => true, 'is_primary' => true]);
        $branchB = Branch::create(['shop_id' => $shop->id, 'name' => 'Outlet Panakkukang', 'slug' => 'panakkukang', 'is_active' => true]);

        $material = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Daging Patty',
            'unit' => 'pcs',
            'cost_per_unit' => 12000,
            'current_stock' => 0,
            'min_stock' => 10,
        ]);

        $supplier = Supplier::create(['shop_id' => $shop->id, 'name' => 'PT Beef Indo']);
        $purchasing = app(ManagePurchasing::class);
        $po = $purchasing->createOrder($owner, [
            'supplier_id' => $supplier->id,
            'request_id' => (string) Str::uuid(),
            'items' => [
                ['raw_material_id' => $material->id, 'quantity' => 100, 'unit_cost' => 12000],
            ],
        ]);
        $purchasing->approve($owner, $po->id);
        $purchasing->receive($owner, $po->id, [
            'request_id' => (string) Str::uuid(),
            'delivery_reference' => 'SJ-001',
            'items' => [
                [
                    'purchase_order_item_id' => $po->items()->first()->id,
                    'accepted_quantity' => 100,
                    'rejected_quantity' => 0,
                    'rejection_reason' => null,
                ],
            ],
        ]);

        $inventory = app(InventoryService::class);
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);
        $outletA = $inventory->location($shop->id, InventoryLocation::Outlet, $branchA->id);
        $outletB = $inventory->location($shop->id, InventoryLocation::Outlet, $branchB->id);

        $this->assertSame(100.0, (float) $warehouse->balances()->where('raw_material_id', $material->id)->value('quantity'));

        $this->actingAs($owner)
            ->get(route('admin.warehouse.index'))
            ->assertOk()
            ->assertSee('Stok Gudang Utama')
            ->assertSee('Tingkat Bisnis')
            ->assertSee('Daging Patty')
            ->assertSee('Outlet Tamalanrea');

        $this->actingAs($owner)
            ->get('/cabang/'.$branchA->slug.'/admin/warehouse')
            ->assertNotFound();

        $requestId = (string) Str::uuid();
        $payload = [
            'request_id' => $requestId,
            'branch_id' => $branchA->id,
            'notes' => 'Diambil oleh Budi',
            'items' => [
                ['raw_material_id' => $material->id, 'quantity' => 35],
            ],
        ];

        $this->actingAs($owner)
            ->post(route('admin.warehouse.dispatch'), $payload)
            ->assertRedirect(route('admin.warehouse.index'));

        // Idempotent retry with same request_id should not double-deduct
        $this->actingAs($owner)
            ->post(route('admin.warehouse.dispatch'), $payload)
            ->assertRedirect(route('admin.warehouse.index'));

        $this->assertSame(65.0, (float) $warehouse->balances()->where('raw_material_id', $material->id)->value('quantity'));
        $this->assertSame(35.0, (float) $outletA->balances()->where('raw_material_id', $material->id)->value('quantity'));
        $this->assertNull($outletB->balances()->where('raw_material_id', $material->id)->value('quantity'));

        // Re-visiting warehouse page with existing dispatches & receipts must render cleanly without relation errors
        $this->actingAs($owner)
            ->get(route('admin.warehouse.index'))
            ->assertOk()
            ->assertSee('SJ-001')
            ->assertSee($owner->name);
    }

    public function test_dispatch_rejects_excessive_quantity_and_unauthorized_users(): void
    {
        $shop = Shop::factory()->create();
        $shop->forceFill(['branches_enabled' => true])->save();

        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $cashier = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $branchManager = User::factory()->create(['shop_id' => $shop->id, 'role' => 'manager']);
        $warehouseStaff = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'manager',
            'permissions' => ['manage-inventory', 'dispatch-stock'],
        ]);
        $branch = Branch::create(['shop_id' => $shop->id, 'name' => 'Outlet A', 'slug' => 'outlet-a', 'is_active' => true]);
        app(ManageBranches::class)->assign($branch, $branchManager, 'manager');

        $material = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Roti Burger',
            'unit' => 'pcs',
            'cost_per_unit' => 3000,
            'current_stock' => 0,
            'min_stock' => 5,
        ]);

        $this->actingAs($cashier)->get(route('admin.warehouse.index'))->assertForbidden();
        $this->actingAs($branchManager)->get(route('admin.warehouse.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.warehouse.index'))->assertOk();

        // Central 'warehouse' (Admin Gudang) role without outlet membership
        $adminGudang = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'warehouse',
        ]);
        $this->assertSame('admin.warehouse.index', $adminGudang->homeRoute());
        $this->actingAs($adminGudang)->get(route('admin.warehouse.index'))->assertOk()->assertDontSee('Bahan & Stok');
        $this->actingAs($adminGudang)->get(route('admin.warehouse.outlets'))->assertOk()->assertSee('Outlet A')->assertSee('Roti Burger');
        $this->actingAs($owner)->get(route('admin.warehouse.outlets'))->assertOk()->assertSee('Outlet A')->assertSee('Roti Burger');
        $this->actingAs($adminGudang)->get(route('admin.purchases.index'))->assertOk()->assertSee('Buat PO')->assertSee('Kelola Jenis Bahan');
        $this->actingAs($adminGudang)->get(route('admin.production.index'))->assertOk()->assertSee('Olah Bahan Jadi');
        $this->actingAs($adminGudang)->get(route('admin.inventory.index'))->assertForbidden();
        $this->actingAs($adminGudang)->get(route('admin.pos.index'))->assertForbidden();

        $this->actingAs($owner)
            ->post(route('admin.warehouse.dispatch'), [
                'request_id' => (string) Str::uuid(),
                'branch_id' => $branch->id,
                'items' => [
                    ['raw_material_id' => $material->id, 'quantity' => 10],
                ],
            ])
            ->assertSessionHasErrors('items');
    }
}
