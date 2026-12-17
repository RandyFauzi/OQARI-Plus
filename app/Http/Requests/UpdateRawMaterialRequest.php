<?php

namespace App\Http\Requests;

use App\Models\RawMaterial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRawMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->shop_id) {
            return false;
        }

        return $user->can('access-warehouse') || $user->can('manage-purchases') || $user->can('manage-inventory');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('unit'))) {
            $unit = trim($this->input('unit'));
            $canonical = strtolower($unit);
            $configUnits = config('inventory.units', []);
            if ($this->user()?->shop) {
                $configUnits = array_merge($configUnits, $this->user()->shop->custom_units ?? []);
            }

            if (array_key_exists($canonical, $configUnits)) {
                $this->merge(['unit' => $canonical]);
            } else {
                $resolved = $unit;
                foreach ($configUnits as $key => $label) {
                    if (strtolower((string) $label) === $canonical || str_starts_with($canonical, strtolower((string) $key).' ')) {
                        $resolved = (string) $key;
                        break;
                    }
                }
                $this->merge(['unit' => strtolower($resolved)]);
            }
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $units = array_keys(config('inventory.units', []));
        if ($this->user()?->shop) {
            $customUnits = $this->user()->shop->custom_units ?? [];
            $units = array_merge($units, array_keys($customUnits));
        }

        $materialId = $this->route('id');
        if (is_numeric($materialId) && $this->user()?->shop_id) {
            $existing = RawMaterial::where('shop_id', $this->user()->shop_id)->find((int) $materialId);
            if ($existing) {
                $units[] = strtolower((string) $existing->unit);
            }
        }

        $units = array_values(array_unique(array_map('strtolower', $units)));

        return [
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', Rule::in($units)],
            'cost_per_unit' => ['nullable', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
            'minimum_stock' => ['nullable', 'numeric', 'decimal:0,6', 'between:0,999999999.999999'],
            'shop_id' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama bahan baku wajib diisi.',
            'unit.required' => 'Satuan stok wajib dipilih.',
            'unit.in' => 'Pilih satuan stok yang tersedia.',
        ];
    }
}
