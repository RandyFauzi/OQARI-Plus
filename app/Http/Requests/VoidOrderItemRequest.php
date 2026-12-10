<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-orders') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
            'reason_code' => ['required', 'string', 'max:40'],
            'reason_note' => ['nullable', 'string', 'max:500'],
            'stock_disposition' => ['nullable', 'in:none,restock,waste'],
            'supervisor_pin' => ['nullable', 'string', 'min:4', 'max:12'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }
}
