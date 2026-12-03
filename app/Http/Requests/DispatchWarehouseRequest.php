<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DispatchWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->shop_id !== null
            && $user->role !== 'superadmin'
            && $user->can('access-warehouse');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'request_id' => ['required', 'uuid'],
            'target_type' => ['nullable', 'in:outlet,kitchen'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:250'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:raw_material_id,quantity'],
            'items.*.raw_material_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0.000001,999999999.999999'],
        ];
    }
}
