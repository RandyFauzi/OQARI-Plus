@extends('SuperAdmin.layouts.app')

@section('title', 'Edit Toko - Oqari Super Admin')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <!-- Header Navigation -->
    <header class="flex items-center gap-3.5">
        <a href="{{ route('superadmin.shops.show', $shop) }}"
           aria-label="Kembali ke detail toko"
           class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] border border-[#e9ebf0] bg-white text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
            <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i>
        </a>
        <div>
            <h1 class="text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Edit Profil Toko</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">{{ $shop->name }}</p>
        </div>
    </header>

    <!-- Edit Form -->
    <div class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <form action="{{ route('superadmin.shops.update', $shop) }}" method="POST" class="space-y-5 p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="shop-name" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                    Nama Toko <span class="text-red-500">*</span>
                </label>
                <input
                    id="shop-name"
                    type="text"
                    name="name"
                    value="{{ old('name', $shop->name) }}"
                    required
                    class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm font-medium text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                >
            </div>

            <div>
                <label for="shop-slug" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                    Slug URL <span class="text-red-500">*</span>
                </label>
                <div class="flex">
                    <span class="inline-flex items-center rounded-l-[12px] border border-r-0 border-[#e9ebf0] bg-[#fbfaf8] px-3.5 text-xs font-medium text-[#7f837e]">
                        appku.site/
                    </span>
                    <input
                        id="shop-slug"
                        type="text"
                        name="slug"
                        value="{{ old('slug', $shop->slug) }}"
                        required
                        class="h-11 flex-1 rounded-r-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm font-medium text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                    >
                </div>
                <p class="mt-1.5 text-xs text-[#7f837e]">Gunakan huruf kecil, angka, dan strip (-). Contoh: mada-coffee</p>
            </div>

            <div>
                <label for="shop-whatsapp" class="mb-1.5 block text-xs font-semibold text-[#374151]">Nomor WhatsApp</label>
                <input
                    id="shop-whatsapp"
                    type="text"
                    name="whatsapp_number"
                    value="{{ old('whatsapp_number', $shop->whatsapp_number) }}"
                    class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                >
            </div>

            <div>
                <label for="shop-slogan" class="mb-1.5 block text-xs font-semibold text-[#374151]">Slogan</label>
                <input
                    id="shop-slogan"
                    type="text"
                    name="slogan"
                    value="{{ old('slogan', $shop->slogan) }}"
                    class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                >
            </div>

            <div class="flex justify-end gap-2.5 border-t border-[#e9ebf0] pt-4">
                <a href="{{ route('superadmin.shops.show', $shop) }}" class="inline-flex h-10 items-center rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-xs font-semibold text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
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
