<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Setup Bisnis - {{ config('app.name', 'OQARI') }}</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-theme-head :shop="$shop ?? null" />
    <style>
        [x-cloak] { display: none !important; }
        .hide-scroll::-webkit-scrollbar { display: none; }
        .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="min-h-screen bg-[#fbfaf8] font-['DM_Sans',sans-serif] text-[#111827] antialiased" x-data="onboardingApp()">
    <div class="oq-frieze fixed inset-x-0 top-0 z-[200] pointer-events-none" aria-hidden="true"></div>

    {{-- Top Navigation --}}
    <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-[#e9ebf0] bg-white px-4 sm:px-6">
        <div class="flex items-center gap-3">
            <img
                src="{{ asset('logo-oqari.webp') }}"
                alt="Logo OQARI"
                class="h-9 w-9 rounded-lg object-contain"
                onerror="this.src='https://ui-avatars.com/api/?name=O&color=df5826&background=fff6f0'"
            >
            <div>
                <div class="flex items-center gap-1.5">
                    <x-hellenic-emblem class="inline-block h-4 w-4 align-middle" />
                    <span class="text-base font-bold tracking-tight text-[#111827]">OQARI</span>
                    <span class="hidden sm:inline-flex items-center rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2 py-0.5 text-[10px] font-semibold text-[#df5826]">
                        Setup Awal
                    </span>
                </div>
                <p class="hidden text-[11px] text-[#7f837e] sm:block">Konfigurasi toko sebelum mulai berjualan</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button
                type="button"
                @click="completeOnboarding()"
                :disabled="loading"
                class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826] disabled:opacity-50"
            >
                <span>Lewati ke Dashboard</span>
                <i class="fas fa-arrow-right text-[11px]" aria-hidden="true"></i>
            </button>
        </div>
    </header>

    {{-- Main Shell --}}
    <div class="mx-auto flex min-h-[calc(100vh-4rem)] max-w-6xl flex-col md:flex-row">
        {{-- Desktop Step Sidebar --}}
        <aside class="hidden w-72 shrink-0 flex-col border-r border-[#e9ebf0] bg-white p-6 md:flex">
            <div class="mb-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#7f837e]">Panduan Cepat</p>
                <h2 class="mt-1 text-lg font-bold tracking-tight text-[#111827]">Setup Usahamu</h2>
            </div>

            <nav class="relative flex-1 space-y-5" aria-label="Tahapan setup usaha">
                <template x-for="(step, index) in steps" :key="step.id">
                    <div class="relative flex items-start gap-3.5">
                        <div
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold transition-colors"
                            :class="isStepCompleted(index)
                                ? 'border-emerald-500 bg-emerald-50 text-emerald-600'
                                : (currentStepIndex === index
                                    ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826]'
                                    : 'border-[#e9ebf0] bg-white text-[#9ca3af]')"
                        >
                            <i class="fas fa-check text-[10px]" x-show="isStepCompleted(index)" aria-hidden="true"></i>
                            <span x-show="!isStepCompleted(index)" x-text="index + 1"></span>
                        </div>
                        <div class="min-w-0 pt-0.5">
                            <p
                                class="text-sm font-bold leading-snug transition-colors"
                                :class="currentStepIndex >= index ? 'text-[#111827]' : 'text-[#9ca3af]'"
                                x-text="step.title"
                            ></p>
                            <p class="mt-0.5 text-xs text-[#7f837e]" x-text="step.desc"></p>
                        </div>
                    </div>
                </template>
            </nav>

            <div class="mt-6 border-t border-[#e9ebf0] pt-5">
                <div class="flex items-center justify-between text-xs font-semibold text-[#53565a]">
                    <span>Progress Setup</span>
                    <span x-text="Math.round(progressPercent) + '%'"></span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#f4f6f8]">
                    <div class="h-2 rounded-full bg-[#df5826] transition-all duration-300" :style="'width: ' + progressPercent + '%'"></div>
                </div>
            </div>
        </aside>

        {{-- Main Wizard Content --}}
        <main class="flex-1 p-4 sm:p-8">
            {{-- Mobile Progress Card --}}
            <div class="mb-5 rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] md:hidden">
                <div class="mb-2 flex items-center justify-between text-xs font-semibold text-[#53565a]">
                    <span x-text="steps[currentStepIndex].title"></span>
                    <span x-text="Math.round(progressPercent) + '%'"></span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-[#f4f6f8]">
                    <div class="h-2 rounded-full bg-[#df5826] transition-all duration-300" :style="'width: ' + progressPercent + '%'"></div>
                </div>
            </div>

            <div class="mx-auto max-w-2xl pb-12">
                {{-- Alert Error Banner --}}
                <div
                    x-show="errorBanner"
                    x-cloak
                    class="mb-5 flex items-start gap-3 rounded-[14px] border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700"
                    role="alert"
                >
                    <i class="fas fa-circle-exclamation mt-0.5 text-sm" aria-hidden="true"></i>
                    <span class="flex-1" x-text="errorBanner"></span>
                    <button type="button" @click="errorBanner = ''" class="text-red-500 hover:text-red-700" aria-label="Tutup pesan error">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>

                {{-- STEP 1: WELCOME --}}
                <section x-show="currentStepId === 'welcome'" x-transition.opacity.duration.200ms>
                    <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 text-center shadow-[0px_2px_6px_rgba(38,39,35,0.04)] sm:p-10">
                        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl border border-[#ffe0cb] bg-[#fff6f0] text-2xl text-[#df5826]">
                            <i class="fas fa-rocket" aria-hidden="true"></i>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Akun Pemilik Siap
                        </span>
                        <h1 class="mt-4 text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">Selamat Datang di OQARI!</h1>
                        <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-[#53565a]">
                            Mari siapkan profil toko, metode penjualan, menu pertama, dan struk dalam waktu kurang dari 3 menit agar bisnis Anda bisa langsung beroperasi.
                        </p>
                        <div class="mt-8">
                            <button
                                type="button"
                                @click="nextStep()"
                                class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-7 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00] sm:w-auto"
                            >
                                <span>Mulai Setup Sekarang</span>
                                <i class="fas fa-arrow-right text-[11px]" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </section>

                {{-- STEP 2: BUSINESS PROFILE --}}
                <section x-show="currentStepId === 'business_profile'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="mb-5">
                        <h2 class="text-[22px] font-bold tracking-tight text-[#111827]">Profil Usaha Kamu</h2>
                        <p class="mt-1 text-[13px] text-[#7f837e]">Informasi dasar ini akan ditampilkan di struk dan sistem tokomu.</p>
                    </div>

                    <div class="space-y-5 rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] sm:p-7">
                        <div>
                            <label for="shop-name" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                                Nama Usaha <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="shop-name"
                                type="text"
                                x-model="form.name"
                                class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm font-semibold text-[#111827] placeholder:font-normal placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                                placeholder="Contoh: Kopi Nusantara, Warung Mbak Sari..."
                            >
                            <p x-show="errors.name" class="mt-1 text-xs font-semibold text-red-600" x-text="errors.name"></p>
                        </div>

                        <div>
                            <span class="mb-2 block text-xs font-semibold text-[#374151]">
                                Jenis Usaha <span class="text-red-500">*</span>
                            </span>
                            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                <template x-for="type in ['Cafe', 'Restaurant', 'Retail', 'F&B Outlet', 'Warung', 'Lainnya']" :key="type">
                                    <label class="cursor-pointer">
                                        <input type="radio" x-model="form.business_type" :value="type" class="sr-only">
                                        <div
                                            class="rounded-[12px] border px-3 py-2.5 text-center text-xs font-bold transition"
                                            :class="form.business_type === type
                                                ? 'border-[#df5826] bg-[#fff6f0] text-[#c94d00]'
                                                : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-[#d1d5db]'"
                                        >
                                            <span x-text="type"></span>
                                        </div>
                                    </label>
                                </template>
                            </div>
                            <p x-show="errors.business_type" class="mt-1 text-xs font-semibold text-red-600" x-text="errors.business_type"></p>
                        </div>

                        <div>
                            <label for="shop-address" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                                Alamat Usaha <span class="font-normal text-[#7f837e]">(Opsional)</span>
                            </label>
                            <textarea
                                id="shop-address"
                                x-model="form.address"
                                rows="2"
                                class="w-full resize-none rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 py-2.5 text-sm text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                                placeholder="Masukkan alamat lengkap outlet utama..."
                            ></textarea>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button
                            type="button"
                            @click="saveStep('business_profile')"
                            :disabled="loading"
                            class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-6 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50"
                        >
                            <span x-show="!loading">Lanjut <i class="fas fa-chevron-right ml-1 text-[10px]" aria-hidden="true"></i></span>
                            <span x-show="loading"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Menyimpan...</span>
                        </button>
                    </div>
                </section>

                {{-- STEP 3: SALES MODE --}}
                <section x-show="currentStepId === 'sales_mode'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="mb-5">
                        <h2 class="text-[22px] font-bold tracking-tight text-[#111827]">Metode Penjualan</h2>
                        <p class="mt-1 text-[13px] text-[#7f837e]">Pilih bagaimana pelanggan dapat memesan di tokomu (bisa lebih dari satu).</p>
                    </div>

                    <div class="space-y-3">
                        <label
                            class="flex cursor-pointer items-start gap-4 rounded-[16px] border bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] transition"
                            :class="form.sales_modes.includes('DINE_IN') ? 'border-[#df5826] bg-[#fff6f0]/50' : 'border-[#e9ebf0] hover:border-[#d1d5db]'"
                        >
                            <input type="checkbox" value="DINE_IN" x-model="form.sales_modes" class="mt-1 h-4 w-4 rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-utensils text-xs text-[#df5826]" aria-hidden="true"></i>
                                    <h3 class="text-sm font-bold text-[#111827]">Makan di Tempat (Dine-In)</h3>
                                </div>
                                <p class="mt-1 text-xs text-[#7f837e]">Pelanggan makan di meja/lokasi. Fitur manajemen meja & QR meja tersedia.</p>
                            </div>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-4 rounded-[16px] border bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] transition"
                            :class="form.sales_modes.includes('TAKEAWAY') ? 'border-[#df5826] bg-[#fff6f0]/50' : 'border-[#e9ebf0] hover:border-[#d1d5db]'"
                        >
                            <input type="checkbox" value="TAKEAWAY" x-model="form.sales_modes" class="mt-1 h-4 w-4 rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-shopping-bag text-xs text-[#df5826]" aria-hidden="true"></i>
                                    <h3 class="text-sm font-bold text-[#111827]">Bawa Pulang (Takeaway)</h3>
                                </div>
                                <p class="mt-1 text-xs text-[#7f837e]">Pelanggan memesan langsung untuk dibawa pulang tanpa nomor meja.</p>
                            </div>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-4 rounded-[16px] border bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] transition"
                            :class="form.sales_modes.includes('DELIVERY') ? 'border-[#df5826] bg-[#fff6f0]/50' : 'border-[#e9ebf0] hover:border-[#d1d5db]'"
                        >
                            <input type="checkbox" value="DELIVERY" x-model="form.sales_modes" class="mt-1 h-4 w-4 rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-motorcycle text-xs text-[#df5826]" aria-hidden="true"></i>
                                    <h3 class="text-sm font-bold text-[#111827]">Pesan Antar (Delivery)</h3>
                                </div>
                                <p class="mt-1 text-xs text-[#7f837e]">Pemesanan online melalui kurir (Grab/Gojek/Shopee/Kurir Toko).</p>
                            </div>
                        </label>
                    </div>

                    <p x-show="errors.sales_modes" class="mt-3 text-xs font-semibold text-red-600" x-text="errors.sales_modes"></p>

                    <div class="mt-6 flex items-center justify-between gap-3">
                        <button type="button" @click="backStep()" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-xs font-semibold text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                            Kembali
                        </button>
                        <button
                            type="button"
                            @click="saveStep('sales_mode')"
                            :disabled="loading"
                            class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-6 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50"
                        >
                            <span x-show="!loading">Lanjut <i class="fas fa-chevron-right ml-1 text-[10px]" aria-hidden="true"></i></span>
                            <span x-show="loading"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Menyimpan...</span>
                        </button>
                    </div>
                </section>

                {{-- STEP 4: MENU SETUP --}}
                <section x-show="currentStepId === 'menu'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="mb-5">
                        <h2 class="text-[22px] font-bold tracking-tight text-[#111827]">Tambahkan Menu Pertama</h2>
                        <p class="mt-1 text-[13px] text-[#7f837e]">Buat satu produk pertama agar Anda bisa langsung mencoba kasir POS.</p>
                    </div>

                    <template x-if="hasMenu">
                        <div class="mb-5 flex items-start gap-3 rounded-[14px] border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                            <i class="fas fa-circle-check mt-0.5 text-sm text-emerald-600" aria-hidden="true"></i>
                            <div>
                                <p class="text-xs font-bold">Menu sudah tersedia.</p>
                                <p class="mt-0.5 text-xs text-emerald-700">Anda bisa menambah menu lagi atau langsung klik Lanjut.</p>
                            </div>
                        </div>
                    </template>

                    <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] sm:p-7">
                        <div class="space-y-4">
                            <div>
                                <label for="menu-name" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                                    Nama Produk / Menu <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="menu-name"
                                    type="text"
                                    x-model="form.menu_name"
                                    class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm font-semibold text-[#111827] placeholder:font-normal placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                                    placeholder="Cth: Kopi Susu Gula Aren"
                                >
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="menu-category" class="mb-1.5 block text-xs font-semibold text-[#374151]">Kategori</label>
                                    <input
                                        id="menu-category"
                                        type="text"
                                        x-model="form.menu_category"
                                        class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 text-sm text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                                        placeholder="Cth: Minuman"
                                    >
                                </div>
                                <div>
                                    <label for="menu-price" class="mb-1.5 block text-xs font-semibold text-[#374151]">
                                        Harga Jual <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-xs font-bold text-[#7f837e]">Rp</span>
                                        <input
                                            id="menu-price"
                                            type="number"
                                            min="0"
                                            x-model="form.menu_price"
                                            class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white pl-10 pr-3.5 text-sm font-bold text-[#111827] placeholder:font-normal placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                                            placeholder="0"
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <button
                                type="button"
                                @click="saveMenu()"
                                :disabled="menuLoading || !form.menu_name || !form.menu_price"
                                class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-[12px] border border-[#ffe0cb] bg-[#fff6f0] px-4 text-xs font-bold text-[#c94d00] transition hover:bg-[#df5826] hover:text-white disabled:opacity-50"
                            >
                                <span x-show="!menuLoading"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Simpan Menu Pertama</span>
                                <span x-show="menuLoading"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Menyimpan...</span>
                            </button>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between gap-3">
                        <button type="button" @click="backStep()" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-xs font-semibold text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                            Kembali
                        </button>
                        <button
                            type="button"
                            @click="saveStep('menu')"
                            :disabled="loading || (!hasMenu && !form.menu_name)"
                            class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-6 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50"
                        >
                            <span x-show="!hasMenu">Simpan &amp; Lanjut <i class="fas fa-chevron-right ml-1 text-[10px]" aria-hidden="true"></i></span>
                            <span x-show="hasMenu">Lanjut <i class="fas fa-chevron-right ml-1 text-[10px]" aria-hidden="true"></i></span>
                        </button>
                    </div>
                </section>

                {{-- STEP 5: PAYMENT --}}
                <section x-show="currentStepId === 'payment'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="mb-5">
                        <h2 class="text-[22px] font-bold tracking-tight text-[#111827]">Metode Pembayaran</h2>
                        <p class="mt-1 text-[13px] text-[#7f837e]">Pilih metode pembayaran yang diterima di tokomu saat ini.</p>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between rounded-[16px] border border-[#df5826] bg-[#fff6f0]/50 p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
                            <div class="flex items-center gap-3.5">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                    <i class="fas fa-money-bill-wave text-base" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-[#111827]">Uang Tunai (Cash)</h3>
                                    <p class="text-xs text-[#7f837e]">Uang pas, kembalian, dan laci kasir.</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-bold text-white">AKTIF DEFAULT</span>
                        </div>

                        <label
                            class="flex cursor-pointer items-center justify-between rounded-[16px] border bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] transition"
                            :class="form.enable_qris ? 'border-[#df5826] bg-[#fff6f0]/50' : 'border-[#e9ebf0] hover:border-[#d1d5db]'"
                        >
                            <div class="flex items-center gap-3.5">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                    <i class="fas fa-qrcode text-base" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-[#111827]">QRIS / E-Wallet</h3>
                                    <p class="text-xs text-[#7f837e]">GoPay, OVO, DANA, ShopeePay, M-Banking</p>
                                </div>
                            </div>
                            <input type="checkbox" x-model="form.enable_qris" class="h-4 w-4 rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
                        </label>

                        <div class="flex items-start gap-3 rounded-[14px] border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
                            <i class="fas fa-lightbulb mt-0.5 text-amber-600" aria-hidden="true"></i>
                            <p><b>Tips:</b> Anda masih bisa menambahkan EDC BCA, Mandiri, transfer bank, dan pengaturan QRIS dinamis nanti melalui Pengaturan Toko.</p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between gap-3">
                        <button type="button" @click="backStep()" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-xs font-semibold text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                            Kembali
                        </button>
                        <button
                            type="button"
                            @click="saveStep('payment')"
                            :disabled="loading"
                            class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-6 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50"
                        >
                            <span x-show="!loading">Lanjut <i class="fas fa-chevron-right ml-1 text-[10px]" aria-hidden="true"></i></span>
                            <span x-show="loading"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Menyimpan...</span>
                        </button>
                    </div>
                </section>

                {{-- STEP 6: RECEIPT --}}
                <section x-show="currentStepId === 'receipt'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="mb-5">
                        <h2 class="text-[22px] font-bold tracking-tight text-[#111827]">Struk Pelanggan</h2>
                        <p class="mt-1 text-[13px] text-[#7f837e]">Sesuaikan pesan footer pada struk belanja pelangganmu.</p>
                    </div>

                    <div class="flex flex-col gap-6 rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)] sm:p-7 md:flex-row">
                        <div class="flex-1">
                            <label for="shop-slogan" class="mb-1.5 block text-xs font-semibold text-[#374151]">Slogan / Footer Struk</label>
                            <textarea
                                id="shop-slogan"
                                x-model="form.slogan"
                                rows="4"
                                class="w-full resize-none rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 py-2.5 text-sm text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                                placeholder="Contoh: Terima kasih atas kunjungannya! Follow IG kami @tokoku"
                            ></textarea>
                            <p class="mt-2 text-xs text-[#7f837e]">Pesan ini akan dicetak di bagian paling bawah struk.</p>
                        </div>

                        <div class="w-full shrink-0 rounded-[14px] border border-[#e9ebf0] bg-[#fbfaf8] p-5 font-mono text-xs text-[#111827] md:w-64">
                            <div class="text-center text-sm font-bold" x-text="form.name || 'Nama Toko'"></div>
                            <div class="mt-0.5 text-center text-[11px] text-[#7f837e]" x-text="form.address || 'Alamat Toko'"></div>
                            <div class="my-3 border-t border-dashed border-[#d1d5db]"></div>
                            <div class="flex justify-between"><span>1x Kopi Susu</span><span>Rp 18.000</span></div>
                            <div class="my-3 border-t border-dashed border-[#d1d5db]"></div>
                            <div class="flex justify-between font-bold"><span>TOTAL</span><span>Rp 18.000</span></div>
                            <div class="mt-1 flex justify-between text-[11px] text-[#53565a]"><span>Tunai</span><span>Rp 20.000</span></div>
                            <div class="my-3 border-t border-dashed border-[#d1d5db]"></div>
                            <div class="text-center text-[11px] italic text-[#53565a] whitespace-pre-wrap" x-text="form.slogan || 'Slogan toko...'"></div>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between gap-3">
                        <button type="button" @click="backStep()" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-xs font-semibold text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                            Kembali
                        </button>
                        <button
                            type="button"
                            @click="saveStep('receipt')"
                            :disabled="loading"
                            class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-6 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50"
                        >
                            <span x-show="!loading">Selesai <i class="fas fa-check ml-1 text-[10px]" aria-hidden="true"></i></span>
                            <span x-show="loading"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Menyimpan...</span>
                        </button>
                    </div>
                </section>

                {{-- STEP 7: READY --}}
                <section x-show="currentStepId === 'ready'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 text-center shadow-[0px_2px_6px_rgba(38,39,35,0.04)] sm:p-10">
                        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-600 text-2xl text-white shadow-xs">
                            <i class="fas fa-check-double" aria-hidden="true"></i>
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">Usaha Kamu Siap Berjualan!</h1>
                        <p class="mx-auto mt-2 max-w-md text-sm text-[#53565a]">
                            Konfigurasi dasar sudah selesai. Kamu siap membuka dashboard dan melayani pelanggan pertamamu.
                        </p>

                        <div class="mx-auto my-7 max-w-sm space-y-2.5 rounded-[14px] border border-[#e9ebf0] bg-[#fbfaf8] p-5 text-left">
                            <div class="flex items-center gap-2.5 text-xs font-bold text-emerald-700">
                                <i class="fas fa-check-circle" aria-hidden="true"></i> Profil Usaha &amp; Tipe Jualan
                            </div>
                            <div class="flex items-center gap-2.5 text-xs font-bold text-emerald-700">
                                <i class="fas fa-check-circle" aria-hidden="true"></i> Menu Pertama &amp; Katalog
                            </div>
                            <div class="flex items-center gap-2.5 text-xs font-bold text-emerald-700">
                                <i class="fas fa-check-circle" aria-hidden="true"></i> Pembayaran &amp; Struk Pelanggan
                            </div>
                            <div class="border-t border-[#e9ebf0] pt-2 text-[11px] font-medium text-[#7f837e]">
                                Tambah karyawan, meja QR, dan stok bahan dapat diatur kapan saja di Dashboard.
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="completeOnboarding()"
                            :disabled="loading"
                            class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-8 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50 sm:w-auto"
                        >
                            <span>Masuk ke Dashboard</span>
                            <i class="fas fa-arrow-right text-[11px]" aria-hidden="true"></i>
                        </button>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script>
        function onboardingApp() {
            return {
                shop: @js($shop),
                hasMenu: {{ $hasMenu ? 'true' : 'false' }},
                hasPaymentMethod: {{ $hasPaymentMethod ? 'true' : 'false' }},
                loading: false,
                menuLoading: false,
                errorBanner: '',

                steps: [
                    { id: 'welcome', title: 'Selamat Datang', desc: 'Mulai perjalananmu' },
                    { id: 'business_profile', title: 'Profil Bisnis', desc: 'Nama & tipe usaha' },
                    { id: 'sales_mode', title: 'Tipe Jualan', desc: 'Dine In, Takeaway...' },
                    { id: 'menu', title: 'Menu Pertama', desc: 'Katalog produk' },
                    { id: 'payment', title: 'Pembayaran', desc: 'Metode terima uang' },
                    { id: 'receipt', title: 'Struk', desc: 'Pengaturan cetak' },
                    { id: 'ready', title: 'Ready to Sell', desc: 'Siap berjualan!' }
                ],

                currentStepId: @js($shop->onboarding_step ?? 'welcome'),

                form: {
                    name: @js($shop->name ?? ''),
                    business_type: @js($shop->business_type ?? ''),
                    address: @js($shop->address ?? ''),
                    sales_modes: @js(! empty($shop->sales_modes) ? $shop->sales_modes : ['TAKEAWAY', 'DINE_IN']),
                    menu_name: '',
                    menu_category: 'Makanan Utama',
                    menu_price: '',
                    enable_qris: false,
                    slogan: @js($shop->slogan ?? 'Terima kasih atas kunjungannya!')
                },

                errors: {},

                get currentStepIndex() {
                    const idx = this.steps.findIndex(s => s.id === this.currentStepId);
                    return Math.max(0, idx);
                },

                get progressPercent() {
                    return (this.currentStepIndex / (this.steps.length - 1)) * 100;
                },

                isStepCompleted(index) {
                    return index < this.currentStepIndex;
                },

                nextStep() {
                    if (this.currentStepIndex < this.steps.length - 1) {
                        this.currentStepId = this.steps[this.currentStepIndex + 1].id;
                    }
                },

                backStep() {
                    if (this.currentStepIndex > 1) {
                        this.currentStepId = this.steps[this.currentStepIndex - 1].id;
                    }
                },

                stepPayload(stepId) {
                    if (stepId === 'business_profile') {
                        return {
                            name: this.form.name,
                            business_type: this.form.business_type,
                            address: this.form.address,
                        };
                    }
                    if (stepId === 'sales_mode') {
                        return { sales_modes: this.form.sales_modes };
                    }
                    if (stepId === 'payment') {
                        return { enable_qris: Boolean(this.form.enable_qris) };
                    }
                    if (stepId === 'receipt') {
                        return { slogan: this.form.slogan };
                    }

                    return {};
                },

                async saveStep(stepId) {
                    this.errors = {};
                    this.errorBanner = '';

                    if (stepId === 'business_profile') {
                        if (!this.form.name.trim()) this.errors.name = 'Nama usaha wajib diisi';
                        if (!this.form.business_type) this.errors.business_type = 'Pilih jenis usaha';
                        if (Object.keys(this.errors).length > 0) return;
                    }

                    if (stepId === 'sales_mode' && this.form.sales_modes.length === 0) {
                        this.errors.sales_modes = 'Pilih minimal satu tipe penjualan';
                        return;
                    }

                    if (stepId === 'menu' && !this.hasMenu && this.form.menu_name.trim()) {
                        await this.saveMenu();
                        if (!this.hasMenu) return;
                    }

                    this.loading = true;
                    try {
                        const res = await window.oqariFetch('/admin/onboarding/step', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                step: stepId,
                                data: this.stepPayload(stepId),
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.currentStepId = data.next_step;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        } else {
                            this.errorBanner = data.message || 'Terjadi kesalahan saat menyimpan data.';
                        }
                    } catch (e) {
                        console.error(e);
                        this.errorBanner = 'Koneksi terputus. Silakan coba lagi.';
                    } finally {
                        this.loading = false;
                    }
                },

                async saveMenu() {
                    this.menuLoading = true;
                    this.errorBanner = '';
                    try {
                        const res = await window.oqariFetch('/admin/api/menu', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                name: this.form.menu_name,
                                categoryId: this.form.menu_category,
                                price: this.form.menu_price,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.hasMenu = true;
                            this.form.menu_name = '';
                            this.form.menu_price = '';
                        } else {
                            this.errorBanner = data.message || 'Gagal menyimpan menu.';
                        }
                    } catch (e) {
                        console.error(e);
                        this.errorBanner = 'Terjadi kesalahan jaringan saat menyimpan menu.';
                    } finally {
                        this.menuLoading = false;
                    }
                },

                async completeOnboarding() {
                    this.loading = true;
                    this.errorBanner = '';
                    try {
                        const res = await window.oqariFetch('/admin/onboarding/complete', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({})
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            window.location.href = window.oqariBranchUrl('/admin/dashboard');
                        } else {
                            this.errorBanner = data.message || 'Gagal menyelesaikan onboarding.';
                        }
                    } catch (e) {
                        console.error(e);
                        this.errorBanner = 'Koneksi terputus. Silakan coba lagi.';
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
</body>
</html>
