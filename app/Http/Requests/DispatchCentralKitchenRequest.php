<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DispatchCentralKitchenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('dispatch-stock') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'request_id' => ['required', 'uuid'],
            'direction' => ['required', 'in:from_warehouse,to_warehouse,to_outlet'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:250'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:raw_material_id,quantity'],
            'items.*.raw_material_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,6', 'between:0.000001,999999999.999999'],
        ];
    }
}
