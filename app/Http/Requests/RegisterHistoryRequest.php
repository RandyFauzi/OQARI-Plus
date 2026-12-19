<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->shop_id && $this->user()->can('manage-register');
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:BALANCED,SHORT,OVER,UNCOUNTED'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', 'string', 'in:hitung,petty,pendapatan,riwayat'],
            'shift' => ['nullable', 'integer', 'min:1'],
            'branch_id' => ['nullable', 'string', 'max:20'],
        ];
    }
}
