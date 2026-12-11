<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->shop_id && $this->user()->role === 'owner';
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')
                    ->where('shop_id', $this->user()?->shop_id)
                    ->where('is_active', true),
            ],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'attendance_require_photo' => ['required', 'boolean'],
            'attendance_require_gps' => ['required', 'boolean'],
            'attendance_strict_location' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'branch_id.exists' => 'Cabang tidak ditemukan atau tidak aktif.',
            'latitude.required_with' => 'Latitude wajib diisi jika longitude diisi.',
            'latitude.between' => 'Koordinat latitude tidak valid (-90 s/d 90).',
            'longitude.required_with' => 'Longitude wajib diisi jika latitude diisi.',
            'longitude.between' => 'Koordinat longitude tidak valid (-180 s/d 180).',
            'attendance_radius_meters.required' => 'Radius absensi wajib ditentukan.',
            'attendance_radius_meters.min' => 'Radius absensi minimal 10 meter.',
            'attendance_radius_meters.max' => 'Radius absensi maksimal 5000 meter.',
        ];
    }
}
