<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HoldPosOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-pos') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.modifiers' => ['nullable', 'array', 'max:20'],
            'items.*.modifiers.*' => ['integer'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'items.*.serving_type' => ['nullable', 'string', 'in:DINE_IN,TAKEAWAY,DELIVERY,dine_in,takeaway,delivery'],
            'table' => ['nullable', 'string', 'max:50'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'fulfillment_type' => ['nullable', 'in:DINE_IN,TAKEAWAY,DELIVERY'],
            'order_channel' => ['nullable', 'string', 'in:DINE_IN,TAKEAWAY,GOJEK,SHOPEE,GRAB'],
            'merchant_order_code' => ['nullable', 'string', 'max:64'],
            'recalled_order_id' => ['nullable', 'integer'],
            'append_batch' => ['nullable', 'boolean'],
            'batch_request_id' => ['nullable', 'uuid'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'discount_type' => ['nullable', 'string', 'in:percentage,fixed'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.*.notes.max' => 'Catatan produk maksimal 255 karakter.',
            'items.*.notes.string' => 'Catatan produk harus berupa teks.',
            'items.*.serving_type.in' => 'Tipe penyajian item tidak valid.',
        ];
    }
}
