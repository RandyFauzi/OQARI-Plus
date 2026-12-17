<?php

namespace Tests\Feature;

use App\Actions\Branch\ManageBranches;
use App\Actions\Inventory\ManagePurchasing;
use App\Models\Branch;
use App\Models\InventoryLocation;
use App\Models\RawMaterial;
use App\Models\Shop;
use App\Models\StockTransfer;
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

    public function test_warehouse_and_central_kitchen_can_revise_dispatched_quantity_and_record_activity_log(): void
    {
        $shop = Shop::factory()->create();
        $shop->forceFill(['branches_enabled' => true])->save();
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $adminGudang = User::factory()->create(['shop_id' => $shop->id, 'role' => 'warehouse']);
        $branch = Branch::create(['shop_id' => $shop->id, 'name' => 'Outlet Patty', 'slug' => 'outlet-patty', 'is_active' => true]);

        $patty = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Patty Burger',
            'unit' => 'pcs',
            'cost_per_unit' => 5000,
            'current_stock' => 150,
            'min_stock' => 10,
        ]);

        $inventory = app(InventoryService::class);
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);
        $outlet = $inventory->location($shop->id, InventoryLocation::Outlet, $branch->id);
        $inventory->move($patty, $warehouse, 150, 'in', 'PurchaseOrder', 1, 'PO Awal', $owner->id);

        // Keluarkan 100 patty dari Gudang Utama ke Outlet
        $this->actingAs($adminGudang)->post(route('admin.warehouse.dispatch'), [
            'request_id' => (string) Str::uuid(),
            'branch_id' => $branch->id,
            'items' => [['raw_material_id' => $patty->id, 'quantity' => 100]],
        ])->assertRedirect(route('admin.warehouse.index'));

        $transfer = StockTransfer::where('shop_id', $shop->id)->sole();
        $this->assertSame(50.0, (float) $warehouse->balances()->where('raw_material_id', $patty->id)->value('quantity'));
        $this->assertSame(100.0, (float) $outlet->balances()->where('raw_material_id', $patty->id)->value('quantity'));

        // Revisi menjadi 89 patty (11 dikembalikan ke Gudang Utama)
        $this->actingAs($adminGudang)->patch(route('admin.warehouse.transfers.revise', $transfer), [
            'quantity' => 89,
            'reason' => 'Di outlet hanya terambil 89 pcs',
        ])->assertRedirect(route('admin.warehouse.index'));

        $transfer->refresh();
        $this->assertSame(89.0, (float) $transfer->sent_quantity);
        $this->assertSame(89.0, (float) $transfer->received_quantity);
        $this->assertSame(61.0, (float) $warehouse->balances()->where('raw_material_id', $patty->id)->value('quantity'));
        $this->assertSame(89.0, (float) $outlet->balances()->where('raw_material_id', $patty->id)->value('quantity'));

        $this->assertDatabaseHas('activity_logs', [
            'shop_id' => $shop->id,
            'user_id' => $adminGudang->id,
            'action' => 'stock_transfer.revised',
            'entity_type' => StockTransfer::class,
            'entity_id' => $transfer->id,
        ]);
    }

    public function test_warehouse_can_edit_material_and_locks_unit_when_stock_exists(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $adminGudang = User::factory()->create(['shop_id' => $shop->id, 'role' => 'warehouse']);
        $typoMaterial = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'daging',
            'unit' => 'pcs',
            'cost_per_unit' => 100,
            'current_stock' => 0,
            'minimum_stock' => 0,
        ]);

        // Unused material: both name and unit can be corrected
        $this->actingAs($adminGudang)->patch(route('admin.warehouse.materials.update', $typoMaterial), [
            'name' => 'Daging Patty Sapi',
            'unit' => 'kg',
            'cost_per_unit' => 125000,
            'minimum_stock' => 5,
        ])->assertRedirect(route('admin.warehouse.index'));

        $typoMaterial->refresh();
        $this->assertSame('Daging Patty Sapi', $typoMaterial->name);
        $this->assertSame('kg', $typoMaterial->unit);
        $this->assertSame(125000.0, (float) $typoMaterial->cost_per_unit);
        $this->assertSame(5.0, (float) $typoMaterial->minimum_stock);
        $this->assertDatabaseHas('activity_logs', [
            'shop_id' => $shop->id,
            'user_id' => $adminGudang->id,
            'action' => 'inventory.material_updated',
            'entity_type' => RawMaterial::class,
            'entity_id' => $typoMaterial->id,
        ]);

        // Once stock exists in warehouse, unit change is rejected while name update still works
        $inventory = app(InventoryService::class);
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);
        $inventory->move($typoMaterial, $warehouse, 10, 'in', 'PurchaseOrder', 1, 'Stok Masuk', $adminGudang->id);

        $this->actingAs($adminGudang)->patch(route('admin.warehouse.materials.update', $typoMaterial), [
            'name' => 'Daging Patty Premium',
            'unit' => 'gram',
            'cost_per_unit' => 130000,
            'minimum_stock' => 5,
        ])->assertSessionHasErrors('unit');

        $this->actingAs($adminGudang)->patch(route('admin.warehouse.materials.update', $typoMaterial), [
            'name' => 'Daging Patty Premium',
            'unit' => 'kg',
            'cost_per_unit' => 130000,
            'minimum_stock' => 5,
        ])->assertRedirect(route('admin.warehouse.index'));

        $this->assertSame('Daging Patty Premium', $typoMaterial->fresh()->name);

        // Cross-shop isolation
        $otherShop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $otherUser = User::factory()->create(['shop_id' => $otherShop->id, 'role' => 'owner']);
        $this->actingAs($otherUser)->patch(route('admin.warehouse.materials.update', $typoMaterial), [
            'name' => 'Hijack',
            'unit' => 'kg',
        ])->assertNotFound();
    }

    public function test_warehouse_staff_can_confirm_incoming_kitchen_to_warehouse_transfer(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $adminGudang = User::factory()->create(['shop_id' => $shop->id, 'role' => 'warehouse']);
        $patty = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Patty Jadi',
            'unit' => 'pcs',
            'cost_per_unit' => 5000,
        ]);

        $inventory = app(InventoryService::class);
        $kitchen = $inventory->location($shop->id, InventoryLocation::Kitchen);
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);
        $inventory->move($patty, $kitchen, 25, 'in', 'ProductionWorkOrder', 1, 'Hasil produksi', $adminGudang->id);

        // 1. Kirim via /admin/inventory/locations/transfers (kitchen-warehouse) -> langsung masuk ke Gudang Utama + tercatat di ActivityLog
        $this->actingAs($adminGudang)->post(route('admin.inventory.locations.send'), [
            'raw_material_id' => $patty->id,
            'quantity' => 15,
            'request_id' => (string) Str::uuid(),
            'route' => 'kitchen-warehouse',
        ])->assertRedirect();

        $immediateTransfer = StockTransfer::where('shop_id', $shop->id)->latest('id')->firstOrFail();
        $this->assertSame(10.0, (float) $kitchen->balances()->where('raw_material_id', $patty->id)->value('quantity'));
        $this->assertSame(15.0, (float) $warehouse->balances()->where('raw_material_id', $patty->id)->value('quantity'));
        $this->assertSame(15.0, (float) $immediateTransfer->received_quantity);
        $this->assertDatabaseHas('activity_logs', [
            'shop_id' => $shop->id,
            'user_id' => $adminGudang->id,
            'action' => 'kitchen.returned_to_warehouse',
            'entity_type' => StockTransfer::class,
            'entity_id' => $immediateTransfer->id,
        ]);

        // 2. Simulasi transfer lama yang masih tertunda -> tampil di Stok Gudang Utama & bisa dikonfirmasi Admin Gudang
        $pendingTransfer = StockTransfer::create([
            'shop_id' => $shop->id,
            'request_id' => (string) Str::uuid(),
            'from_location_id' => $kitchen->id,
            'to_location_id' => $warehouse->id,
            'raw_material_id' => $patty->id,
            'sent_quantity' => 10,
            'received_quantity' => 0,
            'sent_by' => $adminGudang->id,
        ]);

        $this->actingAs($adminGudang)->get(route('admin.warehouse.index'))
            ->assertOk()
            ->assertSee('Barang Masuk Menunggu Konfirmasi')
            ->assertSee('Patty Jadi');

        $this->actingAs($adminGudang)->post(route('admin.warehouse.transfers.receive', $pendingTransfer), [
            'quantity' => 10,
        ])->assertRedirect(route('admin.warehouse.index'));

        $this->assertSame(25.0, (float) $warehouse->balances()->where('raw_material_id', $patty->id)->value('quantity'));
        $this->assertSame(10.0, (float) $pendingTransfer->fresh()->received_quantity);
    }
}
