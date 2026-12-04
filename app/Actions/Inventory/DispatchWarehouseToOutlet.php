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
        return $this->dispatchBetweenLocations(
            $actor,
            $shopId,
            InventoryLocation::Warehouse,
            InventoryLocation::Outlet,
            $branchId,
            $items,
            $requestId,
            $notes,
        );
    }

    /**
     * Dispatch raw materials between Warehouse, Central Kitchen, and Outlet with idempotent locking.
     *
     * @param  array<int, array{raw_material_id: int|string, quantity: float|int|string}>  $items
     * @return array<int, StockTransfer>
     */
    public function dispatchBetweenLocations(
        User $actor,
        int $shopId,
        string $fromCode,
        string $toCode,
        ?int $branchId,
        array $items,
        string $requestId,
        ?string $notes = null,
    ): array {
        $routeKey = $fromCode.'->'.$toCode;
        if (! in_array($routeKey, ['warehouse->outlet', 'warehouse->kitchen', 'kitchen->outlet', 'kitchen->warehouse'], true)) {
            throw ValidationException::withMessages(['direction' => 'Rute pengambilan barang tidak valid.']);
        }

        return DB::transaction(function () use ($actor, $shopId, $fromCode, $toCode, $branchId, $items, $requestId, $notes, $routeKey): array {
            $shop = Shop::whereKey($shopId)->lockForUpdate()->firstOrFail();

            $targetBranch = null;
            if ($toCode === InventoryLocation::Outlet && $shop->branches_enabled) {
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

            $fromLocation = $this->inventory->location($shop->id, $fromCode);
            $toLocation = $this->inventory->location(
                $shop->id,
                $toCode,
                $toCode === InventoryLocation::Outlet ? $targetBranch?->id : null,
            );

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
                    if (
                        (int) $existing->from_location_id !== (int) $fromLocation->id
                        || (int) $existing->to_location_id !== (int) $toLocation->id
                        || (float) $existing->sent_quantity !== $qty
                    ) {
                        throw ValidationException::withMessages(['request_id' => 'Permintaan pengambilan barang ini sudah dipakai untuk data lain.']);
                    }
                    $transfers[] = $existing;

                    continue;
                }

                $available = $this->inventory->quantity($material, $fromLocation);
                if ($available < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$fromLocation->name} tidak cukup untuk {$material->name} (tersedia {$this->formatQty($available)} {$material->unit_label}).",
                    ]);
                }

                $transfer = StockTransfer::create([
                    'shop_id' => $shop->id,
                    'request_id' => $lineRequestId,
                    'from_location_id' => $fromLocation->id,
                    'to_location_id' => $toLocation->id,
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
                    $fromLocation,
                    -$qty,
                    'adjustment',
                    'StockTransfer',
                    $transfer->id,
                    'Pengambilan ke '.$toLocation->name.$suffix,
                    $actor->id,
                );
                $this->inventory->move(
                    $material,
                    $toLocation,
                    $qty,
                    'in',
                    'StockTransfer',
                    $transfer->id,
                    'Barang masuk dari '.$fromLocation->name.$suffix,
                    $actor->id,
                );

                $transfers[] = $transfer;
                $createdCount++;
            }

            if ($createdCount > 0) {
                $actionName = match ($routeKey) {
                    'warehouse->kitchen' => 'warehouse.dispatched_to_kitchen',
                    'kitchen->outlet' => 'kitchen.dispatched_to_outlet',
                    'kitchen->warehouse' => 'kitchen.returned_to_warehouse',
                    default => 'warehouse.dispatched_to_outlet',
                };

                ActivityLog::create([
                    'shop_id' => $shop->id,
                    'user_id' => $actor->id,
                    'action' => $actionName,
                    'entity_type' => StockTransfer::class,
                    'entity_id' => $transfers[0]->id ?? null,
                    'description' => 'Mengeluarkan '.$createdCount.' item dari '.$fromLocation->name.' ke '.$toLocation->name.($cleanNotes ? ' ('.$cleanNotes.')' : ''),
                ]);
            }

            return $transfers;
        }, 3);
    }

    public function reviseTransfer(User $actor, int $shopId, int $transferId, float $newQuantity, string $reason): StockTransfer
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan revisi wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $shopId, $transferId, $newQuantity, $cleanReason): StockTransfer {
            $transfer = StockTransfer::where('shop_id', $shopId)->whereKey($transferId)->lockForUpdate()->firstOrFail();
            if ($transfer->received_at === null) {
                throw ValidationException::withMessages(['quantity' => 'Transfer yang belum selesai diterima tidak dapat direvisi dari menu ini.']);
            }

            $material = RawMaterial::where('shop_id', $shopId)->whereKey($transfer->raw_material_id)->lockForUpdate()->firstOrFail();
            $fromLocation = InventoryLocation::where('shop_id', $shopId)->whereKey($transfer->from_location_id)->firstOrFail();
            $toLocation = InventoryLocation::where('shop_id', $shopId)->whereKey($transfer->to_location_id)->firstOrFail();

            $oldQty = round((float) $transfer->sent_quantity, 6);
            $newQty = round($newQuantity, 6);
            $delta = round($newQty - $oldQty, 6);

            if ($delta === 0.0) {
                return $transfer;
            }

            if ($delta < 0) {
                $returnQty = abs($delta);
                $available = $this->inventory->quantity($material, $toLocation);
                if ($available < $returnQty) {
                    throw ValidationException::withMessages([
                        'quantity' => "Stok di {$toLocation->name} tidak cukup untuk dikembalikan ({$this->formatQty($returnQty)} {$material->unit_label}, tersedia {$this->formatQty($available)} {$material->unit_label}).",
                    ]);
                }

                $this->inventory->move(
                    $material,
                    $toLocation,
                    -$returnQty,
                    'adjustment',
                    'StockTransfer',
                    $transfer->id,
                    "Revisi transfer #{$transfer->id}: kembali ke {$fromLocation->name} · {$cleanReason}",
                    $actor->id,
                );
                $this->inventory->move(
                    $material,
                    $fromLocation,
                    $returnQty,
                    'in',
                    'StockTransfer',
                    $transfer->id,
                    "Revisi transfer #{$transfer->id}: selisih kembali dari {$toLocation->name} · {$cleanReason}",
                    $actor->id,
                );
            } else {
                $available = $this->inventory->quantity($material, $fromLocation);
                if ($available < $delta) {
                    throw ValidationException::withMessages([
                        'quantity' => "Stok di {$fromLocation->name} tidak cukup untuk tambahan revisi ({$this->formatQty($delta)} {$material->unit_label}, tersedia {$this->formatQty($available)} {$material->unit_label}).",
                    ]);
                }

                $this->inventory->move(
                    $material,
                    $fromLocation,
                    -$delta,
                    'adjustment',
                    'StockTransfer',
                    $transfer->id,
                    "Revisi transfer #{$transfer->id}: tambahan ke {$toLocation->name} · {$cleanReason}",
                    $actor->id,
                );
                $this->inventory->move(
                    $material,
                    $toLocation,
                    $delta,
                    'in',
                    'StockTransfer',
                    $transfer->id,
                    "Revisi transfer #{$transfer->id}: tambahan masuk dari {$fromLocation->name} · {$cleanReason}",
                    $actor->id,
                );
            }

            $transfer->update([
                'sent_quantity' => $newQty,
                'received_quantity' => $newQty,
            ]);

            ActivityLog::create([
                'shop_id' => $shopId,
                'user_id' => $actor->id,
                'action' => 'stock_transfer.revised',
                'entity_type' => StockTransfer::class,
                'entity_id' => $transfer->id,
                'description' => "Revisi barang keluar #{$transfer->id} ({$material->name}: {$fromLocation->name} -> {$toLocation->name}) dari {$this->formatQty($oldQty)} {$material->unit_label} menjadi {$this->formatQty($newQty)} {$material->unit_label}. Alasan: {$cleanReason}",
            ]);

            return $transfer->fresh();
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
