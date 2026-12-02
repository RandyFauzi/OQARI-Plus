<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\InventoryLocation;
use App\Models\RawMaterial;
use App\Models\Shop;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CentralKitchenDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_can_dispatch_to_central_kitchen_and_kitchen_can_dispatch_to_outlet(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $shop->forceFill(['branches_enabled' => true])->save();
        $branch = Branch::create(['shop_id' => $shop->id, 'name' => 'Outlet Utama', 'slug' => 'outlet-utama', 'is_primary' => true, 'is_active' => true]);
        $manager = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $meat = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Daging Sapi Slice',
            'unit' => 'gram',
            'current_stock' => 5000,
            'min_stock' => 500,
            'cost_per_unit' => 150,
        ]);

        $inventory = app(InventoryService::class);
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);
        $kitchen = $inventory->location($shop->id, InventoryLocation::Kitchen);
        $outlet = $inventory->location($shop->id, InventoryLocation::Outlet, $branch->id);

        $inventory->move($meat, $warehouse, 5000, 'in', 'PurchaseOrder', 1, 'PO Awal', $manager->id);

        // 1. Gudang Utama -> Central Kitchen via WarehouseController
        $this->actingAs($manager)->post(route('admin.warehouse.dispatch'), [
            'request_id' => (string) Str::uuid(),
            'target_type' => 'kitchen',
            'notes' => 'Ambil untuk stok daging Central Kitchen',
            'items' => [['raw_material_id' => $meat->id, 'quantity' => 2000]],
        ])->assertRedirect(route('admin.warehouse.index'));

        $this->assertEquals(3000.0, (float) $warehouse->balances()->where('raw_material_id', $meat->id)->value('quantity'));
        $this->assertEquals(2000.0, (float) $kitchen->balances()->where('raw_material_id', $meat->id)->value('quantity'));

        // 2. Central Kitchen -> Outlet via CentralKitchenController (idempotent)
        $kitchenToOutletReq = (string) Str::uuid();
        $payload = [
            'request_id' => $kitchenToOutletReq,
            'direction' => 'to_outlet',
            'branch_id' => $branch->id,
            'notes' => 'Outlet ambil daging shift pagi',
            'items' => [['raw_material_id' => $meat->id, 'quantity' => 750]],
        ];

        $this->actingAs($manager)->post(route('admin.production.dispatch'), $payload)
            ->assertRedirect(route('admin.production.index'));
        $this->actingAs($manager)->post(route('admin.production.dispatch'), $payload)
            ->assertRedirect(route('admin.production.index'));

        $this->assertEquals(1250.0, (float) $kitchen->balances()->where('raw_material_id', $meat->id)->value('quantity'));
        $this->assertEquals(750.0, (float) $outlet->balances()->where('raw_material_id', $meat->id)->value('quantity'));
        $this->assertSame(2, StockTransfer::where('shop_id', $shop->id)->count());

        // 3. Central Kitchen index renders Riwayat Pengambilan and Stok Central Kitchen
        $this->actingAs($manager)->get(route('admin.production.index'))
            ->assertOk()
            ->assertSee('Riwayat Pengambilan')
            ->assertSee('Daging Sapi Slice')
            ->assertSee('Central Kitchen');
    }

    public function test_central_kitchen_can_pull_from_warehouse_and_rejects_insufficient_stock(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'branches_enabled' => false]);
        $manager = User::factory()->create(['shop_id' => $shop->id, 'role' => 'manager']);
        $sauce = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => 'Saus Teriyaki',
            'unit' => 'ml',
            'current_stock' => 1000,
            'min_stock' => 100,
            'cost_per_unit' => 50,
        ]);

        $inventory = app(InventoryService::class);
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);
        $kitchen = $inventory->location($shop->id, InventoryLocation::Kitchen);
        $inventory->move($sauce, $warehouse, 1000, 'in', 'PurchaseOrder', 1, 'PO Awal', $manager->id);

        // Pull 400 ml from Warehouse -> Kitchen
        $this->actingAs($manager)->post(route('admin.production.dispatch'), [
            'request_id' => (string) Str::uuid(),
            'direction' => 'from_warehouse',
            'items' => [['raw_material_id' => $sauce->id, 'quantity' => 400]],
        ])->assertRedirect(route('admin.production.index'));

        $this->assertEquals(600.0, (float) $warehouse->balances()->where('raw_material_id', $sauce->id)->value('quantity'));
        $this->assertEquals(400.0, (float) $kitchen->balances()->where('raw_material_id', $sauce->id)->value('quantity'));

        // Attempt to dispatch 500 ml from Kitchen -> Outlet (only 400 ml available) -> 422
        $this->actingAs($manager)->postJson(route('admin.production.dispatch'), [
            'request_id' => (string) Str::uuid(),
            'direction' => 'to_outlet',
            'items' => [['raw_material_id' => $sauce->id, 'quantity' => 500]],
        ])->assertUnprocessable();

        $this->assertEquals(400.0, (float) $kitchen->balances()->where('raw_material_id', $sauce->id)->value('quantity'));
    }

    public function test_central_kitchen_dispatch_requires_permission_and_tenant_isolation(): void
    {
        $shopA = Shop::factory()->create(['onboarding_status' => 'completed']);
        $shopB = Shop::factory()->create(['onboarding_status' => 'completed']);
        $cashier = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'cashier']);
        $managerA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'manager']);
        $materialB = RawMaterial::create([
            'shop_id' => $shopB->id,
            'name' => 'Gula Aren Shop B',
            'unit' => 'gram',
            'current_stock' => 500,
            'min_stock' => 50,
            'cost_per_unit' => 20,
        ]);

        $payload = [
            'request_id' => (string) Str::uuid(),
            'direction' => 'from_warehouse',
            'items' => [['raw_material_id' => $materialB->id, 'quantity' => 10]],
        ];

        $this->actingAs($cashier)->postJson(route('admin.production.dispatch'), $payload)->assertForbidden();
        $this->actingAs($managerA)->postJson(route('admin.production.dispatch'), $payload)->assertUnprocessable();
        $this->assertDatabaseCount('stock_transfers', 0);
    }
}
