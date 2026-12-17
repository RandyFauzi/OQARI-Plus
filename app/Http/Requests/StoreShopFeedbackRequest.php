<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShopFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'min:2', 'max:120'],
            'sender_phone' => ['nullable', 'string', 'max:30'],
            'branch_id' => ['nullable', 'integer'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sender_name.required' => 'Nama wajib diisi.',
            'sender_name.min' => 'Nama minimal 2 karakter.',
            'message.required' => 'Isi kritik & saran wajib diisi.',
            'message.min' => 'Kritik & saran minimal 3 karakter.',
        ];
    }
}
