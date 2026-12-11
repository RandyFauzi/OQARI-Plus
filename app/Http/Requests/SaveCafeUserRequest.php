<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveCafeUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->shop_id && $this->user()->can('manage-users');
    }

    public function targetUser(): ?User
    {
        $id = $this->route('cafeUser') ?? $this->route('id');

        return $id ? User::where('shop_id', $this->user()->shop_id)->unarchived()->where('role', '!=', 'superadmin')->findOrFail($id) : null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('permission_mode') === 'role') {
            $this->merge(['permissions' => null]);
        } elseif ($this->input('permission_mode') === 'custom' && ! $this->has('permissions')) {
            $this->merge(['permissions' => []]);
        }

        if ($this->boolean('branch_assignment_submitted') && ! $this->has('branch_ids') && $this->user()?->role === 'owner') {
            $this->merge(['branch_ids' => []]);
        }

        if ($this->has('staff_code')) {
            $trimmedCode = strtoupper(trim((string) $this->input('staff_code')));
            $this->merge(['staff_code' => $trimmedCode !== '' ? $trimmedCode : null]);
        }

        if ($this->has('email') && trim((string) $this->input('email')) === '') {
            $this->merge(['email' => null]);
        }

        if ($this->has('crew_pin') && trim((string) $this->input('crew_pin')) === '') {
            $this->merge(['crew_pin' => null]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $target = $this->targetUser();
        $email = Rule::unique('users', 'email');
        $staffCode = Rule::unique('users', 'staff_code')->where(fn ($query) => $query->where('shop_id', $this->user()->shop_id));
        if ($target) {
            $email->ignore($target->id);
            $staffCode->ignore($target->id);
        }
        $roles = $this->user()->role === 'owner' ? array_keys(config('access.roles')) : ['cashier', 'barista', 'kitchen', 'crew'];
        $role = (string) $this->input('role', $target?->role ?? 'crew');
        $isStaffIdRole = User::usesStaffIdAuth($role);

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [$isStaffIdRole ? 'nullable' : 'required', 'email', 'max:255', $email],
            'staff_code' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/', $staffCode],
            'crew_pin' => ['nullable', 'string', 'regex:/^\d{6}$/D'],
            'role' => ['required', Rule::in($roles)], 'is_active' => ['sometimes', 'boolean'],
            'permission_mode' => ['sometimes', 'in:role,custom'],
            'permissions' => ['sometimes', 'nullable', 'array', 'list', 'max:30'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_keys(config('access.permissions')))],
            'branch_ids' => $this->user()->role === 'owner' ? ['sometimes', 'nullable', 'array'] : ['prohibited'],
            'branch_ids.*' => ['integer', Rule::exists('branches', 'id')->where(fn ($query) => $query->where('shop_id', $this->user()->shop_id))],
            'password' => [$isStaffIdRole || $target ? 'nullable' : 'required', 'string', Password::min(12)->mixedCase()->numbers(), 'confirmed', 'max:255'],
            'shop_id' => ['prohibited'], 'account_version' => ['prohibited'], 'email_verified_at' => ['prohibited'],
            'archived_at' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email tidak tersedia. Gunakan email lain.',
            'staff_code.unique' => 'ID Staff sudah digunakan di toko ini.',
            'staff_code.regex' => 'ID Staff hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'crew_pin.regex' => 'PIN Staff harus terdiri dari tepat 6 digit angka.',
            'role.in' => 'Role tersebut tidak dapat Anda berikan.',
            'permissions.*.in' => 'Hak akses tidak dikenali.',
        ];
    }
}
