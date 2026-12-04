<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\DispatchWarehouseToOutlet;
use App\Actions\Inventory\ManageProduction;
use App\Http\Controllers\Controller;
use App\Http\Requests\DispatchCentralKitchenRequest;
use App\Models\InventoryLocation;
use App\Models\ProductionRecipe;
use App\Models\ProductionWorkOrder;
use App\Models\RawMaterial;
use App\Models\StockTransfer;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CentralKitchenController extends Controller
{
    public function index(Request $request, InventoryService $inventory): View
    {
        $shop = $request->user()->shop;
        $orders = ProductionWorkOrder::where('shop_id', $shop->id)->with('recipe.outputMaterial')->latest('id')->paginate(20);
        $recipes = ProductionRecipe::where('shop_id', $shop->id)->with(['outputMaterial', 'items.rawMaterial'])
            ->orderBy('output_material_id')->orderByDesc('version')->get();
        $materials = $request->user()->can('manage-production-recipes')
            ? RawMaterial::where('shop_id', $shop->id)->orderBy('name')->get(['id', 'name', 'unit'])
            : collect();

        $allMaterials = RawMaterial::where('shop_id', $shop->id)->orderBy('name')->get(['id', 'name', 'unit', 'current_stock']);
        $warehouse = Schema::hasTable('inventory_locations') ? $inventory->location($shop->id, InventoryLocation::Warehouse) : null;
        $kitchen = Schema::hasTable('inventory_locations') ? $inventory->location($shop->id, InventoryLocation::Kitchen) : null;
        $warehouseBalances = $warehouse ? $warehouse->balances()->pluck('quantity', 'raw_material_id') : collect();
        $kitchenBalances = $kitchen ? $kitchen->balances()->pluck('quantity', 'raw_material_id') : collect();
        $branches = $shop->branches_enabled
            ? $shop->branches()->where('is_active', true)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'address'])
            : collect();
        $producedOutputIds = $this->producedOutputMaterialIds($shop->id);
        $kitchenTransfers = ($kitchen && Schema::hasTable('stock_transfers'))
            ? StockTransfer::where('shop_id', $shop->id)
                ->where(fn ($q) => $q->where('from_location_id', $kitchen->id)->orWhere('to_location_id', $kitchen->id))
                ->with(['rawMaterial', 'fromLocation', 'toLocation', 'sender'])
                ->latest('id')
                ->paginate(15, ['*'], 'transfers_page')
            : collect();

        return view('Admin.Dashboard.tabs.central-kitchen', compact(
            'shop',
            'orders',
            'recipes',
            'materials',
            'allMaterials',
            'kitchen',
            'warehouseBalances',
            'kitchenBalances',
            'branches',
            'producedOutputIds',
            'kitchenTransfers',
        ));
    }

    public function show(Request $request, int $id): View
    {
        $shop = $request->user()->shop;
        $order = ProductionWorkOrder::where('shop_id', $shop->id)->whereKey($id)
            ->with(['recipe.outputMaterial', 'location', 'items.rawMaterial', 'recorder', 'validator'])->firstOrFail();
        $balances = $order->location->balances()->whereIn('raw_material_id', $order->items->pluck('raw_material_id'))
            ->pluck('quantity', 'raw_material_id');

        return view('Admin.Dashboard.tabs.central-kitchen', compact('shop', 'order', 'balances'));
    }

    public function recipe(Request $request, ManageProduction $production): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'output_material_id' => ['nullable', 'integer', 'required_without:new_output_name'],
            'new_output_name' => ['nullable', 'string', 'max:120', 'required_without:output_material_id'],
            'new_output_unit' => ['nullable', 'string', 'max:30', 'required_with:new_output_name'],
            'yield_quantity' => $this->quantityRules(),
            'notes' => ['nullable', 'string', 'max:250'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:raw_material_id,quantity'],
            'items.*.raw_material_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => $this->quantityRules(),
        ]);
        $recipe = $production->createRecipe($request->user(), $data);

        return redirect()->route('admin.production.index')->with('status', 'Resep '.$recipe->outputMaterial->name.' versi '.$recipe->version.' tersimpan.');
    }

    public function workOrder(Request $request, ManageProduction $production): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'production_recipe_id' => ['required', 'integer'],
            'target_quantity' => $this->quantityRules(),
            'notes' => ['nullable', 'string', 'max:250'],
        ]);
        $order = $production->createWorkOrder($request->user(), $data['production_recipe_id'], (float) $data['target_quantity'], $data['request_id'], $data['notes'] ?? null);

        return redirect()->route('admin.production.show', $order)->with('status', 'Surat kerja dibuat.');
    }

    public function result(Request $request, int $id, ManageProduction $production): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'good_quantity' => $this->quantityRules(allowZero: true),
            'waste_quantity' => $this->quantityRules(allowZero: true),
            'waste_reason' => ['nullable', 'string', 'max:250'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:work_order_item_id,actual_quantity'],
            'items.*.work_order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.actual_quantity' => $this->quantityRules(allowZero: true),
        ]);
        $production->recordResult($request->user(), $id, $data);

        return redirect()->route('admin.production.show', $id)->with('status', 'Hasil tersimpan dan menunggu validasi.');
    }

    public function post(Request $request, int $id, ManageProduction $production): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'output_destination' => ['nullable', 'in:kitchen,warehouse'],
        ]);
        $destination = $data['output_destination'] ?? InventoryLocation::Kitchen;
        $production->postResult($request->user(), $id, (int) $data['revision'], $destination);

        $message = $destination === InventoryLocation::Warehouse
            ? 'Hasil produksi dibukukan dan langsung masuk ke Gudang Utama.'
            : 'Hasil produksi dibukukan ke Central Kitchen.';

        return redirect()->route('admin.production.show', $id)->with('status', $message);
    }

    public function dispatch(DispatchCentralKitchenRequest $request, DispatchWarehouseToOutlet $action): RedirectResponse
    {
        $validated = $request->validated();
        $direction = $validated['direction'];

        if ($direction === 'to_warehouse') {
            $producedOutputIds = $this->producedOutputMaterialIds((int) $request->user()->shop_id);

            $requestedIds = collect($validated['items'])->pluck('raw_material_id')->map(fn ($id) => (int) $id);
            if ($requestedIds->diff($producedOutputIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Hanya bahan jadi hasil produksi Central Kitchen yang dapat dikembalikan ke Gudang Utama.',
                ]);
            }
        }

        [$fromCode, $toCode, $branchId] = match ($direction) {
            'from_warehouse' => [InventoryLocation::Warehouse, InventoryLocation::Kitchen, null],
            'to_warehouse' => [InventoryLocation::Kitchen, InventoryLocation::Warehouse, null],
            default => [InventoryLocation::Kitchen, InventoryLocation::Outlet, isset($validated['branch_id']) ? (int) $validated['branch_id'] : null],
        };

        $transfers = $action->dispatchBetweenLocations(
            $request->user(),
            (int) $request->user()->shop_id,
            $fromCode,
            $toCode,
            $branchId,
            $validated['items'],
            $validated['request_id'],
            $validated['notes'] ?? null,
        );

        $count = count($transfers);
        $message = match ($direction) {
            'from_warehouse' => $count.' barang berhasil diambil dari Gudang Utama ke Central Kitchen.',
            'to_warehouse' => $count.' bahan jadi berhasil dikembalikan dari Central Kitchen ke Gudang Utama.',
            default => $count.' barang berhasil dikeluarkan dari Central Kitchen ke stok outlet.',
        };

        return redirect()->route('admin.production.index')->with('status', $message);
    }

    public function revise(Request $request, int $id, DispatchWarehouseToOutlet $action): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
            'reason' => ['required', 'string', 'max:250'],
        ]);

        $transfer = $action->reviseTransfer($request->user(), (int) $request->user()->shop_id, $id, (float) $data['quantity'], $data['reason']);

        return redirect()->route('admin.production.index')
            ->with('status', "Revisi transfer #{$transfer->id} berhasil disimpan dan tercatat di Log Aktivitas.");
    }

    /** @return list<int> */
    private function producedOutputMaterialIds(int $shopId): array
    {
        return ProductionWorkOrder::where('production_work_orders.shop_id', $shopId)
            ->where('production_work_orders.status', ProductionWorkOrder::Posted)
            ->join('production_recipes', 'production_recipes.id', '=', 'production_work_orders.production_recipe_id')
            ->pluck('production_recipes.output_material_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /** @return list<string> */
    private function quantityRules(bool $allowZero = false): array
    {
        return ['required', 'numeric', 'decimal:0,6', 'between:'.($allowZero ? '0' : '0.000001').',999999999.999999'];
    }
}
