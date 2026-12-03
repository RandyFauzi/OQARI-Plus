<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\DispatchWarehouseToOutlet;
use App\Http\Controllers\Controller;
use App\Http\Requests\DispatchWarehouseRequest;
use App\Models\GoodsReceipt;
use App\Models\InventoryLocation;
use App\Models\RawMaterial;
use App\Models\StockTransfer;
use App\Services\InventoryService;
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

        $materials = RawMaterial::where('shop_id', $shop->id)
            ->orderBy('name')
            ->get();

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

        return view('Admin.Warehouse.index', compact(
            'shop',
            'warehouse',
            'materials',
            'warehouseBalances',
            'branches',
            'dispatches',
            'receipts',
        ));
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
}
