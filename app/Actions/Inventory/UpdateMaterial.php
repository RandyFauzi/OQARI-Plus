<?php

namespace App\Actions\Inventory;

use App\Models\ActivityLog;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateMaterial
{
    public function __construct(private InventoryService $inventory) {}

    /** @param array<string, mixed> $data */
    public function execute(User $user, int $materialId, array $data): RawMaterial
    {
        return DB::transaction(function () use ($user, $materialId, $data): RawMaterial {
            $material = RawMaterial::where('shop_id', $user->shop_id)
                ->whereKey($materialId)
                ->lockForUpdate()
                ->firstOrFail();

            $name = trim((string) $data['name']);
            $duplicateExists = RawMaterial::where('shop_id', $user->shop_id)
                ->whereKeyNot($material->id)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'name' => 'Jenis bahan baku dengan nama tersebut sudah ada.',
                ]);
            }

            $nextUnit = strtolower(trim((string) $data['unit']));
            if (strcasecmp(trim((string) $material->unit), $nextUnit) !== 0 && $this->isUnitLocked($material)) {
                throw ValidationException::withMessages([
                    'unit' => 'Satuan tidak dapat diubah karena bahan sudah memiliki stok, resep, atau riwayat mutasi. Buat bahan baru untuk satuan berbeda.',
                ]);
            }

            $previous = $material->only(['name', 'unit', 'cost_per_unit', 'minimum_stock']);

            $material->fill([
                'name' => $name,
                'unit' => $nextUnit,
                'cost_per_unit' => array_key_exists('cost_per_unit', $data) && $data['cost_per_unit'] !== null
                    ? $data['cost_per_unit']
                    : $material->cost_per_unit,
                'minimum_stock' => array_key_exists('minimum_stock', $data) && $data['minimum_stock'] !== null
                    ? $data['minimum_stock']
                    : $material->minimum_stock,
            ]);
            $material->save();

            if ($material->wasChanged('cost_per_unit')) {
                $products = Product::where('shop_id', $user->shop_id)
                    ->whereHas('recipes', fn ($query) => $query->where('raw_material_id', $material->id))
                    ->with('recipes.rawMaterial')
                    ->lockForUpdate()
                    ->get();

                foreach ($products as $product) {
                    $this->inventory->syncProductHpp($product);
                }
            }

            ActivityLog::create([
                'shop_id' => $user->shop_id,
                'user_id' => $user->id,
                'action' => 'inventory.material_updated',
                'entity_type' => RawMaterial::class,
                'entity_id' => $material->id,
                'description' => "Memperbarui data bahan baku {$material->name}",
                'old_values' => $previous,
                'new_values' => $material->only(['name', 'unit', 'cost_per_unit', 'minimum_stock']),
            ]);

            return $material->fresh();
        }, 3);
    }

    public function isUnitLocked(RawMaterial $material): bool
    {
        if ((float) $material->current_stock != 0.0) {
            return true;
        }

        if (InventoryBalance::where('raw_material_id', $material->id)->where('quantity', '!=', 0)->exists()) {
            return true;
        }

        return $material->recipes()->exists() || $material->mutations()->exists();
    }
}
