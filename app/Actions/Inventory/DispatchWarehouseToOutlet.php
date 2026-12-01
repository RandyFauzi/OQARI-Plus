<?php

namespace App\Actions\Inventory;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\InventoryLocation;
use App\Models\RawMaterial;
use App\Models\Shop;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchWarehouseToOutlet
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * Dispatch raw materials from Main Warehouse directly into an outlet's inventory.
     *
     * @param  array<int, array{raw_material_id: int|string, quantity: float|int|string}>  $items
     * @return array<int, StockTransfer>
     */
    public function dispatch(User $actor, int $shopId, ?int $branchId, array $items, string $requestId, ?string $notes = null): array
    {
        return DB::transaction(function () use ($actor, $shopId, $branchId, $items, $requestId, $notes): array {
            $shop = Shop::whereKey($shopId)->lockForUpdate()->firstOrFail();

            $targetBranch = null;
            if ($shop->branches_enabled) {
                if ($branchId === null) {
                    throw ValidationException::withMessages(['branch_id' => 'Pilih outlet tujuan pengambilan barang.']);
                }

                $targetBranch = Branch::where('shop_id', $shop->id)
                    ->where('is_active', true)
                    ->whereKey($branchId)
                    ->first();

                if (! $targetBranch) {
                    throw ValidationException::withMessages(['branch_id' => 'Outlet tujuan tidak ditemukan atau tidak aktif.']);
                }
            }

            $warehouse = $this->inventory->location($shop->id, InventoryLocation::Warehouse);
            $outlet = $this->inventory->location($shop->id, InventoryLocation::Outlet, $targetBranch?->id);

            $lines = collect($items)
                ->map(fn (array $item): array => [
                    'raw_material_id' => (int) $item['raw_material_id'],
                    'quantity' => round((float) $item['quantity'], 6),
                ])
                ->sortBy('raw_material_id')
                ->values();

            $materials = RawMaterial::where('shop_id', $shop->id)
                ->whereIn('id', $lines->pluck('raw_material_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($materials->count() !== $lines->count()) {
                throw ValidationException::withMessages(['items' => 'Satu atau lebih bahan baku tidak ditemukan.']);
            }

            $transfers = [];
            $createdCount = 0;
            $cleanNotes = filled($notes) ? trim($notes) : null;

            foreach ($lines as $line) {
                $material = $materials->get($line['raw_material_id']);
                $qty = $line['quantity'];
                $lineRequestId = $this->deterministicLineUuid($requestId, $material->id);

                $existing = StockTransfer::where('shop_id', $shop->id)
                    ->where('request_id', $lineRequestId)
                    ->first();

                if ($existing) {
                    if ((int) $existing->to_location_id !== (int) $outlet->id || (float) $existing->sent_quantity !== $qty) {
                        throw ValidationException::withMessages(['request_id' => 'Permintaan pengambilan barang ini sudah dipakai untuk data lain.']);
                    }
                    $transfers[] = $existing;

                    continue;
                }

                $available = $this->inventory->quantity($material, $warehouse);
                if ($available < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok Gudang Utama tidak cukup untuk {$material->name} (tersedia {$this->formatQty($available)} {$material->unit_label}).",
                    ]);
                }

                $transfer = StockTransfer::create([
                    'shop_id' => $shop->id,
                    'request_id' => $lineRequestId,
                    'from_location_id' => $warehouse->id,
                    'to_location_id' => $outlet->id,
                    'raw_material_id' => $material->id,
                    'sent_quantity' => $qty,
                    'received_quantity' => $qty,
                    'sent_by' => $actor->id,
                    'received_by' => $actor->id,
                    'received_at' => now(),
                ]);

                $suffix = $cleanNotes ? ' · '.$cleanNotes : '';
                $this->inventory->move(
                    $material,
                    $warehouse,
                    -$qty,
                    'adjustment',
                    'StockTransfer',
                    $transfer->id,
                    'Pengambilan outlet ke '.$outlet->name.$suffix,
                    $actor->id,
                );
                $this->inventory->move(
                    $material,
                    $outlet,
                    $qty,
                    'in',
                    'StockTransfer',
                    $transfer->id,
                    'Barang masuk dari '.$warehouse->name.$suffix,
                    $actor->id,
                );

                $transfers[] = $transfer;
                $createdCount++;
            }

            if ($createdCount > 0) {
                ActivityLog::create([
                    'shop_id' => $shop->id,
                    'user_id' => $actor->id,
                    'action' => 'warehouse.dispatched_to_outlet',
                    'entity_type' => StockTransfer::class,
                    'entity_id' => $transfers[0]->id ?? null,
                    'description' => 'Mengeluarkan '.$createdCount.' item dari Gudang Utama ke '.$outlet->name.($cleanNotes ? ' ('.$cleanNotes.')' : ''),
                ]);
            }

            return $transfers;
        }, 3);
    }

    private function deterministicLineUuid(string $requestId, int $materialId): string
    {
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(md5($requestId.':'.$materialId), 4));
    }

    private function formatQty(float $value): string
    {
        return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
    }
}
