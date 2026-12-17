<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\ManagePurchasing;
use App\Actions\Inventory\UpdateMaterial;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateRawMaterialRequest;
use App\Models\CashRegisterSession;
use App\Models\InventoryBalance;
use App\Models\PettyPurchase;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $shop = $user->shop;
        $orders = PurchaseOrder::where('shop_id', $shop->id)->with('supplier')->withCount('items')->latest('id')->paginate(20);
        $suppliers = Supplier::where('shop_id', $shop->id)->orderBy('name')->get();
        $materials = ($user->can('manage-purchases') || $user->can('record-inventory-controls'))
            ? RawMaterial::where('shop_id', $shop->id)->withCount(['recipes', 'mutations'])->orderBy('name')->get(['id', 'name', 'unit', 'cost_per_unit', 'current_stock'])
            : collect();
        $nonZeroBalanceIds = $materials->isNotEmpty()
            ? InventoryBalance::whereIn('raw_material_id', $materials->pluck('id'))->where('quantity', '!=', 0)->pluck('raw_material_id')->all()
            : [];
        $unitLockedIds = $materials
            ->filter(fn (RawMaterial $m): bool => (float) $m->current_stock != 0.0
                || in_array($m->id, $nonZeroBalanceIds, true)
                || ($m->recipes_count ?? 0) > 0
                || ($m->mutations_count ?? 0) > 0)
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();

        $pettyPurchases = ($user->can('record-inventory-controls') || $user->can('approve-inventory-controls')) && Schema::hasTable('petty_purchases')
            ? PettyPurchase::where('shop_id', $shop->id)
                ->with(['rawMaterial', 'requester', 'reviewer'])
                ->when($user->cannot('approve-inventory-controls'), fn ($query) => $query->where('created_by', $user->id))
                ->latest('id')
                ->limit(25)
                ->get()
            : collect();

        $sessions = $user->can('record-inventory-controls') && Schema::hasTable('cash_register_sessions')
            ? CashRegisterSession::where('user_id', $user->id)
                ->where('status', 'OPEN')
                ->whereHas('register', fn ($query) => $query->where('shop_id', $shop->id))
                ->with('register')
                ->latest('id')
                ->get()
            : collect();

        return view('Admin.Dashboard.tabs.purchasing', compact('shop', 'orders', 'suppliers', 'materials', 'unitLockedIds', 'pettyPurchases', 'sessions'));
    }

    public function show(Request $request, int $id): View
    {
        $shop = $request->user()->shop;
        $order = PurchaseOrder::where('shop_id', $shop->id)->whereKey($id)
            ->with(['supplier', 'creator', 'approver', 'items.rawMaterial', 'receipts' => fn ($receipts) => $receipts
                ->latest('id')->with(['receiver', 'items.purchaseOrderItem.rawMaterial'])])
            ->firstOrFail();

        return view('Admin.Dashboard.tabs.purchasing', compact('shop', 'order'));
    }

    public function addSupplier(Request $request, ManagePurchasing $purchasing): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:160'],
        ]);
        $purchasing->addSupplier($request->user(), $data['name'], $data['contact'] ?? null);

        return redirect()->route('admin.purchases.index')->with('status', 'Supplier tersimpan.');
    }

    public function storeMaterial(Request $request): JsonResponse
    {
        $shop = $request->user()->shop;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:30'],
            'cost_per_unit' => ['nullable', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
            'minimum_stock' => ['nullable', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
        ]);

        $name = trim($data['name']);
        $exists = RawMaterial::where('shop_id', $shop->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'Jenis bahan baku dengan nama tersebut sudah ada.',
            ]);
        }

        $material = RawMaterial::create([
            'shop_id' => $shop->id,
            'name' => $name,
            'unit' => strtolower(trim($data['unit'])),
            'current_stock' => 0,
            'minimum_stock' => $data['minimum_stock'] ?? 0,
            'cost_per_unit' => $data['cost_per_unit'] ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Jenis bahan {$material->name} berhasil ditambahkan.",
            'material' => [
                'id' => (string) $material->id,
                'name' => $material->name,
                'unit' => strtolower((string) $material->unit),
                'unit_label' => $material->unit_label,
                'cost_per_unit' => (string) $material->cost_per_unit,
                'unit_locked' => false,
            ],
        ], 201);
    }

    public function updateMaterial(UpdateRawMaterialRequest $request, int $id, UpdateMaterial $action): JsonResponse
    {
        $material = $action->execute($request->user(), $id, $request->validated());

        return response()->json([
            'success' => true,
            'message' => "Jenis bahan {$material->name} berhasil diperbarui.",
            'material' => [
                'id' => (string) $material->id,
                'name' => $material->name,
                'unit' => strtolower((string) $material->unit),
                'unit_label' => $material->unit_label,
                'cost_per_unit' => (string) $material->cost_per_unit,
                'unit_locked' => $action->isUnitLocked($material),
            ],
        ]);
    }

    public function destroyMaterial(Request $request, int $id): JsonResponse
    {
        $shopId = $request->user()->shop_id;
        $material = RawMaterial::where('shop_id', $shopId)->findOrFail($id);
        $name = $material->name;
        $material->delete();

        return response()->json([
            'success' => true,
            'message' => "Jenis bahan {$name} berhasil dihapus.",
            'id' => (string) $id,
        ]);
    }

    public function store(Request $request, ManagePurchasing $purchasing): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'request_id' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:250'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:raw_material_id,quantity,unit_cost'],
            'items.*.raw_material_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0.000001,999999999.999999'],
            'items.*.unit_cost' => ['required', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
        ]);
        $order = $purchasing->createOrder($request->user(), $data);

        return redirect()->route('admin.purchases.show', $order)->with('status', 'PO tersimpan.');
    }

    public function approve(Request $request, int $id, ManagePurchasing $purchasing): RedirectResponse
    {
        $purchasing->approve($request->user(), $id);

        return redirect()->route('admin.purchases.show', $id)->with('status', 'PO disetujui.');
    }

    public function receive(Request $request, int $id, ManagePurchasing $purchasing): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'delivery_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:250'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:purchase_order_item_id,accepted_quantity,rejected_quantity,rejection_reason'],
            'items.*.purchase_order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.accepted_quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
            'items.*.rejected_quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
            'items.*.rejection_reason' => ['nullable', 'string', 'max:250'],
        ]);
        $purchasing->receive($request->user(), $id, $data);

        return redirect()->route('admin.purchases.show', $id)->with('status', 'Penerimaan tersimpan.');
    }
}
