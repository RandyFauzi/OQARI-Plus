<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\DispatchWarehouseToOutlet;
use App\Actions\Inventory\TransferStock;
use App\Actions\Inventory\UpdateMaterial;
use App\Http\Controllers\Controller;
use App\Http\Requests\DispatchWarehouseRequest;
use App\Http\Requests\UpdateRawMaterialRequest;
use App\Models\GoodsReceipt;
use App\Models\InventoryBalance;
use App\Models\InventoryLocation;
use App\Models\RawMaterial;
use App\Models\StockTransfer;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request, InventoryService $inventory): View
    {
        $user = $request->user();
        abort_unless($user->shop_id && $user->role !== 'superadmin', 403);
        $shop = $user->shop;
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);

        $materials = $this->prioritizedMaterials($shop->id);
        $nonZeroBalanceIds = InventoryBalance::whereIn('raw_material_id', $materials->pluck('id'))
            ->where('quantity', '!=', 0)
            ->pluck('raw_material_id')
            ->all();
        $unitLockedIds = $materials
            ->filter(fn (RawMaterial $m): bool => (float) $m->current_stock != 0.0
                || in_array($m->id, $nonZeroBalanceIds, true)
                || ($m->recipes_count ?? 0) > 0
                || ($m->mutations_count ?? 0) > 0)
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();

        $warehouseBalances = $warehouse->balances()
            ->pluck('quantity', 'raw_material_id');

        $branches = $shop->branches_enabled
            ? $shop->branches()->where('is_active', true)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'address'])
            : collect();

        $dispatches = StockTransfer::where('shop_id', $shop->id)
            ->where('from_location_id', $warehouse->id)
            ->with(['rawMaterial', 'toLocation', 'sender'])
            ->latest('id')
            ->paginate(15, ['*'], 'dispatches_page');

        $receipts = Schema::hasTable('goods_receipts')
            ? GoodsReceipt::where('inventory_location_id', $warehouse->id)
                ->with(['purchaseOrder.supplier', 'receiver', 'items.purchaseOrderItem.rawMaterial'])
                ->latest('id')
                ->limit(15)
                ->get()
            : collect();

        $pendingIncomingTransfers = Schema::hasTable('stock_transfers')
            ? StockTransfer::where('shop_id', $shop->id)
                ->where('to_location_id', $warehouse->id)
                ->whereColumn('received_quantity', '<', 'sent_quantity')
                ->with(['rawMaterial', 'fromLocation', 'sender'])
                ->latest('id')
                ->get()
            : collect();

        return view('Admin.Warehouse.index', compact(
            'shop',
            'warehouse',
            'materials',
            'warehouseBalances',
            'unitLockedIds',
            'branches',
            'dispatches',
            'receipts',
            'pendingIncomingTransfers',
        ));
    }

    public function outlets(Request $request, InventoryService $inventory): View
    {
        $user = $request->user();
        abort_unless($user->shop_id && $user->role !== 'superadmin', 403);
        $shop = $user->shop;
        $warehouse = $inventory->location($shop->id, InventoryLocation::Warehouse);
        $warehouseBalances = $warehouse->balances()->pluck('quantity', 'raw_material_id');
        $materials = $this->prioritizedMaterials($shop->id);

        $branches = $shop->branches_enabled
            ? $shop->branches()->where('is_active', true)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'address', 'is_primary'])
            : collect();

        $outletTabs = $branches->isNotEmpty()
            ? $branches->map(function ($branch) use ($inventory, $shop, $materials) {
                $location = $inventory->location($shop->id, InventoryLocation::Outlet, $branch->id);
                $balances = $location->balances()->pluck('quantity', 'raw_material_id');

                return [
                    'id' => (string) $branch->id,
                    'name' => $branch->name,
                    'address' => $branch->address ?? '',
                    'is_primary' => (bool) $branch->is_primary,
                    'balances' => $materials->mapWithKeys(fn ($m) => [(string) $m->id => (float) ($balances[$m->id] ?? 0)])->all(),
                ];
            })->values()
            : collect([[
                'id' => 'default',
                'name' => $shop->name.' (Outlet Utama)',
                'address' => '',
                'is_primary' => true,
                'balances' => $materials->mapWithKeys(function ($m) use ($inventory, $shop) {
                    $location = $inventory->location($shop->id, InventoryLocation::Outlet);
                    $qty = $location->balances()->where('raw_material_id', $m->id)->value('quantity') ?? 0;

                    return [(string) $m->id => (float) $qty];
                })->all(),
            ]]);

        return view('Admin.Warehouse.outlets', compact(
            'shop',
            'materials',
            'warehouseBalances',
            'outletTabs',
        ));
    }

    /** @return Collection<int, RawMaterial> */
    private function prioritizedMaterials(int $shopId)
    {
        return RawMaterial::where('shop_id', $shopId)
            ->withCount(['recipes', 'mutations'])
            ->orderBy('name')
            ->get()
            ->sortBy(function (RawMaterial $material): array {
                $name = mb_strtolower($material->name);
                $priority = match (true) {
                    str_contains($name, 'roti') || preg_match('/\bbun\b/i', $name) === 1 => 0,
                    str_contains($name, 'daging') || str_contains($name, 'patty') || str_contains($name, 'beef') => 1,
                    default => 2,
                };

                return [$priority, $name];
            })
            ->values();
    }

    public function dispatch(DispatchWarehouseRequest $request, DispatchWarehouseToOutlet $action): RedirectResponse
    {
        $validated = $request->validated();
        $targetType = $validated['target_type'] ?? 'outlet';
        $toCode = $targetType === 'kitchen'
            ? InventoryLocation::Kitchen
            : InventoryLocation::Outlet;

        $transfers = $action->dispatchBetweenLocations(
            $request->user(),
            (int) $request->user()->shop_id,
            InventoryLocation::Warehouse,
            $toCode,
            $toCode === InventoryLocation::Outlet && isset($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            $validated['items'],
            $validated['request_id'],
            $validated['notes'] ?? null,
        );

        $targetLabel = $toCode === InventoryLocation::Kitchen ? 'Central Kitchen' : 'stok outlet';

        return redirect()
            ->route('admin.warehouse.index')
            ->with('status', count($transfers).' barang berhasil dikeluarkan dari Gudang Utama ke '.$targetLabel.'.');
    }

    public function revise(Request $request, int $id, DispatchWarehouseToOutlet $action): RedirectResponse
    {
        abort_unless($request->user()->can('dispatch-stock'), 403);
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
            'reason' => ['required', 'string', 'max:250'],
        ]);

        $transfer = $action->reviseTransfer($request->user(), (int) $request->user()->shop_id, $id, (float) $data['quantity'], $data['reason']);

        return redirect()->route('admin.warehouse.index')
            ->with('status', "Revisi barang keluar #{$transfer->id} berhasil disimpan dan tercatat di Log Aktivitas.");
    }

    public function receive(Request $request, int $id, TransferStock $transfer): RedirectResponse
    {
        abort_unless($request->user()->can('dispatch-stock') || $request->user()->can('receive-stock'), 403);
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0.000001,999999999.999999'],
        ]);

        $record = $transfer->receive($request->user(), $id, (float) $data['quantity']);

        return redirect()
            ->route('admin.warehouse.index')
            ->with('status', "Barang masuk {$record->rawMaterial?->name} ke Gudang Utama berhasil dikonfirmasi.");
    }

    public function updateMaterial(UpdateRawMaterialRequest $request, int $id, UpdateMaterial $action): RedirectResponse
    {
        $material = $action->execute($request->user(), $id, $request->validated());

        return redirect()
            ->route('admin.warehouse.index')
            ->with('status', "Data bahan {$material->name} berhasil diperbarui.");
    }
}
