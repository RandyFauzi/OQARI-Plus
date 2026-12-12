@extends('SuperAdmin.layouts.app')

@section('title', 'Edit Pengguna - Oqari Super Admin')

@section('content')
<div class="mx-auto max-w-3xl space-y-6" x-data="{ role: @js(old('role', $user->role)) }">
    <!-- Header Navigation -->
    <header class="flex items-center gap-3.5">
        <a href="{{ request('redirect_to', route('superadmin.users.index')) }}"
           aria-label="Kembali"
           class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] border border-[#e9ebf0] bg-white text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
            <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i>
        </a>
        <div>
            <h1 class="text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Edit Pengguna</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">{{ $user->name }} ({{ $user->email ?: ($user->staff_code ? 'ID Staff: ' . $user->staff_code : '-') }})</p>
        </div>
    </header>

    <!-- Edit Form -->
    <div class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <form action="{{ route('superadmin.users.update', $user) }}" method="POST" class="space-y-5 p-6">
            @csrf
            @method('PUT')

            <input type="hidden" name="redirect_to" value="{{ request('redirect_to') }}">

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="user-name" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="user-name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                    >
                </div>

                <div>
                    <label for="user-email" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                        Email <span class="text-red-500" x-show="!['cashier', 'barista', 'kitchen', 'crew'].includes(role)">*</span>
                    </label>
                    <input
                        id="user-email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        :required="!['cashier', 'barista', 'kitchen', 'crew'].includes(role)"
                        class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                    >
                </div>

                <div>
                    <label for="user-password" class="mb-1.5 block text-xs font-semibold text-[#374151]">Password Baru</label>
                    <input
                        id="user-password"
                        type="password"
                        name="password"
                        minlength="8"
                        placeholder="Biarkan kosong jika tidak ingin diubah"
                        class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                    >
                    <p class="mt-1.5 text-xs text-[#7f837e]">Kosongkan jika password tidak ingin diganti.</p>
                </div>

                <div>
                    <label for="user-role" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                        Role <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="user-role"
                        name="role"
                        x-model="role"
                        required
                        class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                    >
                        <option value="superadmin">Super Admin (Platform)</option>
                        <option value="owner">Owner (Pemilik Toko)</option>
                        <option value="manager">Manager</option>
                        <option value="warehouse">Warehouse (Gudang)</option>
                        <option value="central_kitchen">Central Kitchen</option>
                        <option value="admin">Admin (Manajer Toko)</option>
                        <option value="outlet">Outlet (Terminal)</option>
                        <option value="cashier">Cashier / Kasir</option>
                        <option value="barista">Barista</option>
                        <option value="kitchen">Kitchen / Dapur</option>
                        <option value="crew">Crew / Pelayan</option>
                    </select>
                </div>
            </div>

            <div x-show="role !== 'superadmin'" x-cloak>
                <label for="user-shop" class="mb-1.5 block text-xs font-semibold text-[#374151]">Toko Terkait</label>
                <select
                    id="user-shop"
                    name="shop_id"
                    :disabled="role === 'superadmin'"
                    class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                >
                    <option value="">-- Pilih Toko --</option>
                    @foreach($shops as $shopOption)
                        <option value="{{ $shopOption->id }}" @selected(old('shop_id', $user->shop_id) == $shopOption->id)>
                            {{ $shopOption->name }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-[#7f837e]">Penting agar user dapat mengakses dashboard tokonya.</p>
            </div>

            <div x-show="role === 'superadmin'" x-cloak class="flex items-center gap-2.5 rounded-[12px] border border-purple-200 bg-purple-50 px-4 py-3 text-xs font-medium text-purple-800">
                <i class="fas fa-user-shield text-sm text-purple-600" aria-hidden="true"></i>
                <span>Akun Super Admin memiliki akses penuh ke seluruh platform dan tidak terikat ke toko tertentu.</span>
            </div>

            <div class="flex justify-end gap-2.5 border-t border-[#e9ebf0] pt-4">
                <a href="{{ request('redirect_to', route('superadmin.users.index')) }}" class="inline-flex h-10 items-center rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-xs font-semibold text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                    Batal
                </a>
                <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] bg-[#df5826] px-5 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
