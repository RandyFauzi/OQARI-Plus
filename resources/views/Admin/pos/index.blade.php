<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kasir — {{ $shop->name }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        window.OQARI_REALTIME = {
            branchId: @js(app(\App\Services\BranchContext::class)->id()),
            shopId: @json(auth()->check() ? auth()->user()->shop_id : null),
            branchesEnabled: @js((bool) (auth()->user()?->shop?->branches_enabled))
        };
    </script>
    @php
        $pwaBranch = app(\App\Services\BranchContext::class)->branch();
        $pwaIconUrl = ($shop ?? null)?->logo_url ?: asset('logo-oqari.webp');
    @endphp
    <link rel="manifest" href="{{ route('pwa.manifest', $pwaBranch ? ['branch' => $pwaBranch->slug] : [], false) }}">
    <link rel="apple-touch-icon" href="{{ $pwaIconUrl }}">
    <meta name="theme-color" content="{{ ($shop ?? null)?->primary_color ?: '#df5826' }}">
    @vite(['resources/css/app.css', 'resources/js/admin/pos-offline.js', 'resources/js/admin/escpos-printer.js', 'resources/js/admin/pos-app.js', 'resources/js/app.js'])
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        .hide-scroll::-webkit-scrollbar { display: none; }
        .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }
        .product-card:active { transform: scale(0.98); }
        .product-card { transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease; }
        .sparta-pos { font-family: 'DM Sans', sans-serif; }
    </style>
    <x-theme-head :shop="$shop ?? null" />
</head>
<body class="sparta-pos bg-white text-[#1e211f] min-h-screen w-full antialiased" x-data="posApp(@js($customerScreen))" @keydown.window="handleKey($event)" @refresh-live-orders.window="fetchIncoming()" @order-detail-updated.window="fetchIncoming(); if (canManagePayments) fetchStaticQrisOrders()">
<x-pos-order-detail />
<div class="cafe-page-shell"><x-cafe-sidebar /><div class="cafe-page-content flex flex-col min-h-screen bg-white">

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- SHIFT GATE — Blur overlay if no active session             --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@if($requiresShiftGate ?? (! $activeSession && auth()->user()?->role !== 'owner'))
<div class="fixed inset-0 z-50 bg-[#1e211f]/75 backdrop-blur-sm flex items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="open-shift-title">
    <div class="bg-white border border-[#e6e5e0] rounded-[20px] shadow-2xl p-7 w-full max-w-sm text-center">
        <div class="w-14 h-14 bg-[#fff6f0] border border-[#f5d5c6] rounded-[14px] flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-cash-register text-xl text-[#df5826]"></i>
        </div>
        <h2 id="open-shift-title" class="text-[20px] font-bold text-[#1e211f] mb-1">Petty Cash Harian</h2>
        <p class="text-[#8b8e93] text-[12px] mb-5">Isi modal kas kecil (Petty Cash) cukup 1x sehari untuk kembalian &amp; pembelian kecil. Terpisah dari uang masuk penjualan.</p>
        <form action="{{ route('shift.open') }}" method="POST" x-data="{
            rawCash: 100000,
            formattedCash: '100.000',
            formatOpenCash(e) {
                const oldVal = e.target.value;
                const oldCursor = e.target.selectionStart || 0;
                const digitsBefore = oldVal.slice(0, oldCursor).replace(/\D/g, '').length;
                const clean = oldVal.replace(/\D/g, '');
                this.rawCash = clean ? parseInt(clean, 10) : 0;
                this.formattedCash = this.rawCash ? Number(this.rawCash).toLocaleString('id-ID') : '';
                e.target.value = this.formattedCash;
                let newCursor = 0, count = 0;
                for (let i = 0; i < this.formattedCash.length; i++) {
                    if (/\d/.test(this.formattedCash[i])) count++;
                    if (count === digitsBefore) { newCursor = i + 1; break; }
                }
                if (count < digitsBefore) newCursor = this.formattedCash.length;
                e.target.setSelectionRange(newCursor, newCursor);
            }
        }">
            @csrf
            <input type="hidden" name="opening_cash" :value="rawCash">
            @if($shop->branches_enabled && $registers->count() > 1)
                <label class="mb-4 grid gap-1 text-left text-[12px] font-semibold">Terminal kasir
                    <select name="register_id" required class="rounded-lg border-[#d8dce2] text-sm">
                        @foreach($registers as $register)
                            <option value="{{ $register->id }}">{{ $register->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @error('register_id')
                <div role="alert" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 space-y-1">
                    <p>{{ $message }}</p>
                    <a href="{{ route('admin.register.index') }}" class="inline-block font-semibold text-[#df5826] underline">
                        {{ auth()->user()->role === 'owner' ? 'Periksa shift di Hitung Uang Kas' : 'Buka Hitung Uang Kas' }} &rarr;
                    </a>
                    @unless(in_array(auth()->user()->role, ['owner', 'outlet'], true))
                        <p class="text-gray-700">Pemegang shift, akun outlet, atau owner bisa menutupnya.</p>
                    @endunless
                </div>
            @enderror
            <div class="relative mb-4">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#8b8e93] font-semibold text-sm">Rp</span>
                <input type="text" inputmode="numeric" placeholder="0" :value="formattedCash"
                    @input="formatOpenCash($event)"
                    class="w-full pl-10 pr-4 py-3 rounded-[10px] border border-[#d8dce2] bg-[#f8f9fa] focus:border-[#df5826] focus:bg-white outline-none text-[16px] font-bold text-[#111827] text-right transition" required>
            </div>
            <button type="submit" class="w-full py-3 px-4 rounded-[10px] bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] text-white font-semibold text-[13px] shadow-sm hover:opacity-95 transition">
                Simpan Petty Cash &amp; Mulai Kasir
            </button>
        </form>
        <a href="{{ route(auth()->user()->role === 'outlet' ? 'admin.outlet.dashboard' : 'admin.register.index') }}"
            class="mt-3 inline-flex rounded-lg px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100">
            {{ auth()->user()->role === 'outlet' ? 'Kembali ke Dashboard Outlet' : 'Buka Hitung Uang Kas' }}
        </a>
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- TOP HEADER (Figma 45:12178)                                 --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<header class="h-[52px] bg-white border-b border-[#e6e5e0] px-3 sm:px-4 lg:px-[26px] flex items-center justify-between gap-2 shrink-0 sticky top-0 z-20">
    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <button type="button" @click="$dispatch('toggle-mobile-nav')" aria-label="Buka menu navigasi" aria-controls="app-sidebar"
            class="w-9 h-9 shrink-0 rounded-lg bg-gray-100 flex items-center justify-center text-[#1e211f] hover:bg-gray-200 transition-colors md:hidden">
            <i class="fas fa-bars text-base"></i>
        </button>
        <span class="text-[13px] font-semibold text-[#1e211f] truncate">Kasir</span>
        @if($activeSession)
        <span class="hidden lg:inline-flex shrink-0 whitespace-nowrap items-center gap-1.5 px-2 py-0.5 rounded-full bg-[#eaf7ef] text-[#289e5c] text-[10.5px] font-semibold">
            <span class="w-1.5 h-1.5 rounded-full bg-[#289e5c]"></span> Shift Aktif
        </span>
        @endif
    </div>

    <div class="flex min-w-0 items-center gap-1.5 sm:gap-2">
        {{-- Top Search Box --}}
        <div class="hidden md:flex items-center justify-between bg-[#f8f9fa] border border-[#e6e5e0] h-[34px] w-36 lg:w-48 xl:w-[220px] min-w-0 px-2.5 rounded-[9px]">
            <div class="flex items-center gap-[7px] flex-1 min-w-0">
                <img src="{{ asset('images/sparta/search-icon.svg') }}" alt="" class="w-[14px] h-[14px] shrink-0">
                <input type="text" x-model="search" placeholder="Cari menu atau pesanan…"
                    class="bg-transparent border-none outline-none text-[11.5px] text-[#1e211f] placeholder-[#8b8e93] w-full min-w-0 p-0 focus:ring-0">
            </div>
            <span class="hidden xl:inline-block bg-white border border-[#e6e5e0] rounded-[4px] px-[5px] py-[1px] text-[10px] font-medium text-[#8b8e93] shrink-0">⌘K</span>
        </div>

        {{-- Topbar Datetime (Standardized Sparta Component) --}}
        <x-topbar-datetime />

        {{-- Online / Offline Status Pill --}}
        <div :class="isOnline ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-300 text-amber-800 animate-pulse'"
             class="h-[34px] px-2.5 rounded-[9px] border text-[11px] font-bold inline-flex items-center gap-1.5 shrink-0"
             :title="isOnline ? 'Koneksi internet aktif' : 'Mode Offline — transaksi disimpan lokal dan akan sinkron otomatis saat online'">
            <span class="w-2 h-2 rounded-full" :class="isOnline ? 'bg-emerald-500' : 'bg-amber-500'"></span>
            <span class="hidden md:inline" x-text="isOnline ? 'Online' : 'Offline'"></span>
        </div>

        {{-- Direct Thermal Printer Settings Button --}}
        <button type="button"
                @click="printerModal.show = true; printerModal.error = ''"
                :class="printerStatus.connected ? 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' : 'bg-white border-[#e6e5e0] text-[#1e211f] hover:border-[#df5826]'"
                class="h-[34px] px-2.5 rounded-[9px] border text-[11px] font-semibold inline-flex items-center gap-1.5 transition shrink-0 cursor-pointer"
                :title="printerStatus.connected ? ('Printer terhubung: ' + printerStatus.deviceName) : 'Pengaturan Direct Thermal Printer (Bluetooth/USB)'">
            <i class="fas fa-print text-[11px]" :class="printerStatus.connected ? 'text-emerald-600' : 'text-[#df5826]'"></i>
            <span class="hidden lg:inline" x-text="printerStatus.connected ? (printerStatus.deviceName || 'Printer Aktif') : 'Printer'"></span>
            <span class="w-1.5 h-1.5 rounded-full" :class="printerStatus.connected ? 'bg-emerald-500' : 'bg-gray-300'"></span>
        </button>

        {{-- Offline Queue Badge --}}
        <button type="button"
                x-show="offlineQueue.length > 0 || offlineNeedsReauth"
                x-cloak
                @click="offlineQueueModal.show = true"
                :class="offlineNeedsReauth ? 'bg-red-50 border-red-300 text-red-700 hover:bg-red-100' : 'bg-amber-50 border-amber-300 text-amber-800 hover:bg-amber-100'"
                class="h-[34px] px-2.5 rounded-[9px] border text-[11px] font-bold inline-flex items-center gap-1.5 transition shrink-0 cursor-pointer">
            <i class="fas" :class="offlineSyncing ? 'fa-spinner fa-spin' : (offlineNeedsReauth ? 'fa-lock' : 'fa-cloud-upload-alt')"></i>
            <span class="hidden sm:inline" x-text="offlineNeedsReauth ? 'Login Ulang' : 'Antrean'"></span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/90 text-[#1e211f]" x-text="offlineQueue.length"></span>
        </button>

        {{-- Minimized Cart Shortcut (Desktop & Tablet) --}}
        <button type="button" x-show="isCartMinimized" x-cloak @click="isCartMinimized = false"
                class="hidden lg:inline-flex items-center gap-1.5 h-[34px] px-2.5 rounded-[9px] bg-[#fff6f0] border border-[#df5826] text-[#df5826] text-[11px] font-bold shadow-xs hover:bg-[#ffece0] transition cursor-pointer">
            <i class="fas fa-shopping-bag text-xs"></i>
            <span>Pesanan</span>
            <span class="bg-[#df5826] text-white text-[10px] px-1.5 py-0.2 rounded-full font-bold" x-text="cart.reduce((s,i)=>s+i.qty,0)"></span>
        </button>

        @if($activeSession)
        <div class="inline-flex h-[34px] shrink-0 divide-x divide-[#e6e5e0] rounded-[9px] border border-[#e6e5e0] bg-white text-[11px] font-semibold">
            <button type="button" @click="openCustomerDisplay('display')" aria-label="Buka Layar Pelanggan" title="Layar Pelanggan"
                    class="inline-flex items-center gap-1.5 rounded-l-[8px] px-2 text-[#1e211f] transition hover:bg-[#fff6f0] hover:text-[#df5826]">
                <i class="fas fa-desktop" aria-hidden="true"></i>
                <span class="hidden xl:inline">Layar Pelanggan</span>
            </button>
            <button type="button" @click="openCustomerDisplay('kiosk')" aria-label="Buka Mode Touch" title="Mode Touch"
                    class="inline-flex items-center gap-1.5 rounded-r-[8px] px-2 text-[#df5826] transition hover:bg-[#fff6f0]">
                <i class="fas fa-hand-pointer" aria-hidden="true"></i>
                <span class="hidden sm:inline">Touch</span>
            </button>
        </div>
        <a href="{{ route('admin.register.index') }}"
           @click="if (offlineQueue.length > 0 && !confirm('Masih ada ' + offlineQueue.length + ' transaksi offline yang belum tersinkronisasi ke server. Yakin ingin membuka halaman Tutup Shift?')) { $event.preventDefault(); }"
           class="h-[34px] px-2.5 sm:px-[10px] rounded-[9px] bg-white border border-[#e6e5e0] hover:border-[#df5826] text-[11px] font-semibold text-[#1e211f] inline-flex items-center gap-1.5 transition shrink-0">
            <i class="fas fa-cash-register text-[#df5826] sm:hidden" aria-hidden="true"></i>
            <span class="hidden sm:inline">Kas &amp; Tutup Shift</span>
            <span class="sm:hidden">Shift</span>
        </a>
        @endif
    </div>
</header>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- MAIN WORKSPACE (Figma 45:12192)                             --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div class="flex-1 p-3 sm:p-4 lg:p-[20px] xl:p-[24px] flex flex-col lg:flex-row items-start gap-4 lg:gap-[18px] pb-24 lg:pb-[24px]">

    {{-- LEFT COLUMN: Compact Antrean (max 3) + Menu Catalog (Figma 256:46) --}}
    <div class="flex-1 w-full min-w-0 flex flex-col gap-[16px]">

        {{-- 1. COMPACT ANTREAN STRIP (Max 3 latest orders: QRIS, Merchant, Active) --}}
        <section class="bg-white border border-[#e6e5e0] rounded-[16px] p-3.5 sm:p-4 flex flex-col gap-3 shadow-2xs">
            <div class="flex items-center justify-between">
                <h2 class="text-[15px] font-bold text-[#111827] flex items-center gap-1.5 leading-tight">
                    <span>Antrean</span>
                    <span class="font-normal text-[#71717a]">(<span x-text="queueOrders.length">0</span>)</span>
                </h2>
                <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1 text-[12px] font-semibold text-[#df5826] hover:text-[#b84218] transition">
                    <span>Semua Pesanan</span>
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </a>
            </div>

            <div x-show="visibleQueueOrders.length === 0" x-cloak class="bg-[#f8f9fa] border border-dashed border-[#e6e5e0] rounded-[12px] py-2.5 px-4 flex items-center justify-center text-center">
                <p class="text-[12px] text-[#71717a]">Belum ada antrean pesanan aktif.</p>
            </div>

            <div x-show="visibleQueueOrders.length > 0" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2.5">
                <template x-for="order in visibleQueueOrders" :key="order.id">
                    <button type="button" @click="openOrderDetail(order)"
                         class="w-full text-left bg-white border border-[#e5e7eb] hover:border-[#df5826]/60 rounded-[12px] p-2.5 flex items-center justify-between gap-2.5 shadow-[0px_1px_4px_rgba(0,0,0,0.03)] hover:shadow-sm transition-all cursor-pointer group select-none">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <template x-if="orderChannelInfo(order).merchant">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] border border-[#e5e7eb] bg-[#f8f9fa]">
                                    <img :src="@js(asset('images/sparta')) + '/' + orderChannelInfo(order).icon" class="h-5 w-5" alt="">
                                </div>
                            </template>
                            <template x-if="!orderChannelInfo(order).merchant">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] border border-[#e5e7eb] bg-[#f8f9fa] text-[11px] font-bold text-[#111827]"
                                     x-text="order.channel_code || orderChannelInfo(order).short"></div>
                            </template>

                            <div class="min-w-0">
                                <h4 class="text-[13px] font-bold text-[#111827] truncate group-hover:text-[#df5826] transition-colors leading-tight"
                                    x-text="getOrderQueueTitle(order)"></h4>
                                <div class="flex items-center gap-1 text-[11px] text-[#71717a] mt-0.5 leading-tight truncate">
                                    <span x-text="(order.items_count || (order.items ? order.items.length : 0)) + ' Items'"></span>
                                    <span class="text-[#d4d4d8]">·</span>
                                    <span class="truncate" x-text="order.merchant_order_code || '#' + order.id"></span>
                                    <span class="text-[#d4d4d8]">·</span>
                                    <span class="shrink-0" x-text="order.awaiting_qris ? 'QRIS' : (order.is_open_bill ? 'Open Bill' : (order.payment_method === 'OTHER' && orderChannelInfo(order).merchant ? 'Aplikasi' : (order.payment_method || 'PAID')))"></span>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0">
                            <span x-show="order.awaiting_qris"
                                  class="px-2 py-0.5 rounded-[7px] text-[10px] font-bold whitespace-nowrap inline-flex items-center bg-amber-50 border border-amber-200 text-amber-700">
                                Konfirmasi QRIS
                            </span>
                            <span x-show="!order.awaiting_qris"
                                  :class="getOrderStatusInfo(order).classes"
                                  class="px-2 py-0.5 rounded-[7px] text-[10px] font-bold whitespace-nowrap inline-flex items-center"
                                  x-text="getOrderStatusInfo(order).label"></span>
                        </div>
                    </button>
                </template>
            </div>
        </section>

        {{-- MENU CATALOG SECTION (Figma 45:12312) --}}
        <section class="bg-white border border-[#e6e5e0] rounded-[16px] p-[14px] flex flex-col">
            {{-- Search & Category Filter Row (Figma 45:12313) --}}
            <div class="pb-[12px] border-b border-[#e6e5e0] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-[12px]">
                <div class="flex-1 bg-[#f8f9fa] border border-[#d8dce2] rounded-[9px] px-[13px] py-[9px] flex items-center gap-[8px] focus-within:border-[#df5826] focus-within:bg-white transition">
                    <img src="{{ asset('images/sparta/search-icon.svg') }}" alt="" class="w-[16px] h-[16px] shrink-0">
                    <input x-ref="searchInput" x-model="search" type="text" placeholder="Search menu"
                        class="w-full bg-transparent border-none outline-none text-[12px] font-medium text-[#1e211f] placeholder-[#8b8e93] p-0 focus:ring-0">
                </div>

                <div class="flex items-center gap-[6px] overflow-x-auto hide-scroll shrink-0">
                    <button type="button" @click="activeCategory = null"
                        :class="activeCategory === null ? 'bg-[#fff6f0] border-[#df5826] text-[#df5826] font-semibold' : 'bg-[#f8f9fa] border-[#d8dce2] text-[#53565a] font-medium hover:border-[#8b8e93]'"
                        class="border rounded-[9px] px-[12px] py-[6px] text-[11px] leading-[16.5px] transition whitespace-nowrap">
                        All
                    </button>
                    <button type="button" @click="activeCategory = 'best_seller'"
                        :class="activeCategory === 'best_seller' ? 'bg-[#fff6f0] border-[#df5826] text-[#df5826] font-semibold' : 'bg-[#f8f9fa] border-[#d8dce2] text-[#53565a] font-medium hover:border-[#8b8e93]'"
                        class="border rounded-[9px] px-[12px] py-[6px] text-[11px] leading-[16.5px] transition whitespace-nowrap">
                        Best Seller
                    </button>
                    @foreach($categories as $cat)
                    <button type="button" @click="activeCategory = {{ $cat['id'] }}"
                        :class="activeCategory === {{ $cat['id'] }} ? 'bg-[#fff6f0] border-[#df5826] text-[#df5826] font-semibold' : 'bg-[#f8f9fa] border-[#d8dce2] text-[#53565a] font-medium hover:border-[#8b8e93]'"
                        class="border rounded-[9px] px-[12px] py-[6px] text-[11px] leading-[16.5px] transition whitespace-nowrap">
                        {{ $cat['name'] }}
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- Product Cards Grid (Figma 45:12328) --}}
            @if($products->isEmpty())
                <div class="py-12 px-4 text-center">
                    <div class="w-12 h-12 rounded-full bg-[#fff6f0] border border-[#f5d5c6] text-[#df5826] flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <p class="text-[13px] font-bold text-[#1e211f]">Belum ada menu tersedia</p>
                    <p class="text-[11.5px] text-[#8b8e93] mt-1">Tambahkan produk melalui halaman Kelola Menu terlebih dahulu.</p>
                </div>
            @else
                <div class="pt-3.5 sm:pt-4 grid grid-cols-2 sm:grid-cols-[repeat(auto-fill,minmax(205px,1fr))] gap-2.5 sm:gap-3.5 xl:gap-4">
                    @foreach($products as $product)
                    @php
                        $productPayload = [
                            'id' => $product->id,
                            'name' => $product->name,
                            'price' => (float) $product->price,
                            'discount_price' => $product->discount_price !== null ? (float) $product->discount_price : null,
                            'is_discount_active' => (bool) $product->is_discount_active,
                            'effective_price' => (float) $product->effective_price,
                            'discount_percentage' => $product->discount_percentage,
                            'has_active_discount' => (bool) $product->has_active_discount,
                            'is_merchant_price_active' => (bool) $product->is_merchant_price_active,
                            'merchant_prices' => $product->resolvedMerchantPrices(),
                            'image_url' => $product->image_url,
                            'category_id' => $product->category_id,
                            'category_name' => $product->category_name ?? ($product->category?->name ?? 'Menu'),
                            'sold_count' => (int) ($product->sold_count ?? 0),
                            'is_sold_out' => (bool) $product->is_sold_out,
                            'max_sellable' => $product->max_sellable,
                            'variants' => $product->variants,
                            'modifier_groups' => $product->modifierGroups,
                        ];
                        $isMaterialOut = ! $shop->allow_negative_stock && $product->max_sellable !== null && (int) $product->max_sellable <= 0;
                        $isCardDisabled = $product->is_sold_out || $isMaterialOut;
                    @endphp
                    <div
                        x-show="matchesFilter({{ $product->category_id ?? 'null' }}, '{{ addslashes($product->name) }}', {{ (int) ($product->sold_count ?? 0) }}, {{ $product->is_best_seller ? 'true' : 'false' }})"
                        class="product-card group {{ $isCardDisabled ? 'bg-gray-50/80 border-gray-200 opacity-75' : 'bg-white border-[#e6e5e0] hover:border-[#df5826]/50' }} rounded-[18px] overflow-hidden flex flex-col justify-between text-left shadow-[0px_4px_16px_0px_rgba(17,24,39,0.03)] hover:shadow-md transition-all duration-200">
                        {{-- Product Image (Flush to top, matching Figma) --}}
                        <div class="bg-[#f8f9fa] border-b border-[#e6e5e0] h-[100px] sm:h-[130px] xl:h-[150px] w-full overflow-hidden relative cursor-pointer"
                             @click="handleProductClick({{ Illuminate\Support\Js::from($productPayload) }}, 'DINE_IN')">
                            @if($product->is_sold_out)
                                <span class="absolute top-2.5 left-2.5 z-10 bg-red-600 text-white text-[9.5px] font-black px-2.5 py-0.5 rounded-full shadow-md flex items-center gap-1 uppercase tracking-wider">
                                    <i class="fas fa-ban text-[8px]"></i> Sold Out
                                </span>
                            @elseif($isMaterialOut)
                                <span class="absolute top-2.5 left-2.5 z-10 bg-rose-600 text-white text-[9.5px] font-black px-2.5 py-0.5 rounded-full shadow-md flex items-center gap-1 uppercase tracking-wider">
                                    <i class="fas fa-box-open text-[8px]"></i> Bahan Habis
                                </span>
                            @elseif($product->is_best_seller)
                                <span class="absolute top-2.5 left-2.5 z-10 bg-amber-500 text-white text-[9px] font-bold px-2 py-0.5 rounded-full shadow-sm flex items-center gap-1">
                                    <i class="fas fa-crown text-[8px]"></i> Best
                                </span>
                            @endif
                            @if($product->max_sellable !== null && (int) $product->max_sellable > 0 && (int) $product->max_sellable <= 10)
                                <span class="absolute bottom-2 left-2.5 z-10 bg-amber-50/95 text-amber-800 border border-amber-200 text-[9.5px] font-bold px-2 py-0.5 rounded-full shadow-xs">
                                    Sisa ~{{ (int) $product->max_sellable }} porsi
                                </span>
                            @endif
                            @if($product->has_active_discount)
                                <span class="absolute top-2.5 right-2.5 z-10 bg-red-600 text-white text-[9.5px] font-black px-2 py-0.5 rounded-full shadow-md flex items-center gap-1">
                                    <i class="fas fa-tag text-[8px]"></i> -{{ $product->discount_percentage }}%
                                </span>
                            @endif
                            @if($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover {{ $isCardDisabled ? 'grayscale-[50%]' : 'group-hover:scale-105' }} transition-transform duration-300">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center bg-[#f8f9fa] text-[#8b8e93]">
                                    <i class="fas fa-mug-hot text-2xl text-[#df5826]/40 mb-1"></i>
                                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#71717a]">{{ $product->category_name ?? 'Menu' }}</span>
                                </div>
                            @endif
                        </div>

                        {{-- Product Details & Buttons Container --}}
                        <div class="p-2.5 sm:p-3.5 pt-2.5 flex flex-col flex-1 justify-between gap-2">
                            <div>
                                {{-- Product Name --}}
                                <div class="flex items-center gap-1.5 justify-between">
                                    <h3 class="text-[13px] sm:text-[14.5px] font-bold text-[#111827] leading-snug truncate" title="{{ $product->name }}">
                                        {{ $product->name }}
                                    </h3>
                                    @if($product->is_sold_out)
                                        <span class="text-[9px] font-black text-red-600 bg-red-50 border border-red-200 px-1.5 py-0.5 rounded shrink-0 uppercase tracking-wide">Sold Out</span>
                                    @elseif($isMaterialOut)
                                        <span class="text-[9px] font-black text-rose-600 bg-rose-50 border border-rose-200 px-1.5 py-0.5 rounded shrink-0 uppercase tracking-wide">Bahan Habis</span>
                                    @endif
                                </div>

                                {{-- Category • Sold Count & Price Row (Figma Screen 2) --}}
                                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5 pt-1">
                                    <div class="text-[11px] xl:text-[11.5px] text-[#71717a] font-normal truncate min-w-0">
                                        <span>{{ $product->category_name ?? ($product->category?->name ?? 'Menu') }}</span>
                                        <span class="mx-0.5">•</span>
                                        <span>{{ (int) ($product->sold_count ?? 0) }} sold</span>
                                    </div>
                                    @if($product->has_active_discount)
                                        <div class="flex items-baseline gap-1.5 shrink-0">
                                            <span x-show="!hasMerchantPriceOverride({{ Illuminate\Support\Js::from($productPayload) }})" class="text-[10px] text-[#8b8e93] line-through">
                                                Rp{{ number_format($product->price, 0, ',', '.') }}
                                            </span>
                                            <span class="text-[13.5px] xl:text-[15px] font-extrabold text-[#df5826] leading-none"
                                                  x-text="'Rp' + formatRp(productChannelPrice({{ Illuminate\Support\Js::from($productPayload) }}))">
                                                Rp{{ number_format($product->effective_price, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-[13.5px] xl:text-[15px] font-extrabold leading-none shrink-0"
                                              :class="hasMerchantPriceOverride({{ Illuminate\Support\Js::from($productPayload) }}) ? 'text-[#df5826]' : 'text-[#111827]'"
                                              x-text="'Rp' + formatRp(productChannelPrice({{ Illuminate\Support\Js::from($productPayload) }}))">
                                            Rp{{ number_format($product->price, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Action Buttons: 2 buttons (Dine In / Takeaway) if Direct Order, OR 1 single button (Add Delivery) if Delivery --}}
                            <div class="flex flex-col gap-2 w-full pt-1">
                                @if($product->is_sold_out)
                                    <button type="button" disabled
                                        class="w-full py-2.5 px-3 rounded-[11px] bg-gray-200 text-gray-500 text-[12.5px] font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                                        <i class="fas fa-ban text-[11px]"></i>
                                        <span>Sold Out (Habis)</span>
                                    </button>
                                @else
                                    <div x-show="fulfillmentType !== 'DELIVERY' && allowsDineIn" class="grid grid-cols-2 gap-1.5 w-full">
                                        <button type="button"
                                            @click="handleProductClick({{ Illuminate\Support\Js::from($productPayload) }}, 'DINE_IN')"
                                            class="w-full py-2 px-2 rounded-[10px] bg-gradient-to-r from-[#f97316] to-[#ea580c] hover:opacity-95 text-white text-[11px] xl:text-[12px] font-bold flex items-center justify-center gap-1 whitespace-nowrap shadow-xs hover:shadow transition active:scale-[0.98] cursor-pointer">
                                            <i class="fas fa-utensils text-[10px] shrink-0"></i>
                                            <span>Dine In</span>
                                        </button>
                                        <button type="button"
                                            @click="handleProductClick({{ Illuminate\Support\Js::from($productPayload) }}, 'TAKEAWAY')"
                                            class="w-full py-2 px-2 rounded-[10px] bg-white hover:bg-[#fff9f6] border border-[#ea580c] text-[#ea580c] text-[11px] xl:text-[12px] font-bold flex items-center justify-center gap-1 whitespace-nowrap shadow-2xs transition active:scale-[0.98] cursor-pointer">
                                            <i class="fas fa-shopping-bag text-[10px] shrink-0"></i>
                                            <span>Takeaway</span>
                                        </button>
                                    </div>
                                    <div x-show="fulfillmentType !== 'DELIVERY' && !allowsDineIn" x-cloak class="w-full">
                                        <button type="button"
                                            @click="handleProductClick({{ Illuminate\Support\Js::from($productPayload) }}, 'TAKEAWAY')"
                                            class="w-full py-2.5 px-3 rounded-[10px] bg-gradient-to-r from-[#f97316] to-[#ea580c] hover:opacity-95 text-white text-[12px] font-bold flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs hover:shadow transition active:scale-[0.98] cursor-pointer">
                                            <i class="fas fa-shopping-bag text-[10px] shrink-0"></i>
                                            <span>+ Takeaway</span>
                                        </button>
                                    </div>
                                    <div x-show="fulfillmentType === 'DELIVERY'" x-cloak class="w-full">
                                        <button type="button"
                                            @click="handleProductClick({{ Illuminate\Support\Js::from($productPayload) }}, 'DELIVERY')"
                                            class="w-full py-3 px-3 rounded-[11px] bg-gradient-to-r from-[#f97316] to-[#ea580c] hover:opacity-95 text-white text-[12.5px] font-bold flex items-center justify-center gap-2 shadow-xs hover:shadow transition active:scale-[0.98] cursor-pointer">
                                            <i class="fas fa-motorcycle text-xs"></i>
                                            <span>+ Tambah Delivery</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- MOBILE CART BAR --}}
    <div class="lg:hidden fixed bottom-0 left-0 right-0 p-3 pb-[max(12px,env(safe-area-inset-bottom))] bg-white/95 backdrop-blur-sm border-t border-[#e6e5e0] shadow-lg z-30 transition-transform duration-300 ease-in-out"
         :class="showMobileCart ? 'translate-y-full' : 'translate-y-0'">
        <button type="button" @click="showMobileCart = true"
            class="w-full py-3 px-4 rounded-[10px] bg-gradient-to-b from-[#f06428] to-[#df5826] text-white font-semibold text-[13px] flex items-center justify-between shadow-sm hover:opacity-95 active:scale-[0.99] transition">
            <div class="flex items-center gap-2">
                <span class="bg-white/20 px-2 py-0.5 rounded text-[11px] font-bold"><span x-text="cart.reduce((s,i)=>s+i.qty,0)"></span> Item</span>
                <span>Lihat Pesanan Baru</span>
            </div>
            <span class="font-bold">Rp<span x-text="formatRp(subtotal)"></span></span>
        </button>
    </div>

    {{-- MOBILE OVERLAY --}}
    <div x-show="showMobileCart" x-cloak x-transition.opacity class="fixed inset-0 bg-black/50 z-30 lg:hidden" @click="showMobileCart = false"></div>

    {{-- FLOATING MINIMIZED CART DOCK (Desktop & Tablet) --}}
    <div x-show="isCartMinimized" x-cloak 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="hidden lg:flex fixed bottom-6 right-6 z-40 bg-white/95 backdrop-blur-md border border-[#d8dce2] rounded-[18px] shadow-[0_16px_40px_-8px_rgba(0,0,0,0.18)] p-3.5 items-center gap-4">
        
        <div class="flex items-center gap-3 cursor-pointer group" @click="isCartMinimized = false">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#df5826] to-[#f06428] text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                <i class="fas fa-shopping-bag text-sm"></i>
            </div>
            <div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[12px] font-bold text-[#111827]">Pesanan Kasir</span>
                    <span class="bg-[#fff6f0] text-[#df5826] text-[10px] font-bold px-1.5 py-0.5 rounded-full border border-[#f5d5c6]" x-text="cart.reduce((s,i)=>s+i.qty,0) + ' Item'"></span>
                </div>
                <div class="text-[14px] font-black text-[#111827]">Rp<span x-text="formatRp(subtotal)"></span></div>
            </div>
        </div>

        <div class="h-8 w-[1px] bg-gray-200 mx-1"></div>

        <div class="flex items-center gap-2">
            <button type="button" @click="isCartMinimized = false" 
                    class="px-3 py-2 rounded-[10px] border border-[#d8dce2] bg-[#f8f9fa] hover:bg-gray-100 text-[11.5px] font-bold text-[#111827] transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-expand-alt text-xs text-gray-500"></i>
                <span>Buka Panel</span>
            </button>
            <button type="button" @click="openPayment()" :disabled="cart.length === 0 || paymentPending || !canManagePayments"
                    class="px-4 py-2 rounded-[10px] bg-gradient-to-b from-[#f06428] to-[#df5826] text-white text-[11.5px] font-bold shadow-xs hover:opacity-95 transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer flex items-center gap-1.5">
                <span>Bayar</span>
                <span class="opacity-80 text-[10px]">(F4)</span>
            </button>
        </div>
    </div>

    {{-- RIGHT SIDEBAR: CURRENT ORDER / Pesanan Baru (Figma 45:12496) --}}
    <aside :class="showMobileCart ? 'translate-x-0' : (isCartMinimized ? 'translate-x-full lg:hidden' : 'translate-x-full lg:translate-x-0')"
        class="fixed inset-y-0 right-0 z-40 w-full sm:w-[400px] lg:sticky lg:top-[68px] lg:right-auto lg:bottom-auto lg:z-10 lg:w-[290px] xl:w-[330px] 2xl:w-[374px] shrink-0 transition-transform duration-300 ease-in-out bg-white border border-[#e6e5e0] lg:rounded-[16px] flex flex-col overflow-y-auto overscroll-contain shadow-2xl lg:shadow-none h-[100dvh] max-h-[100dvh] lg:h-[calc(100dvh-84px)] lg:max-h-[calc(100dvh-84px)]">

        {{-- Mobile Close Bar --}}
        <div class="lg:hidden flex items-center justify-between px-4 py-3 bg-white border-b border-[#e6e5e0] shrink-0">
            <div class="flex items-center gap-2">
                <span class="text-[13px] font-bold text-[#111827]">Detail Pesanan</span>
                <span class="bg-[#fff6f0] text-[#df5826] text-[11px] font-bold px-2 py-0.5 rounded-full" x-text="cart.reduce((s,i)=>s+i.qty,0) + ' Item'"></span>
            </div>
            <button type="button" @click="showMobileCart = false" class="text-[12px] font-semibold text-[#df5826] hover:underline px-2 py-1">Tutup</button>
        </div>

        {{-- Order Header + Mode Tabs + Customer/Table Inputs (Ultra-Compact for Tablet & Medium Displays) --}}
        <div class="p-2.5 border-b border-[#e6e5e0] flex flex-col gap-1.5 shrink-0 bg-white">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" @click="isCartMinimized = true"
                        class="hidden lg:flex w-7 h-7 rounded-[7px] border border-[#d8dce2] bg-[#f8f9fa] hover:bg-gray-100 hover:border-gray-400 items-center justify-center text-[#53565a] hover:text-[#111827] transition shrink-0 cursor-pointer"
                        title="Minimalkan panel pesanan">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </button>
                    <h2 class="text-[14px] font-bold text-[#111827] truncate">
                        <span x-text="recalledOrderId ? 'Pesanan #' + recalledOrderId : 'Pesanan Baru'"></span>
                    </h2>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <template x-if="recalledOrderId">
                        <button type="button" @click="cancelRecallOrder()"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[7px] bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 text-[11px] font-bold transition cursor-pointer"
                            title="Batal edit dan buat transaksi baru">
                            <i class="fas fa-times text-[10px]"></i>
                            <span>Batal / Pesanan Baru</span>
                        </button>
                    </template>
                    <button type="button" @click="clearCart()" x-show="!recalledOrderId && (cart.length > 0 || orderChannel !== defaultOrderChannel)" :disabled="paymentPending" x-cloak
                        class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#df5826] hover:text-[#b84218] transition cursor-pointer">
                        <span>Reset</span>
                        <i class="fas fa-rotate-right text-[11px]"></i>
                    </button>
                </div>
            </div>

            {{-- Customer Name & Table Number (Side by Side matching layout) --}}
            <div class="grid gap-2 pt-0.5" :class="fulfillmentType === 'DINE_IN' ? 'grid-cols-2' : 'grid-cols-1'">
                <div>
                    <label for="pos-customer-name" class="block text-[10.5px] font-semibold text-[#53565a] mb-0.5">Nama pelanggan</label>
                    <div class="relative">
                        <input id="pos-customer-name" 
                               type="text" 
                               x-model="customerName" 
                               placeholder="Pelanggan umum"
                               class="w-full bg-[#f8f9fa] border border-[#d8dce2] focus:border-[#df5826] focus:bg-white rounded-[8px] px-2.5 py-1 text-[11.5px] font-semibold text-[#111827] placeholder-[#8b8e93] outline-none transition">
                        <button type="button" x-show="customerName" x-cloak @click="customerName = ''"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 hover:text-gray-600 p-0.5 cursor-pointer">
                            <i class="fas fa-times-circle"></i>
                        </button>
                    </div>
                </div>

                <div x-show="fulfillmentType === 'DINE_IN'" x-cloak>
                    <div class="flex items-center justify-between mb-0.5">
                        <label for="pos-table-select" class="block text-[10.5px] font-semibold text-[#53565a]">Nomor meja</label>
                        @can('manage-branch-tables')
                            <button type="button" @click="tableSetupModal.show = true" class="text-[10px] font-bold text-[#df5826] hover:underline cursor-pointer" title="Tambah Meja Baru">+ Meja</button>
                        @endcan
                    </div>
                    <div class="relative">
                        <select id="pos-table-select" 
                                x-model="selectedTable"
                                class="w-full appearance-none bg-[#f8f9fa] border border-[#d8dce2] focus:border-[#df5826] focus:bg-white rounded-[8px] pl-2.5 pr-6 py-1 text-[11.5px] font-semibold text-[#111827] outline-none transition truncate cursor-pointer">
                            <option value="">Pilih Meja</option>
                            @foreach($tables as $table)
                                <option value="{{ $table->name }}">{{ $table->name }}</option>
                            @endforeach
                        </select>
                        <i class="fas fa-chevron-down absolute right-2.5 top-1/2 -translate-y-1/2 text-[8.5px] text-gray-400 pointer-events-none"></i>
                    </div>
                </div>
            </div>

            <div role="group" aria-label="Kanal pesanan" class="grid grid-cols-3 gap-1 rounded-[10px] bg-[#f3f4f6] p-1">
                @foreach(['DINE_IN' => 'Dine In', 'TAKEAWAY' => 'Takeaway', 'GOJEK' => 'Gojek', 'SHOPEE' => 'Shopee', 'GRAB' => 'Grab', 'DELIVERY' => 'Delivery'] as $channel => $label)
                    <button type="button" x-show="isChannelEnabled(@js($channel))" x-cloak @click="setOrderChannel(@js($channel))" :aria-pressed="orderChannel === @js($channel)" :disabled="paymentPending"
                        :class="orderChannel === @js($channel) ? 'bg-white text-[#df5826] font-bold shadow-xs' : 'text-[#53565a] font-medium hover:text-[#111827]'"
                        class="min-h-[28px] rounded-lg px-1.5 py-1 text-center text-[10.5px] transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#df5826]">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div x-show="isMerchantOrder" x-cloak>
                <label for="pos-merchant-code" class="mb-0.5 block text-[10.5px] font-semibold text-[#53565a]" x-text="'Kode pesanan ' + channelMeta().label + ' (opsional)'"></label>
                <input id="pos-merchant-code" type="text" x-model="merchantOrderCode" maxlength="64" autocomplete="off" :disabled="paymentPending"
                       placeholder="Contoh: GK-123"
                       class="w-full bg-[#f8f9fa] border border-[#d8dce2] focus:border-[#df5826] focus:bg-white rounded-[8px] px-2.5 py-1 text-[11px] font-medium text-[#111827] placeholder-[#8b8e93] outline-none transition">
            </div>
        </div>

        {{-- Cart Items List (Single unified list matching Figma) --}}
        <div class="p-2.5 sm:p-3 flex-1 min-h-[150px] overflow-y-auto flex flex-col gap-2.5 overscroll-contain pb-3">
            <template x-if="cart.length === 0">
                <div class="py-10 px-4 text-center flex flex-col items-center justify-center border border-dashed border-[#d8dce2] rounded-[10px] bg-[#f8f9fa]/60">
                    <div class="w-9 h-9 rounded-full bg-[#fff6f0] border border-[#f5d5c6] flex items-center justify-center mb-2">
                        <img src="{{ asset('images/sparta/pos-doc-add.svg') }}" alt="" class="w-3.5 h-3.5">
                    </div>
                    <p class="text-[12px] font-semibold text-[#111827]">Belum ada item dipilih</p>
                    <p class="text-[10.5px] text-[#8b8e93] mt-0.5">Pilih menu di samping untuk menambahkan ke pesanan.</p>
                </div>
            </template>

            <template x-for="(item, idx) in cart" :key="'cart-item-' + idx">
                <div class="bg-white border border-[#e6e5e0] rounded-[12px] p-2.5 flex flex-col gap-2 shadow-[0px_1px_3px_rgba(0,0,0,0.03)] hover:border-[#df5826]/40 transition">
                    {{-- Top Item Row: Thumbnail + Name + Serving Badge + Red Trash --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="w-[36px] h-[36px] rounded-[8px] bg-[#f3f4f6] border border-[#e5e7eb] overflow-hidden shrink-0 flex items-center justify-center">
                            <template x-if="item.image">
                                <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!item.image">
                                <span class="text-[11px] font-bold text-[#df5826]" x-text="(item.name || 'M').substring(0, 2).toUpperCase()"></span>
                            </template>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-[13px] font-bold text-[#111827] leading-tight truncate" x-text="item.name"></p>
                            
                            {{-- Serving Type Badge --}}
                            <div class="mt-1 flex items-center gap-1.5">
                                <template x-if="isMerchantOrder">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-[#f1f3f5] px-2 py-1 text-[11px] font-medium text-[#111827]">
                                        <img :src="@js(asset('images/sparta')) + '/' + channelMeta(orderChannel).icon" class="h-3.5 w-3.5 shrink-0" alt="">
                                        <span x-text="channelMeta(orderChannel).label"></span>
                                    </span>
                                </template>
                                <template x-if="!isMerchantOrder && fulfillmentType === 'DELIVERY'">
                                    <span class="rounded-[6px] border border-[#e5e7eb] bg-[#f3f4f6] px-2 py-0.5 text-[10.5px] text-[#374151]">Delivery</span>
                                </template>
                                <template x-if="!isMerchantOrder && fulfillmentType !== 'DELIVERY'">
                                    <button type="button" @click="toggleServingType(idx)"
                                        :disabled="!allowsDineIn"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[6px] bg-[#f3f4f6] text-[#374151] border border-[#e5e7eb] text-[10.5px] font-medium transition"
                                        :class="allowsDineIn ? 'hover:bg-[#e5e7eb] cursor-pointer' : 'cursor-default'"
                                        :title="allowsDineIn ? ('Klik untuk ubah ke ' + ((item.serving_type || 'DINE_IN') === 'TAKEAWAY' ? 'Dine In' : 'Takeaway')) : 'Takeaway'">
                                        <i class="fas fa-utensils text-[9px] text-[#53565a]" x-show="allowsDineIn && (item.serving_type || 'DINE_IN') !== 'TAKEAWAY'"></i>
                                        <i class="fas fa-shopping-bag text-[9px] text-[#53565a]" x-show="!allowsDineIn || (item.serving_type || 'DINE_IN') === 'TAKEAWAY'"></i>
                                        <span x-text="(allowsDineIn && (item.serving_type || 'DINE_IN') !== 'TAKEAWAY') ? 'Dine In' : 'Takeaway'"></span>
                                        <i x-show="allowsDineIn" class="fas fa-right-left text-[8px] text-[#8b8e93] opacity-70 ml-0.5"></i>
                                    </button>
                                </template>
                                <span x-show="item.variant" x-cloak class="text-[10.5px] text-[#53565a] truncate" x-text="'· ' + item.variant"></span>
                            </div>

                            <p x-show="item.modifiers && item.modifiers.length > 0" x-cloak
                               class="text-[10px] text-[#53565a] truncate mt-0.5"
                               x-text="item.modifiers.map(m => m.name).join(' · ')"></p>
                        </div>

                        <button type="button" @click="removeItem(idx)" class="w-6 h-6 flex items-center justify-center shrink-0 text-[#ef4444] hover:text-[#dc2626] hover:bg-red-50 rounded-full transition cursor-pointer" title="Hapus item">
                            <i class="far fa-trash-can text-[13px]"></i>
                        </button>
                    </div>

                    {{-- Collapsed Customer Note Trigger --}}
                    <button type="button"
                        x-show="!item.showNotes && !item.notes"
                        @click="item.showNotes = true; $nextTick(() => document.getElementById('item-notes-' + idx)?.focus())"
                        class="flex items-center gap-1.5 text-left w-fit hover:opacity-80 transition cursor-pointer py-0.5">
                        <i class="fas fa-pen-to-square text-[10.5px] text-[#df5826]"></i>
                        <span class="text-[11px] font-semibold text-[#df5826]">Buat Catatan Customer</span>
                    </button>

                    {{-- Expanded Customer Note Box (Matching Figma Es Kopi Susu card) --}}
                    <div x-show="item.showNotes || item.notes" class="bg-[#f8f9fa] rounded-[8px] p-2 flex flex-col gap-1.5 border border-[#e6e5e0]">
                        <div class="relative border border-[#d8dce2] rounded-[6px] p-2 bg-white focus-within:border-[#df5826] transition">
                            <label :for="'item-notes-' + idx" class="text-[10px] font-medium text-[#7f837e] block mb-0.5">
                                Catatan customer (Opsional)
                            </label>
                            <textarea :id="'item-notes-' + idx" x-model="item.notes" maxlength="255" rows="2" :disabled="paymentPending"
                                placeholder="Contoh: tanpa gula, es sedikit"
                                class="w-full bg-transparent border-none outline-none text-[11px] text-[#111827] placeholder-[#8b8e93] resize-none p-0 focus:ring-0"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" @click="item.notes = ''; item.showNotes = false" :disabled="paymentPending"
                                class="border border-[#d8dce2] rounded-[7px] py-1.5 px-2 flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 text-[#111827] text-[11px] font-semibold transition disabled:opacity-50 cursor-pointer">
                                <i class="far fa-trash-can text-[11px] text-[#53565a]"></i>
                                <span class="truncate">Hapus Catatan</span>
                            </button>
                            <button type="button" @click="splitItem(idx)" :disabled="paymentPending || item.qty <= 1 || cart.length >= 50"
                                class="border border-[#d8dce2] rounded-[7px] py-1.5 px-2 flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 text-[#111827] text-[11px] font-semibold transition disabled:opacity-50 cursor-pointer">
                                <i class="fas fa-up-right-from-square text-[10.5px] text-[#53565a]"></i>
                                <span class="truncate">Pisahkan 1 Item</span>
                            </button>
                        </div>
                    </div>

                    {{-- Price & Stepper Row --}}
                    <div class="flex items-center justify-between pt-0.5">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-[13.5px] font-bold text-[#111827] leading-tight">
                                    Rp<span x-text="formatRp(item.subtotal)"></span>
                                </span>
                                <template x-if="item.has_discount">
                                    <span class="bg-[#fff0e6] text-[#df5826] text-[9px] font-black px-1.5 py-0.2 rounded border border-[#ffd2b8]">PROMO</span>
                                </template>
                            </div>
                            <span x-show="item.qty > 1" class="block text-[10px] text-[#8b8e93]">
                                @ Rp<span x-text="formatRp(item.price)"></span>
                            </span>
                        </div>

                        <div class="flex items-center gap-1">
                            <button type="button" @click="changeQty(idx, -1)"
                                class="w-6 h-6 rounded-full border border-[#d8dce2] bg-white text-[#111827] hover:bg-gray-100 active:scale-95 flex items-center justify-center transition cursor-pointer">
                                <i class="fas fa-minus text-[9px]"></i>
                            </button>
                            <span class="w-6 text-center text-[12.5px] font-bold text-[#111827] leading-tight select-none" x-text="item.qty"></span>
                            <button type="button" @click="changeQty(idx, 1)"
                                class="w-6 h-6 rounded-full bg-[#111827] text-white hover:bg-[#df5826] active:scale-95 flex items-center justify-center transition shadow-2xs cursor-pointer">
                                <i class="fas fa-plus text-[9px]"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Order Summary & CTA Footer (Figma Screen 1 & Screen 3) --}}
        <div class="border-t border-[#e6e5e0] bg-[#fcfcfd] flex flex-col shrink-0 shadow-[0_-4px_20px_rgba(0,0,0,0.06)] pb-[max(14px,env(safe-area-inset-bottom))]">

            {{-- Applied Discount Banner (Figma Screen 3: full width, rounded top corners only, flush with summary below) --}}
            <div x-show="discountAmount > 0" x-cloak
                 class="w-full px-4 py-2.5 bg-[#e8f8f0] border-b border-[#a7f3d0] rounded-t-[14px] rounded-b-none flex items-center justify-between transition-all">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 rounded-[7px] bg-[#d1fae5] text-[#059669] flex items-center justify-center font-bold text-xs shrink-0">
                        <i class="fas fa-percent text-[10px]" x-show="discount.type === 'percentage'"></i>
                        <i class="fas fa-ticket-alt text-[10px]" x-show="discount.type !== 'percentage'"></i>
                    </div>
                    <div class="truncate">
                        <span class="font-bold text-[#065f46] text-[12.5px] truncate block leading-tight" x-text="discount.code ? ('Voucher ' + discount.code) : (discount.reason || '5% Discount')"></span>
                        <span class="text-[10.5px] text-[#047857] font-medium leading-tight">Potongan Harga</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="font-black text-[#047857] text-[13.5px]">-Rp<span x-text="formatRp(discountAmount)"></span></span>
                    <button type="button" @click="removeDiscount()" class="w-5 h-5 rounded-full bg-white/80 hover:bg-white text-gray-400 hover:text-red-500 flex items-center justify-center text-[10px] transition cursor-pointer shadow-2xs ml-1" title="Hapus Diskon">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <div class="px-4 pt-3 pb-2 flex flex-col gap-1.5">
                {{-- Header row: Total Pembayaran on left, Tambah Voucher/Diskon > on right --}}
                <div class="flex items-center justify-between text-[11.5px]">
                    <button type="button" @click="showPriceBreakdown = !showPriceBreakdown" 
                            class="font-semibold text-[#53565a] hover:text-[#111827] flex items-center gap-1 select-none transition-colors cursor-pointer group">
                        <span>Total Pembayaran</span>
                        <i class="fas fa-chevron-right text-[8.5px] text-gray-400 group-hover:text-[#df5826] transition-transform duration-200" :class="showPriceBreakdown ? 'rotate-90' : ''"></i>
                    </button>
                    
                    <button type="button" @click="openDiscountModal()" 
                            class="inline-flex items-center gap-1 text-[#df5826] hover:text-[#c44719] font-bold text-[11.5px] transition cursor-pointer">
                        <i class="fas fa-ticket-alt text-[10px]"></i>
                        <span>Tambah Voucher/Diskon</span>
                        <i class="fas fa-chevron-right text-[8.5px]"></i>
                    </button>
                </div>

                {{-- Price Display: Large Bold Final Total + Strikethrough Subtotal if Discounted (Redundant Rincian Harga removed!) --}}
                <div class="flex items-baseline justify-between pt-0.5">
                    <div class="flex items-baseline gap-2">
                        <span class="text-[20px] font-black text-[#111827] tracking-tight">
                            Rp<span x-text="formatRp(grandTotal)"></span>
                        </span>
                        <template x-if="discountAmount > 0">
                            <span class="text-[13px] font-semibold text-[#8b8e93] line-through">
                                Rp<span x-text="formatRp(subtotal)"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Expandable Price Breakdown (Subtotal, Tax, Additional fee) --}}
            <div x-show="showPriceBreakdown" 
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 -translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-1"
                 class="px-4 py-2.5 border-t border-dashed border-[#e6e5e0] bg-[#f8f9fa] flex flex-col gap-1.5 text-[11.5px]">
                <div class="flex items-center justify-between">
                    <span class="text-[#53565a]">Subtotal Menu (<span x-text="cart.reduce((s,i)=>s+i.qty,0)"></span> item)</span>
                    <span class="font-semibold text-[#111827]">Rp<span x-text="formatRp(subtotal)"></span></span>
                </div>
                <template x-if="discountAmount > 0">
                    <div class="flex items-center justify-between py-1 border-t border-dashed border-[#e6e5e0]">
                        <span class="text-emerald-700 font-semibold flex items-center gap-1">
                            <i class="fas fa-tags text-[10px]"></i>
                            <span x-text="discount.code ? ('Voucher: ' + discount.code) : (discount.reason || 'Diskon')"></span>
                        </span>
                        <span class="font-bold text-emerald-600">-Rp<span x-text="formatRp(discountAmount)"></span></span>
                    </div>
                </template>
                <div class="flex items-center justify-between">
                    <span class="text-[#53565a]">Pajak Resto (0%)</span>
                    <span class="font-medium text-[#111827]">Rp0</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-[#53565a]">Biaya Layanan</span>
                    <span class="font-medium text-[#53565a]">—</span>
                </div>
            </div>

            {{-- CTA Button (Open Bill & Bayar matching Figma) --}}
            <div class="px-4 pt-1.5 pb-2">
                @can('manage-payments')
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="confirmOpenBill()" :disabled="cart.length === 0"
                        class="py-[11px] px-3.5 rounded-[10px] bg-white hover:bg-[#fff6f0] border border-[#df5826] text-[#df5826] text-[12.5px] font-bold transition flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer shadow-2xs"
                        :title="recalledOrderId ? 'Perbarui Open Bill (F2)' : 'Buka Tagihan Meja / Bayar Nanti (F2)'">
                        <i class="fas fa-receipt text-[11px]"></i>
                        <span x-text="recalledOrderId ? 'Perbarui Open Bill' : 'Open Bill'"></span>
                    </button>
                    <button type="button" @click="openPayment()" :disabled="cart.length === 0 || paymentPending || !canManagePayments"
                        class="py-[11px] px-[16px] rounded-[10px] bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] shadow-[0px_2px_6px_0px_rgba(223,88,38,0.25)] flex items-center justify-center gap-[8px] text-white text-[12.5px] font-bold hover:opacity-95 active:scale-[0.99] transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                        <i class="fas fa-credit-card text-[12px]"></i>
                        <span>Bayar</span>
                    </button>
                </div>
                @else
                <p class="text-[11.5px] text-[#8b8e93] text-center py-2">Pembayaran memerlukan izin dari Owner.</p>
                @endcan
            </div>
        </div>
    </aside>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- MODIFIER MODAL                                             --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="modifierModal.show" x-cloak x-transition
    class="fixed inset-0 z-50 bg-[#1e211f]/60 backdrop-blur-[2px] flex items-center justify-center p-4"
    @click.self="modifierModal.show = false">
    <div class="bg-white border border-[#e6e5e0] rounded-[20px] shadow-2xl w-full max-w-sm max-h-[90vh] flex flex-col overflow-hidden">
        <div class="p-5 border-b border-[#e6e5e0] flex items-center justify-between shrink-0">
            <div>
                <h3 class="font-bold text-[16px] text-[#111827]" x-text="modifierModal.product?.name"></h3>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <template x-if="modifierModal.product?.has_active_discount">
                        <span class="text-[11px] text-[#8b8e93] line-through" x-text="'Rp' + formatRp(modifierModal.product?.price)"></span>
                    </template>
                    <p class="text-[#df5826] font-bold text-[13px]">Rp<span x-text="formatRp(modalTotal)"></span></p>
                    <template x-if="modifierModal.product?.has_active_discount && modifierModal.product?.discount_percentage">
                        <span class="bg-red-500 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full" x-text="'-' + modifierModal.product.discount_percentage + '%'"></span>
                    </template>
                </div>
            </div>
            <button type="button" @click="modifierModal.show = false" class="w-8 h-8 rounded-full bg-[#f8f9fa] border border-[#d8dce2] flex items-center justify-center text-[#53565a] hover:bg-gray-200">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4 hide-scroll">
            {{-- Serving Type Selection in Modifier Modal --}}
            <template x-if="fulfillmentType === 'DELIVERY'">
                <div class="py-2 px-3 bg-sky-50 text-sky-700 border border-sky-200 rounded-[10px] flex items-center justify-center gap-2 text-[12px] font-bold">
                    <i class="fas fa-motorcycle text-xs"></i>
                    <span>Pesanan Delivery</span>
                </div>
            </template>
            <template x-if="fulfillmentType !== 'DELIVERY' && allowsDineIn">
                <div class="grid grid-cols-2 gap-1.5 p-1 bg-[#f3f4f6] rounded-[10px]">
                    <button type="button" @click="modifierModal.servingType = 'DINE_IN'"
                        :class="(modifierModal.servingType || 'DINE_IN') === 'DINE_IN' ? 'bg-white text-[#111827] font-bold shadow-xs' : 'text-gray-500 font-medium'"
                        class="py-1.5 rounded-[8px] text-[11.5px] transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fas fa-utensils text-[10px]"></i>
                        <span>Dine In</span>
                    </button>
                    <button type="button" @click="modifierModal.servingType = 'TAKEAWAY'"
                        :class="modifierModal.servingType === 'TAKEAWAY' ? 'bg-white text-[#df5826] font-bold shadow-xs' : 'text-gray-500 font-medium'"
                        class="py-1.5 rounded-[8px] text-[11.5px] transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fas fa-shopping-bag text-[10px]"></i>
                        <span>Takeaway</span>
                    </button>
                </div>
            </template>
            <template x-if="fulfillmentType !== 'DELIVERY' && !allowsDineIn">
                <div class="py-2 px-3 bg-orange-50 text-[#df5826] border border-orange-200 rounded-[10px] flex items-center justify-center gap-2 text-[12px] font-bold">
                    <i class="fas fa-shopping-bag text-xs"></i>
                    <span>Pesanan Takeaway</span>
                </div>
            </template>
            {{-- Variants --}}
            <template x-if="modifierModal.product?.variants?.length > 0">
            <div>
                <p class="text-[11px] font-bold text-[#8b8e93] uppercase tracking-wider mb-2">Pilih Varian</p>
                <div class="space-y-2">
                    <template x-for="v in modifierModal.product.variants" :key="v.id">
                        <label class="flex items-center gap-3 p-3 rounded-[10px] border cursor-pointer transition"
                            :class="modifierModal.selectedVariant?.id === v.id ? 'border-[#df5826] bg-[#fff6f0]' : 'border-[#d8dce2] hover:border-[#8b8e93]'">
                            <input type="radio" class="sr-only" :value="v.id" x-model.number="modifierModal.selectedVariantId" @change="selectVariant(v)">
                            <span class="text-[12.5px] font-semibold text-[#111827] flex-1" x-text="v.name"></span>
                            <span class="text-[11.5px] text-[#df5826] font-bold" x-show="v.price_adjustment > 0" x-text="'+Rp' + formatRp(v.price_adjustment)"></span>
                        </label>
                    </template>
                </div>
            </div>
            </template>

            {{-- Modifier Groups --}}
            <template x-for="group in (modifierModal.product?.modifier_groups ?? [])" :key="group.id">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] font-bold text-[#8b8e93] uppercase tracking-wider" x-text="group.name"></p>
                    <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded"
                          :class="(group.selection_type === 'SINGLE' || group.max_selections === 1) ? 'bg-sky-50 text-sky-700' : 'bg-emerald-50 text-emerald-700'"
                          x-text="(group.selection_type === 'SINGLE' || group.max_selections === 1) ? 'Pilih 1 (Radio)' : 'Bisa Pilih Banyak'"></span>
                </div>

                {{-- Single Choice (Radio) e.g. Less Ice, Normal Ice --}}
                <template x-if="group.selection_type === 'SINGLE' || group.max_selections === 1">
                    <div class="space-y-1.5">
                        <template x-for="mod in group.modifiers" :key="mod.id">
                            <label class="flex items-center gap-3 p-2.5 rounded-[10px] border cursor-pointer transition"
                                :class="isModifierSelected(mod.id) ? 'border-[#df5826] bg-[#fff6f0]' : 'border-[#d8dce2] hover:border-[#8b8e93]'">
                                <input type="radio" :name="'pos_mod_grp_' + group.id" class="sr-only" :checked="isModifierSelected(mod.id)" @change="selectModifierRadio(group, mod)">
                                <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0"
                                     :class="isModifierSelected(mod.id) ? 'border-[#df5826]' : 'border-gray-300'">
                                    <div class="w-2 h-2 rounded-full bg-[#df5826]" x-show="isModifierSelected(mod.id)"></div>
                                </div>
                                <span class="text-[12.5px] font-semibold text-[#111827] flex-1" x-text="mod.name"></span>
                                <span class="text-[11.5px] text-[#df5826] font-bold" x-show="modifierChannelPrice(mod) > 0" x-text="'+Rp' + formatRp(modifierChannelPrice(mod))"></span>
                            </label>
                        </template>
                    </div>
                </template>

                {{-- Multiple Choice (Checkbox) e.g. Toppings --}}
                <template x-if="group.selection_type !== 'SINGLE' && group.max_selections !== 1">
                    <div class="space-y-1.5">
                        <template x-for="mod in group.modifiers" :key="mod.id">
                            <label class="flex items-center gap-3 p-2.5 rounded-[10px] border cursor-pointer transition"
                                :class="isModifierSelected(mod.id) ? 'border-[#df5826] bg-[#fff6f0]' : 'border-[#d8dce2] hover:border-[#8b8e93]'">
                                <input type="checkbox" class="rounded text-[#df5826] focus:ring-[#df5826]" :checked="isModifierSelected(mod.id)" @change="toggleModifier(mod)">
                                <span class="text-[12.5px] font-semibold text-[#111827] flex-1" x-text="mod.name"></span>
                                <span class="text-[11.5px] text-[#df5826] font-bold" x-show="modifierChannelPrice(mod) > 0" x-text="'+Rp' + formatRp(modifierChannelPrice(mod))"></span>
                            </label>
                        </template>
                    </div>
                </template>
            </div>
            </template>

            {{-- Notes --}}
            <div>
                <label for="modifier-notes" class="block text-[11px] font-bold text-[#53565a] uppercase tracking-wider mb-2">Catatan Customer (Opsional)</label>
                <textarea id="modifier-notes" maxlength="255" x-model="modifierModal.notes" rows="2" placeholder="Contoh: tanpa es, extra panas..."
                    class="w-full px-3 py-2 text-[12px] rounded-[10px] border border-[#d8dce2] bg-[#f8f9fa] focus:bg-white focus:outline-none focus:border-[#df5826] resize-none"></textarea>
            </div>
        </div>

        <div class="p-4 border-t border-[#e6e5e0] flex items-center gap-3 shrink-0 bg-[#fcfcfd]">
            <div class="bg-[#f8f9fa] border border-[#d8dce2] rounded-full p-1 flex items-center gap-2">
                <button type="button" @click="modifierModal.qty > 1 && modifierModal.qty--"
                    class="w-7 h-7 rounded-full flex items-center justify-center hover:bg-gray-200">
                    <img src="{{ asset('images/sparta/pos-minus.svg') }}" alt="-" class="w-3.5 h-3.5">
                </button>
                <span class="text-[13px] font-bold w-6 text-center text-[#111827]" x-text="modifierModal.qty"></span>
                <button type="button" @click="modifierModal.qty++"
                    class="w-7 h-7 rounded-full bg-[#111827] flex items-center justify-center">
                    <img src="{{ asset('images/sparta/pos-plus.svg') }}" alt="+" class="w-3.5 h-3.5">
                </button>
            </div>
            <button type="button" @click="addToCart()" class="flex-1 py-2.5 px-4 bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] text-white font-semibold text-[12.5px] rounded-[10px] shadow-sm hover:opacity-95 transition">
                Tambah — Rp<span x-text="formatRp(modalTotal * modifierModal.qty)"></span>
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- PAYMENT MODAL                                              --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="paymentModal.show" x-cloak x-transition
    class="fixed inset-0 z-50 bg-[#1e211f]/60 backdrop-blur-[2px] flex items-center justify-center p-4"
    @click.self="paymentModal.show = false">
    <div class="bg-white border border-[#e6e5e0] rounded-[20px] shadow-2xl w-full max-w-sm max-h-[92dvh] flex flex-col overflow-hidden">
        <div class="p-5 border-b border-[#e6e5e0] flex items-center justify-between shrink-0">
            <div>
                <p class="text-[11px] font-medium text-[#f04c17] uppercase tracking-wider">KONFIRMASI PEMBAYARAN</p>
                <h3 class="font-bold text-[16px] text-[#111827]">Total Tagihan</h3>
                <template x-if="discountAmount > 0">
                    <span class="text-[10.5px] text-emerald-700 font-semibold" x-text="'Hemat Rp ' + formatRp(discountAmount) + (discount.code ? ' (' + discount.code + ')' : '')"></span>
                </template>
            </div>
            <div class="text-right">
                <template x-if="discountAmount > 0">
                    <div class="text-[11px] text-gray-400 line-through leading-tight">Rp<span x-text="formatRp(subtotal)"></span></div>
                </template>
                <p class="text-[22px] font-bold text-[#df5826]">Rp<span x-text="formatRp(grandTotal)"></span></p>
            </div>
        </div>

        <div class="p-5 space-y-4 overflow-y-auto flex-1 min-h-0">
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-[10px] border border-[#e6e5e0] bg-[#f8f9fa] px-3 py-2">
                <div class="min-w-0 text-[12px] font-semibold text-[#111827]">
                    <span x-text="channelMeta().label"></span>
                    <span x-show="isMerchantOrder && merchantOrderCode" class="ml-1 break-all font-medium text-[#53565a]" x-text="merchantOrderCode"></span>
                </div>
                <button type="button" @click="paymentModal.show = false" :disabled="paymentPending" class="text-[11px] font-semibold text-[#b84218] hover:underline">Ubah pesanan</button>
            </div>

            @can('manage-branch-tables')
            <div x-show="fulfillmentType === 'DINE_IN' && tablesCount === 0" class="bg-[#fff6f0] border border-[#f5d5c6] rounded-[12px] p-3.5 flex items-center justify-between gap-3">
                <div class="text-[11.5px] text-[#1e211f]">
                    <p class="font-bold text-[#df5826]">Meja Belum Tersedia</p>
                    <p class="text-[#53565a]">Tambahkan meja untuk pesanan Dine-in.</p>
                </div>
                <button type="button" @click="tableSetupModal.show = true" class="shrink-0 bg-[#df5826] text-white px-3 py-1.5 rounded-[8px] font-semibold text-[11px]">
                    + Buat Meja
                </button>
            </div>
            @endcan

            {{-- Method --}}
            <div>
                <p class="text-[11px] font-bold text-[#53565a] uppercase tracking-wider mb-2">Metode Pembayaran</p>
                <div role="group" aria-label="Metode pembayaran" class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <template x-for="method in visiblePaymentOptions" :key="method.value">
                    <button type="button" @click="paymentModal.method = method.value; paymentModal.amountPaid = grandTotal"
                        :aria-pressed="paymentModal.method === method.value" :disabled="paymentPending"
                        :class="paymentModal.method === method.value ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826]' : 'border-[#d8dce2] bg-[#f8f9fa] text-[#53565a] hover:border-[#8b8e93]'"
                        class="py-2.5 rounded-[10px] border font-semibold text-[12px] transition text-center">
                        <i :class="'fas ' + method.icon" class="block text-base mb-1" aria-hidden="true"></i>
                        <span x-text="method.label"></span>
                    </button>
                    </template>
                </div>
            </div>

            {{-- Cash input --}}
            <template x-if="paymentModal.method === 'CASH'">
            <div>
                <p class="text-[11px] font-bold text-[#53565a] uppercase tracking-wider mb-1.5">Uang Diterima (F5)</p>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#8b8e93] font-semibold text-sm">Rp</span>
                    <input x-ref="cashInput" type="text" inputmode="numeric"
                        :value="paymentModal.amountPaid ? Number(paymentModal.amountPaid).toLocaleString('id-ID') : ''"
                        @input="formatCashInput($event)"
                        class="w-full pl-10 pr-4 py-2.5 rounded-[10px] border border-[#d8dce2] bg-[#f8f9fa] focus:bg-white focus:border-[#df5826] outline-none text-right font-bold text-[16px] text-[#111827]">
                </div>
                <div class="flex gap-1.5 mt-2 flex-wrap">
                    <button type="button" @click="paymentModal.amountPaid = grandTotal"
                        class="text-[11px] bg-[#fff6f0] border border-[#f5d5c6] text-[#df5826] hover:bg-[#ffece0] px-2.5 py-1 rounded-[7px] font-bold transition cursor-pointer">
                        Uang Pas
                    </button>
                    <template x-for="quick in smartQuickCash" :key="quick">
                    <button type="button" @click="paymentModal.amountPaid = quick"
                        class="text-[11px] bg-[#f8f9fa] hover:bg-[#fff6f0] border border-[#d8dce2] hover:border-[#df5826] text-[#53565a] hover:text-[#df5826] px-2.5 py-1 rounded-[7px] font-semibold transition cursor-pointer"
                        x-text="'Rp' + formatRp(quick)"></button>
                    </template>
                </div>
                <div x-show="paymentModal.amountPaid >= grandTotal" x-cloak class="mt-3 bg-[#eaf7ef] border border-[#bfe5cd] rounded-[10px] p-3 flex items-center justify-between">
                    <span class="text-[12px] text-[#1e211f] font-medium">Kembalian</span>
                    <span class="text-[15px] font-bold text-[#289e5c]">Rp<span x-text="formatRp(paymentModal.amountPaid - grandTotal)"></span></span>
                </div>
            </div>
            </template>

            <p x-show="paymentModal.method === 'OTHER' && isMerchantOrder" role="status" class="rounded-lg bg-[#f8f9fa] p-3 text-xs text-[#53565a]">
                Konfirmasi setelah pembayaran terlihat di aplikasi merchant. Transaksi ini dicatat sebagai nontunai.
            </p>

            {{-- QRIS --}}
            <template x-if="paymentModal.method === 'QRIS'">
            <div class="text-center py-2 bg-[#f8f9fa] rounded-[12px] border border-[#d8dce2] p-3">
                @if($staticQrisUrl)
                    <img src="{{ $staticQrisUrl }}" alt="Kode QRIS outlet" class="w-full max-w-52 bg-white object-contain mx-auto">
                @else
                    <p class="text-xs text-[#53565a]">Gunakan QRIS fisik di meja kasir.</p>
                @endif
                <p class="text-xs text-[#53565a] mt-2">Cocokkan nominal dana masuk di aplikasi merchant sebelum konfirmasi.</p>
            </div>
            </template>

            <div class="flex gap-2 pt-1">
                <button type="button" @click="paymentModal.show = false"
                    class="px-4 py-3 rounded-[10px] border border-[#d8dce2] text-[12px] font-semibold text-[#53565a] hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="button" @click="confirmPayment()"
                    :disabled="paymentPending || !canPay()"
                    :class="canPay() ? 'bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] text-white shadow-sm' : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                    class="flex-1 py-3 rounded-[10px] font-semibold text-[13px] transition">
                    <span x-text="paymentPending ? 'Memproses...' : 'Konfirmasi & Buat Pesanan'"></span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- SUCCESS SCREEN                                             --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="successScreen.show" x-cloak x-transition
    class="fixed inset-0 z-50 bg-[#1e211f]/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-[#e6e5e0] rounded-[24px] p-8 max-w-sm w-full text-center shadow-2xl">
        <div class="w-16 h-16 rounded-full bg-[#eaf7ef] text-[#289e5c] flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-check text-3xl"></i>
        </div>
        <p class="text-[12px] font-bold text-[#289e5c] uppercase tracking-wider mb-1">Transaksi Berhasil</p>
        <template x-if="successScreen.isOffline">
        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10.5px] font-bold mb-2">
            <i class="fas fa-cloud-upload-alt"></i>
            <span>Disimpan Offline • Menunggu Sinkronisasi</span>
        </div>
        </template>
        <p class="text-[28px] font-bold text-[#111827] mb-3">Rp<span x-text="formatRp(successScreen.total)"></span></p>
        <template x-if="successScreen.change > 0">
        <div class="bg-[#fff6f0] border border-[#f5d5c6] rounded-[12px] px-5 py-2.5 inline-block mb-5">
            <p class="text-[11px] text-[#53565a]">Kembalian Pelanggan</p>
            <p class="text-[18px] font-bold text-[#df5826]">Rp<span x-text="formatRp(successScreen.change)"></span></p>
        </div>
        </template>
        <div class="grid grid-cols-2 gap-2 mt-3">
            <button type="button" :disabled="!canPrintSuccessReceipt()" @click="printReceipt('customer')" class="py-2.5 px-3 bg-[#f8f9fa] hover:bg-gray-200 border border-[#d8dce2] rounded-[10px] text-[12px] font-semibold text-[#111827] transition flex items-center justify-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas fa-receipt text-[#df5826]"></i> Struk Pelanggan
            </button>
            <button type="button" :disabled="!canPrintSuccessReceipt()" @click="printReceipt('kitchen')" class="py-2.5 px-3 bg-[#f8f9fa] hover:bg-gray-200 border border-[#d8dce2] rounded-[10px] text-[12px] font-semibold text-[#111827] transition flex items-center justify-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas fa-utensils text-[#059669]"></i> Tiket Dapur
            </button>
        </div>
        <div class="flex gap-2 justify-center mt-2.5">
            <button type="button" :disabled="!canPrintSuccessReceipt()" @click="printAll()" class="w-2/5 py-2.5 px-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-[10px] text-[11px] font-bold transition flex items-center justify-center gap-1 disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas fa-print"></i> Cetak Semua
            </button>
            <button type="button" @click="newOrder()" class="flex-1 py-2.5 px-3 bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] rounded-[10px] text-white text-[12px] font-bold shadow-sm transition hover:opacity-95">
                Pesanan Baru
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- OFFLINE QUEUE & SYNC MODAL                                  --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="offlineQueueModal.show" x-cloak x-transition
    class="fixed inset-0 z-50 bg-[#1e211f]/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-[#e6e5e0] rounded-[24px] p-6 max-w-lg w-full shadow-2xl relative"
         @click.outside="offlineQueueModal.show = false">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <h3 class="text-[18px] font-bold text-[#111827] leading-tight">Antrean Transaksi Offline</h3>
                <p class="text-[12px] text-[#53565a] mt-0.5">
                    Transaksi offline tersimpan aman di browser ini dan disinkronkan berurutan saat online.
                </p>
            </div>
            <button type="button" @click="offlineQueueModal.show = false"
                    class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center shrink-0">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <template x-if="offlineNeedsReauth">
            <div class="mb-4 p-3 rounded-[12px] bg-red-50 border border-red-200 text-red-900 text-[12px] flex items-start justify-between gap-3">
                <div>
                    <p class="font-bold">Sesi login telah berakhir</p>
                    <p class="text-[11px] text-red-700 mt-0.5">Buka halaman login di tab baru, masuk kembali, lalu tekan Sinkronkan Sekarang.</p>
                </div>
                <a href="{{ route('login') }}" target="_blank" rel="noopener"
                   class="px-2.5 py-1.5 rounded-[8px] bg-red-600 text-white text-[11px] font-bold shrink-0 hover:bg-red-700">
                    Login Ulang
                </a>
            </div>
        </template>

        <div class="max-h-[300px] overflow-y-auto space-y-2 mb-4 pr-1">
            <template x-if="offlineQueue.length === 0">
                <div class="py-8 text-center text-[12px] text-[#8b8e93]">
                    Semua transaksi offline sudah tersinkronisasi ke server.
                </div>
            </template>
            <template x-for="item in offlineQueue" :key="item.request_id">
                <div class="p-3 rounded-[12px] border border-[#e6e5e0] bg-[#fafaf8] flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-[12px] font-bold text-[#111827]" x-text="item.local_receipt_no"></span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                  :class="item.status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'"
                                  x-text="item.status === 'failed' ? 'Gagal Validasi' : 'Menunggu'"></span>
                        </div>
                        <p class="text-[11px] text-[#53565a] mt-0.5">
                            <span x-text="item.summary?.customer_name || 'Walk-in'"></span> •
                            <span x-text="item.summary?.payment_method || 'CASH'"></span> •
                            <span class="font-bold text-[#111827]" x-text="'Rp' + formatRp(item.summary?.total || 0)"></span>
                        </p>
                        <template x-if="item.last_error">
                            <p class="text-[10.5px] text-red-600 mt-1 break-words" x-text="item.last_error"></p>
                        </template>
                    </div>
                    <button type="button"
                            x-show="item.receipt"
                            @click="printOfflineReceipt({ ...item.receipt, local_receipt_no: item.local_receipt_no }, 'customer')"
                            class="px-2.5 py-1.5 rounded-[8px] bg-white border border-[#d8dce2] hover:bg-gray-100 text-[11px] font-semibold text-[#111827] shrink-0">
                        <i class="fas fa-print"></i> Struk
                    </button>
                </div>
            </template>
        </div>

        <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#e6e5e0]">
            <span class="text-[11px] font-semibold" :class="isOnline ? 'text-emerald-700' : 'text-amber-700'"
                  x-text="isOnline ? 'Koneksi Online • Siap sinkronisasi' : 'Sedang Offline • Menunggu koneksi'"></span>
            <button type="button"
                    @click="syncOfflineQueue()"
                    :disabled="!isOnline || offlineSyncing || offlineQueue.length === 0"
                    class="py-2 px-4 rounded-[10px] bg-gradient-to-b from-[#f06428] to-[#df5826] text-white text-[12px] font-bold shadow-sm disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                <i class="fas" :class="offlineSyncing ? 'fa-spinner fa-spin' : 'fa-sync-alt'"></i>
                <span x-text="offlineSyncing ? 'Menyinkronkan...' : 'Sinkronkan Sekarang'"></span>
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- OPEN BILL CONFIRMATION MODAL                                --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="openBillConfirmModal.show" x-cloak x-transition
    class="fixed inset-0 z-50 bg-[#1e211f]/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-[#e6e5e0] rounded-[24px] p-6 max-w-sm w-full text-center shadow-2xl relative"
         @click.outside="openBillConfirmModal.show = false">
        
        <div class="w-14 h-14 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center mx-auto mb-3.5 shadow-xs">
            <i class="fas fa-bookmark text-2xl"></i>
        </div>

        <h3 class="text-[18px] font-bold text-[#111827] leading-tight mb-1"
            x-text="recalledOrderId ? 'Perbarui Open Bill Ini?' : 'Jadikan Pesanan Open Bill?'"></h3>
        
        <p class="text-[12px] text-[#53565a] mb-4">
            Pesanan akan disimpan sebagai tagihan berjalan (belum lunas) dan dapat ditambah menu atau dibayar nanti.
        </p>

        <!-- Summary Info Box -->
        <div class="bg-[#fffbf5] border border-amber-200 rounded-[12px] p-3.5 text-left mb-4 space-y-2 text-[12px]">
            <div class="flex items-center justify-between">
                <span class="text-[#53565a]">Tipe / Meja:</span>
                <span class="font-bold text-[#111827] bg-white px-2 py-0.5 rounded border border-amber-200"
                      x-text="fulfillmentType === 'DINE_IN' ? (selectedTable || 'Tanpa Meja / Walk-in') : (fulfillmentType === 'TAKEAWAY' ? 'Takeaway (Bungkus)' : 'Delivery')"></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-[#53565a]">Pelanggan:</span>
                <span class="font-semibold text-[#111827]" x-text="customerName || 'Walk-in Customer'"></span>
            </div>
            <div class="flex items-center justify-between border-t border-amber-200/60 pt-2">
                <span class="font-bold text-[#111827]">Total Tagihan:</span>
                <span class="font-black text-[#df5826] text-[15px]">Rp<span x-text="formatRp(subtotal)"></span></span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <button type="button" @click="openBillConfirmModal.show = false"
                class="py-2.5 px-3 rounded-[10px] border border-[#d8dce2] bg-gray-100 hover:bg-gray-200 text-[#53565a] text-[12px] font-semibold transition">
                Batal
            </button>
            <button type="button" @click="executeHoldCart()" :disabled="paymentPending"
                class="py-2.5 px-3 rounded-[10px] bg-gradient-to-b from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white text-[12px] font-bold shadow-sm transition flex items-center justify-center gap-1.5 disabled:opacity-50">
                <i class="fas fa-check" x-show="!paymentPending"></i>
                <i class="fas fa-spinner fa-spin" x-show="paymentPending" x-cloak></i>
                <span x-text="paymentPending ? 'Menyimpan...' : (recalledOrderId ? 'Ya, Update' : 'Ya, Open Bill')"></span>
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- PENGATURAN PRINTER MODAL (DIRECT THERMAL ESC/POS)           --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="printerModal.show" x-cloak x-transition
     class="fixed inset-0 z-[75] bg-[#1e211f]/75 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white border border-[#e6e5e0] rounded-t-[24px] sm:rounded-[24px] max-w-md w-full max-h-[92dvh] sm:max-h-[90dvh] shadow-2xl relative flex flex-col overflow-hidden"
         @click.outside="printerModal.show = false">
        <div class="flex items-start justify-between gap-3 px-5 pt-5 pb-3.5 border-b border-[#f1f3f5] shrink-0">
            <div>
                <h3 class="text-[18px] font-bold text-[#111827] leading-tight">Pengaturan Printer Kasir</h3>
                <p class="text-[12px] text-[#53565a] mt-0.5">
                    Cetak struk langsung ke printer thermal tanpa dialog Android Print Spooler.
                </p>
            </div>
            <button type="button" @click="printerModal.show = false"
                    class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center shrink-0 cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 py-4">
        {{-- Connection Status --}}
        <div :class="printerStatus.connected ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-[#f8f9fa] border-[#e6e5e0] text-[#1e211f]'"
             class="rounded-[14px] border p-3.5 mb-4 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="printerStatus.connected ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                    <span class="text-[13px] font-bold truncate"
                          x-text="printerStatus.connected ? (printerStatus.deviceName || 'Printer Terhubung') : 'Belum Terhubung (Mode Browser Print)'"></span>
                </div>
                <p class="text-[11px] opacity-80 mt-0.5"
                   x-text="printerStatus.connected
                       ? ('Terhubung via ' + (printerStatus.transport === 'bluetooth' ? 'Bluetooth BLE' : 'Kabel USB (WebUSB)'))
                       : 'Hubungkan Bluetooth BLE atau kabel USB OTG untuk cetak 1-klik.'"></p>
            </div>
            <button type="button"
                    x-show="printerStatus.connected"
                    @click="disconnectPrinter()"
                    :disabled="printerModal.busy"
                    class="px-2.5 py-1.5 rounded-[8px] bg-white border border-red-200 text-red-600 text-[11px] font-bold hover:bg-red-50 shrink-0 cursor-pointer">
                Putus
            </button>
        </div>

        {{-- Error / Diagnostic Box --}}
        <div x-show="printerModal.error" x-cloak class="mb-4 rounded-[12px] border border-red-200 bg-red-50 p-3 text-[11.5px] text-red-800 leading-snug" x-text="printerModal.error"></div>

        {{-- Connect Buttons --}}
        <div class="grid grid-cols-2 gap-2.5 mb-4">
            <button type="button"
                    @click="connectBluetoothPrinter()"
                    :disabled="printerModal.busy"
                    class="py-2.5 px-3 rounded-[12px] border border-[#df5826] bg-[#fff6f0] hover:bg-[#ffecdf] text-[#df5826] text-[12px] font-bold flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                <i class="fab fa-bluetooth-b"></i>
                <span>Scan Bluetooth BLE</span>
            </button>
            <button type="button"
                    @click="connectUsbPrinter()"
                    :disabled="printerModal.busy"
                    class="py-2.5 px-3 rounded-[12px] border border-[#d8dce2] bg-white hover:bg-gray-50 text-[#111827] text-[12px] font-bold flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                <i class="fas fa-usb"></i>
                <span>Hubungkan USB OTG</span>
            </button>
        </div>

        {{-- Paper Size --}}
        <div class="mb-4">
            <label class="block text-[12px] font-bold text-[#111827] mb-1.5">Ukuran Kertas Thermal</label>
            <div class="grid grid-cols-2 gap-2">
                <button type="button"
                        @click="updatePrinterSettings({ paperWidth: '58mm' })"
                        :class="printerStatus.settings.paperWidth === '58mm' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826] font-bold' : 'border-[#e6e5e0] bg-white text-[#53565a]'"
                        class="py-2 px-3 rounded-[10px] border text-[12px] cursor-pointer">
                    58mm (32 karakter)
                </button>
                <button type="button"
                        @click="updatePrinterSettings({ paperWidth: '80mm' })"
                        :class="printerStatus.settings.paperWidth === '80mm' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826] font-bold' : 'border-[#e6e5e0] bg-white text-[#53565a]'"
                        class="py-2 px-3 rounded-[10px] border text-[12px] cursor-pointer">
                    80mm (48 karakter)
                </button>
            </div>
        </div>

        {{-- Toggles --}}
        <div class="space-y-2.5 mb-4 rounded-[14px] border border-[#e6e5e0] bg-[#fafaf8] p-3.5 text-[12px]">
            <label class="flex items-center justify-between gap-3 cursor-pointer">
                <span class="font-medium text-[#111827]">Auto-Print setelah pembayaran lunas</span>
                <input type="checkbox" :checked="printerStatus.settings.autoPrint"
                       @change="updatePrinterSettings({ autoPrint: $event.target.checked })"
                       class="rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
            </label>
            <label class="flex items-center justify-between gap-3 cursor-pointer">
                <span class="font-medium text-[#111827]">Auto-Cut kertas setelah cetak</span>
                <input type="checkbox" :checked="printerStatus.settings.autoCut"
                       @change="updatePrinterSettings({ autoCut: $event.target.checked })"
                       class="rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
            </label>
            <label class="flex items-center justify-between gap-3 cursor-pointer">
                <span class="font-medium text-[#111827]">Buka Laci Kasir (Cash Drawer) saat Tunai</span>
                <input type="checkbox" :checked="printerStatus.settings.openDrawer"
                       @change="updatePrinterSettings({ openDrawer: $event.target.checked })"
                       class="rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
            </label>
        </div>

        {{-- SPP & Auto-Reconnect Guidance --}}
        <div class="rounded-[12px] border border-[#e6e5e0] bg-[#fafaf8] p-3 mb-4 text-[11px] text-[#53565a] space-y-2 leading-relaxed">
            <p>
                <i class="fas fa-circle-info text-[#df5826] mr-1"></i>
                Jika printer Bluetooth tidak muncul (hanya mendukung <strong>Bluetooth Classic / SPP</strong>), hubungkan langsung lewat <strong>Kabel USB OTG</strong> — cukup 1x hubungkan dan otomatis tersambung di semua halaman.
            </p>
            <div class="border-t border-[#e6e5e0] pt-2">
                <p class="font-bold text-[#111827] mb-1">Agar Bluetooth BLE 1x Connect di Semua Halaman (Opsional):</p>
                <ol class="list-decimal list-inside space-y-0.5 text-[10.5px]">
                    <li>Klik tombol <strong>Buka Chrome Experiments</strong> di bawah (jika Chrome memblokir tab baru, link otomatis disalin — tinggal Paste di tab baru).</li>
                    <li>Ubah <em>"Use the new permissions backend for Web Bluetooth"</em> menjadi <strong>Enabled</strong>.</li>
                    <li>Tekan tombol <strong>Relaunch</strong> di pojok kanan bawah Chrome.</li>
                </ol>
                <a href="chrome://flags/#enable-web-bluetooth-new-permissions-backend"
                   target="_blank"
                   rel="noopener"
                   @click="copyChromeBluetoothFlag()"
                   class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-[8px] border border-[#d8dce2] bg-white hover:bg-gray-50 text-[#111827] text-[11px] font-bold cursor-pointer no-underline">
                    <i class="fas" :class="printerModal.flagCopied ? 'fa-check text-emerald-600' : 'fa-external-link-alt text-[#df5826]'"></i>
                    <span x-text="printerModal.flagCopied ? 'Dibuka / Disalin! Paste di Tab Baru jika Terblokir' : 'Buka Chrome Experiments'"></span>
                </a>
            </div>
        </div>

        </div>

        {{-- Footer Actions --}}
        <div class="flex items-center gap-2.5 px-5 py-3.5 border-t border-[#f1f3f5] bg-white shrink-0">
            <button type="button"
                    @click="testDirectPrint()"
                    :disabled="!printerStatus.connected || printerModal.busy"
                    class="flex-1 py-2.5 px-4 rounded-[10px] bg-gradient-to-b from-[#f06428] to-[#df5826] text-white text-[12.5px] font-bold shadow-sm disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer inline-flex items-center justify-center gap-2">
                <i class="fas" :class="printerModal.busy ? 'fa-spinner fa-spin' : 'fa-print'"></i>
                <span x-text="printerModal.busy ? 'Mengirim...' : 'Test Print Struk'"></span>
            </button>
            <button type="button" @click="printerModal.show = false"
                    class="py-2.5 px-4 rounded-[10px] border border-[#d8dce2] bg-white hover:bg-gray-50 text-[#53565a] text-[12.5px] font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- OPEN BILL SUCCESS MODAL                                     --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="openBillSuccessModal.show" x-cloak x-transition
    class="fixed inset-0 z-[70] bg-[#1e211f]/70 backdrop-blur-sm flex items-center justify-center p-4"
    @keydown.escape.window="closeOpenBillSuccessModal()">
    <div class="bg-white border border-[#e6e5e0] rounded-[24px] p-6 max-w-sm w-full text-center shadow-2xl relative"
         @click.outside="closeOpenBillSuccessModal()">
        
        <!-- Close Button (X) Top-Right -->
        <button type="button" 
                @click="closeOpenBillSuccessModal()" 
                class="absolute top-4 right-4 w-7 h-7 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition cursor-pointer"
                title="Tutup">
            <i class="fas fa-times text-xs"></i>
        </button>

        <div class="w-14 h-14 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center mx-auto mb-3.5 shadow-xs">
            <i class="fas fa-bookmark text-2xl"></i>
        </div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200"
              x-text="openBillSuccessModal.updated ? 'Open Bill Diperbarui' : 'Open Bill Tersimpan'"></span>
        
        <h3 class="text-[20px] font-bold text-[#111827] mt-2 mb-1" x-text="openBillSuccessModal.table"></h3>
        <p class="text-[12.5px] text-[#53565a] mb-4">
            Tagihan Sementara: <strong class="text-[#df5826] text-[15px]">Rp<span x-text="formatRp(openBillSuccessModal.total)"></span></strong>
        </p>

        <div class="space-y-2 mt-2">
            <button type="button" @click="printKitchenTicket(openBillSuccessModal.orderId); closeOpenBillSuccessModal()"
                class="w-full py-2.5 px-4 bg-[#059669] hover:bg-[#047857] text-white rounded-[10px] text-[12px] font-bold transition flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                <i class="fas fa-utensils"></i> Cetak Tiket Dapur / Bar
            </button>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="printTempBill(openBillSuccessModal.orderId); closeOpenBillSuccessModal()"
                    class="py-2.5 px-3 bg-[#f8f9fa] hover:bg-gray-100 border border-[#d8dce2] text-[#111827] rounded-[10px] text-[11.5px] font-semibold transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-receipt text-[#df5826]"></i> Bill Sementara
                </button>
                <button type="button" @click="closeOpenBillSuccessModal()"
                    class="py-2.5 px-3 bg-gray-100 hover:bg-gray-200 text-[#53565a] rounded-[10px] text-[11.5px] font-semibold transition cursor-pointer">
                    Tutup (Selesai)
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- TABLE SETUP CONTEXTUAL MODAL                               --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="tableSetupModal.show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div x-show="tableSetupModal.show" x-transition.opacity class="absolute inset-0 bg-[#1e211f]/50 backdrop-blur-sm" @click="tableSetupModal.show = false"></div>

    <div x-show="tableSetupModal.show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="bg-white border border-[#e6e5e0] rounded-[20px] w-full max-w-sm shadow-2xl relative z-10 overflow-hidden flex flex-col">

        <div class="p-4 border-b border-[#e6e5e0] flex items-center justify-between bg-[#fcfcfd]">
            <h3 class="font-bold text-[15px] text-[#111827]">Tambah Meja Baru</h3>
            <button type="button" @click="tableSetupModal.show = false" class="w-7 h-7 flex items-center justify-center text-[#8b8e93] hover:text-[#111827] rounded-full">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div class="p-5 space-y-3">
            <label class="block text-[11.5px] font-semibold text-[#53565a]">Nama / Nomor Meja</label>
            <input type="text" x-model="tableSetupModal.name"
                class="w-full px-3.5 py-2.5 border border-[#d8dce2] bg-[#f8f9fa] focus:bg-white focus:border-[#df5826] rounded-[10px] outline-none font-semibold text-[14px] text-[#111827]"
                placeholder="Contoh: 04 atau Meja 04" @keydown.enter="submitTableSetup()">
        </div>

        <div class="p-4 bg-[#fcfcfd] border-t border-[#e6e5e0]">
            <button type="button" @click="submitTableSetup()" :disabled="!tableSetupModal.name || tableSetupModal.loading"
                class="w-full bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] text-white font-semibold py-2.5 rounded-[10px] text-[12.5px] shadow-sm transition disabled:opacity-50">
                <span x-show="!tableSetupModal.loading">Simpan Meja</span>
                <span x-show="tableSetupModal.loading">Memproses...</span>
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- DISCOUNT & VOUCHER MODAL (Figma Screen 2)                   --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="discountModal.show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div x-show="discountModal.show" x-transition.opacity class="absolute inset-0 bg-[#1e211f]/60 backdrop-blur-sm" @click="discountModal.show = false"></div>

    <div x-show="discountModal.show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="bg-white border border-[#e6e5e0] rounded-[20px] w-full max-w-lg shadow-2xl relative z-10 overflow-hidden flex flex-col max-h-[90vh]">

        {{-- Header --}}
        <div class="p-4 px-5 border-b border-[#e6e5e0] flex items-center justify-between bg-white">
            <div>
                <h3 class="font-bold text-[16px] text-[#111827] leading-tight">Diskon &amp; Voucher Promo</h3>
                <p class="text-[11.5px] text-[#7f837e] mt-0.5">Subtotal: <strong class="text-[#111827]">Rp<span x-text="formatRp(subtotal)"></span></strong></p>
            </div>
            <button type="button" @click="discountModal.show = false" class="w-8 h-8 flex items-center justify-center text-[#8b8e93] hover:text-[#111827] rounded-full transition cursor-pointer">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        {{-- Segmented Tabs --}}
        <div class="p-3 px-5 bg-white border-b border-[#e6e5e0]">
            <div class="bg-[#f3f4f6] p-[3px] rounded-[11px] grid grid-cols-3 gap-[3px]">
                <button type="button" @click="discountModal.tab = 'preset'"
                    :class="discountModal.tab === 'preset' ? 'bg-white text-[#111827] font-bold shadow-xs' : 'text-[#53565a] hover:text-[#111827] font-semibold'"
                    class="py-2 px-2 rounded-[9px] text-[11.5px] transition text-center flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-percent text-[10px] text-emerald-700"></i>
                    <span>Quick Discount</span>
                </button>
                <button type="button" @click="discountModal.tab = 'manual'"
                    :class="discountModal.tab === 'manual' ? 'bg-white text-[#111827] font-bold shadow-xs' : 'text-[#53565a] hover:text-[#111827] font-semibold'"
                    class="py-2 px-2 rounded-[9px] text-[11.5px] transition text-center flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-pencil-alt text-[10px]"></i>
                    <span>Manual</span>
                </button>
                <button type="button" @click="discountModal.tab = 'voucher'"
                    :class="discountModal.tab === 'voucher' ? 'bg-white text-[#111827] font-bold shadow-xs' : 'text-[#53565a] hover:text-[#111827] font-semibold'"
                    class="py-2 px-2 rounded-[9px] text-[11.5px] transition text-center flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-ticket-alt text-[10px]"></i>
                    <span>Voucher Code</span>
                </button>
            </div>
        </div>

        {{-- Tab Content --}}
        <div class="p-5 overflow-y-auto flex-1 min-h-0 space-y-4">
            
            {{-- TAB 1: QUICK DISCOUNT (Figma 3x2 Grid) --}}
            <div x-show="discountModal.tab === 'preset'" class="space-y-3">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 sm:gap-2.5">
                    {{-- 1. 5% Discount --}}
                    <button type="button" @click="applyQuickDiscount('percentage', 5, '5% Discount')"
                        class="p-3 rounded-[12px] border border-[#e6e5e0] hover:border-[#059669] bg-white hover:bg-[#e8f8f0]/40 text-left transition shadow-2xs flex flex-col justify-between gap-2.5 group cursor-pointer">
                        <div class="w-8 h-7 rounded-[7px] bg-[#e6f4ea] text-[#137333] flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-percent text-[10px]"></i>
                        </div>
                        <div>
                            <span class="font-bold text-[12.5px] text-[#111827] group-hover:text-[#065f46] block leading-tight">5% Discount</span>
                            <span class="text-[10px] text-[#8b8e93] font-medium mt-0.5 block" x-text="'Hemat Rp' + formatRp(Math.round((subtotal * 5)/100))">Hemat Rp8.030</span>
                        </div>
                    </button>

                    {{-- 2. 10% Discount --}}
                    <button type="button" @click="applyQuickDiscount('percentage', 10, '10% Discount')"
                        class="p-3 rounded-[12px] border border-[#e6e5e0] hover:border-[#059669] bg-white hover:bg-[#e8f8f0]/40 text-left transition shadow-2xs flex flex-col justify-between gap-2.5 group cursor-pointer">
                        <div class="w-8 h-7 rounded-[7px] bg-[#e6f4ea] text-[#137333] flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-percent text-[10px]"></i>
                        </div>
                        <div>
                            <span class="font-bold text-[12.5px] text-[#111827] group-hover:text-[#065f46] block leading-tight">10% Discount</span>
                            <span class="text-[10px] text-[#8b8e93] font-medium mt-0.5 block" x-text="'Hemat Rp' + formatRp(Math.round((subtotal * 10)/100))">Hemat Rp16.060</span>
                        </div>
                    </button>

                    {{-- 3. 15% Discount --}}
                    <button type="button" @click="applyQuickDiscount('percentage', 15, '15% Discount')"
                        class="p-3 rounded-[12px] border border-[#e6e5e0] hover:border-[#059669] bg-white hover:bg-[#e8f8f0]/40 text-left transition shadow-2xs flex flex-col justify-between gap-2.5 group cursor-pointer">
                        <div class="w-8 h-7 rounded-[7px] bg-[#e6f4ea] text-[#137333] flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-percent text-[10px]"></i>
                        </div>
                        <div>
                            <span class="font-bold text-[12.5px] text-[#111827] group-hover:text-[#065f46] block leading-tight">15% Discount</span>
                            <span class="text-[10px] text-[#8b8e93] font-medium mt-0.5 block" x-text="'Hemat Rp' + formatRp(Math.round((subtotal * 15)/100))">Hemat Rp24.090</span>
                        </div>
                    </button>

                    {{-- 4. Rp5.000 --}}
                    <button type="button" @click="applyQuickDiscount('fixed', 5000, 'Rp5.000')"
                        class="p-3 rounded-[12px] border border-[#e6e5e0] hover:border-[#059669] bg-white hover:bg-[#e8f8f0]/40 text-left transition shadow-2xs flex flex-col justify-between gap-2.5 group cursor-pointer">
                        <div class="w-8 h-7 rounded-[7px] bg-[#e6f4ea] text-[#137333] flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-money-bill-wave text-[10px]"></i>
                        </div>
                        <div>
                            <span class="font-bold text-[12.5px] text-[#111827] group-hover:text-[#065f46] block leading-tight">Rp5.000</span>
                            <span class="text-[10px] text-[#8b8e93] font-medium mt-0.5 block">Potongan Rp5.000</span>
                        </div>
                    </button>

                    {{-- 5. Rp25.000 --}}
                    <button type="button" @click="applyQuickDiscount('fixed', 25000, 'Rp25.000')"
                        class="p-3 rounded-[12px] border border-[#e6e5e0] hover:border-[#059669] bg-white hover:bg-[#e8f8f0]/40 text-left transition shadow-2xs flex flex-col justify-between gap-2.5 group cursor-pointer">
                        <div class="w-8 h-7 rounded-[7px] bg-[#e6f4ea] text-[#137333] flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-money-bill-wave text-[10px]"></i>
                        </div>
                        <div>
                            <span class="font-bold text-[12.5px] text-[#111827] group-hover:text-[#065f46] block leading-tight">Rp25.000</span>
                            <span class="text-[10px] text-[#8b8e93] font-medium mt-0.5 block">Potongan Rp25.000</span>
                        </div>
                    </button>

                    {{-- 6. Rp30.000 --}}
                    <button type="button" @click="applyQuickDiscount('fixed', 30000, 'Rp30.000')"
                        class="p-3 rounded-[12px] border border-[#e6e5e0] hover:border-[#059669] bg-white hover:bg-[#e8f8f0]/40 text-left transition shadow-2xs flex flex-col justify-between gap-2.5 group cursor-pointer">
                        <div class="w-8 h-7 rounded-[7px] bg-[#e6f4ea] text-[#137333] flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-money-bill-wave text-[10px]"></i>
                        </div>
                        <div>
                            <span class="font-bold text-[12.5px] text-[#111827] group-hover:text-[#065f46] block leading-tight">Rp30.000</span>
                            <span class="text-[10px] text-[#8b8e93] font-medium mt-0.5 block">Potongan Rp30.000</span>
                        </div>
                    </button>
                </div>

                {{-- Applied discount indicator inside modal --}}
                <div x-show="discountAmount > 0" class="pt-2">
                    <div class="p-2.5 px-3 bg-[#e8f8f0] border border-[#a7f3d0] rounded-[10px] flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-[#065f46]" x-text="'Diskon Aktif: ' + (discount.code || discount.reason || 'Diskon')"></span>
                            <span class="text-xs font-black text-[#059669]" x-text="'-Rp' + formatRp(discountAmount)"></span>
                        </div>
                        <button type="button" @click="removeDiscount()" class="text-xs text-red-600 hover:text-red-700 font-bold hover:underline cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>

            {{-- TAB 2: MANUAL INPUT --}}
            <div x-show="discountModal.tab === 'manual'" class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold text-[#53565a] uppercase tracking-wider mb-2">Tipe Diskon</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="discountModal.manualType = 'percentage'"
                            :class="discountModal.manualType === 'percentage' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826] font-bold' : 'border-[#d8dce2] bg-[#f8f9fa] text-[#53565a] font-medium'"
                            class="py-2.5 rounded-xl border text-[12px] transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fas fa-percent text-xs"></i>
                            <span>Persentase (%)</span>
                        </button>
                        <button type="button" @click="discountModal.manualType = 'fixed'"
                            :class="discountModal.manualType === 'fixed' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826] font-bold' : 'border-[#d8dce2] bg-[#f8f9fa] text-[#53565a] font-medium'"
                            class="py-2.5 rounded-xl border text-[12px] transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fas fa-coins text-xs"></i>
                            <span>Nominal Tetap (Rp)</span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-[#53565a] uppercase tracking-wider mb-1.5"
                           x-text="discountModal.manualType === 'percentage' ? 'Besaran Diskon (%)' : 'Jumlah Potongan (Rp)'"></label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold text-sm"
                              x-text="discountModal.manualType === 'percentage' ? '%' : 'Rp'"></span>
                        <input type="text" inputmode="numeric"
                            :value="discountModal.manualType === 'fixed' ? (discountModal.manualValue ? Number(discountModal.manualValue).toLocaleString('id-ID') : '') : (discountModal.manualValue || '')"
                            @input="formatDiscountInput($event)"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-[#d8dce2] bg-[#f8f9fa] focus:bg-white focus:border-[#df5826] outline-none font-bold text-[15px] text-[#111827]"
                            :placeholder="discountModal.manualType === 'percentage' ? 'Contoh: 10' : 'Contoh: 15.000'">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-[#53565a] uppercase tracking-wider mb-1.5">Alasan / Catatan Diskon (Opsional)</label>
                    <input type="text" x-model="discountModal.manualReason" maxlength="100"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#d8dce2] bg-[#f8f9fa] focus:bg-white focus:border-[#df5826] outline-none text-[12.5px] text-[#111827]"
                        placeholder="Misal: Member VIP, Teman Owner, Promo Khusus">
                </div>

                {{-- Live preview calculation --}}
                <div x-show="discountModal.manualValue > 0" class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between text-[12px]">
                    <span class="text-emerald-800 font-medium">Estimasi Potongan:</span>
                    <span class="text-emerald-700 font-bold text-[13px]">
                        -Rp<span x-text="formatRp(discountModal.manualType === 'percentage' ? Math.min(subtotal, (subtotal * discountModal.manualValue)/100) : Math.min(subtotal, discountModal.manualValue))"></span>
                    </span>
                </div>

                <button type="button" @click="applyManualDiscount()" :disabled="!discountModal.manualValue || discountModal.manualValue <= 0"
                    class="w-full py-2.5 px-4 bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] text-white font-bold text-[12.5px] rounded-xl shadow-sm hover:opacity-95 transition disabled:opacity-50 cursor-pointer">
                    Terapkan Diskon Manual
                </button>
            </div>

            {{-- TAB 3: VOUCHER CODE --}}
            <div x-show="discountModal.tab === 'voucher'" class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold text-[#53565a] uppercase tracking-wider mb-1.5">Masukkan Kode Voucher Promo</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold text-sm">
                            <i class="fas fa-ticket-alt text-[#df5826]"></i>
                        </span>
                        <input type="text" x-model="discountModal.voucherCode" @input="discountModal.voucherCode = discountModal.voucherCode.toUpperCase()"
                            @keydown.enter="applyVoucherCode()"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-[#d8dce2] bg-[#f8f9fa] focus:bg-white focus:border-[#df5826] outline-none font-mono uppercase font-black text-[15px] tracking-wider text-[#111827]"
                            placeholder="Contoh: HEMAT10, KOPIASIK">
                    </div>
                    <p class="text-[10.5px] text-[#8b8e93] mt-1.5">Ketik kode kupon yang dibagikan kepada pelanggan atau promosi aktif toko.</p>
                </div>

                {{-- Voucher error alert --}}
                <div x-show="discountModal.voucherError" x-cloak class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl flex items-start gap-2">
                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5 shrink-0"></i>
                    <span x-text="discountModal.voucherError"></span>
                </div>

                <button type="button" @click="applyVoucherCode()" :disabled="!discountModal.voucherCode || discountModal.voucherLoading"
                    class="w-full py-2.5 px-4 bg-gradient-to-b from-[#f06428] to-[#df5826] border border-[#df5826] text-white font-bold text-[12.5px] rounded-xl shadow-sm hover:opacity-95 transition disabled:opacity-50 flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fas fa-spinner fa-spin" x-show="discountModal.voucherLoading" x-cloak></i>
                    <span x-text="discountModal.voucherLoading ? 'Memeriksa Voucher...' : 'Terapkan Voucher Promo'"></span>
                </button>
            </div>
        </div>

        {{-- Footer --}}
        <div class="p-3 px-5 border-t border-[#e6e5e0] bg-[#fcfcfd] flex items-center justify-between">
            <template x-if="discountAmount > 0">
                <button type="button" @click="removeDiscount(); discountModal.show = false"
                    class="text-xs text-red-600 hover:text-red-700 font-bold flex items-center gap-1.5 px-2 py-1 rounded hover:bg-red-50 transition cursor-pointer">
                    <i class="fas fa-trash-alt text-[11px]"></i>
                    <span>Hapus Diskon Aktif</span>
                </button>
            </template>
            <div x-show="discountAmount === 0"></div>
            <button type="button" @click="discountModal.show = false"
                class="px-4 py-2 rounded-xl border border-[#d8dce2] text-xs font-semibold text-[#53565a] hover:bg-gray-100 transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- ALPINE JS CONTROLLER                                        --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<script>
window.POS_INITIAL_DATA = {
    shopId: {{ (int) $shop->id }},
    registerSessionId: {{ $activeSession?->id ?? 'null' }},
    operatorTicket: @js(app(\App\Services\OutletCrewSession::class)->offlineTicket(auth()->user(), $activeSession?->id)),
    crewExpiresAt: @js(app(\App\Services\OutletCrewSession::class)->expiresAt(auth()->user())),
    outletAccount: @js(auth()->user()->role === 'outlet'),
    branchId: {{ app(\App\Services\BranchContext::class)->id((int) $shop->id) ?? 'null' }},
    shopInfo: {{ Illuminate\Support\Js::from([
        'name' => $shop->name,
        'slogan' => $shop->slogan,
        'address' => $shop->address,
        'phone' => $shop->whatsapp_number ?? $shop->phone,
        'instagram_link' => $shop->instagram_link,
        'logo_url' => $shop->logo_url,
        'receipt_header' => $shop->receipt_settings['header_text'] ?? $shop->receipt_header,
        'receipt_footer' => $shop->receipt_settings['footer_text'] ?? $shop->receipt_footer,
        'receipt_settings' => [
            'paper_width' => $shop->receipt_settings['paper_width'] ?? '58mm',
            'font_size' => $shop->receipt_settings['font_size'] ?? 'normal',
            'show_logo' => (bool) ($shop->receipt_settings['show_logo'] ?? true),
            'show_address' => (bool) ($shop->receipt_settings['show_address'] ?? true),
            'show_phone' => (bool) ($shop->receipt_settings['show_phone'] ?? true),
            'show_social' => (bool) ($shop->receipt_settings['show_social'] ?? true),
            'show_wifi' => ! empty($shop->receipt_settings['show_wifi']),
            'wifi_ssid' => $shop->receipt_settings['wifi_ssid'] ?? '',
            'wifi_password' => $shop->receipt_settings['wifi_password'] ?? '',
        ],
    ]) }},
    heldOrders: {{ Illuminate\Support\Js::from($heldOrderSummaries) }} || [],
    activeOrders: {{ Illuminate\Support\Js::from($activeQueueOrders ?? []) }} || [],
    discountSettings: {{ Illuminate\Support\Js::from($shop->discount_settings ?? [
        'is_enabled' => true,
        'allow_custom' => true,
        'presets' => [
            ['id' => 'p1', 'name' => '5%', 'type' => 'percentage', 'value' => 5],
            ['id' => 'p2', 'name' => '10%', 'type' => 'percentage', 'value' => 10],
            ['id' => 'p3', 'name' => '15%', 'type' => 'percentage', 'value' => 15],
            ['id' => 'p4', 'name' => '20%', 'type' => 'percentage', 'value' => 20],
            ['id' => 'p5', 'name' => 'Rp 5.000', 'type' => 'fixed', 'value' => 5000],
            ['id' => 'p6', 'name' => 'Rp 10.000', 'type' => 'fixed', 'value' => 10000],
        ],
    ]) }},
    tablesCount: {{ $tables->count() }} || 0,
    salesModes: @json($shop->effectiveSalesModes()),
    canManagePayments: @js(auth()->user()?->can('manage-payments') ?? false),
    staticQrisReady: @js((bool) $staticQrisReady),
    routes: {
        ordersIndex: '{{ route('admin.orders.index') }}',
        validateVoucher: '{{ route('admin.pos.vouchers.validate') }}',
        saveDiscountSettings: '{{ route('admin.pos.discount-settings.save') }}',
        holdOrder: '{{ route('admin.pos.orders.hold') }}',
        submitOrder: '{{ route('admin.pos.orders.submit') }}',
        syncOfflineOrder: '{{ route('admin.pos.orders.sync-offline') }}',
    },
};
</script>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- MODERN FLOATING TOAST NOTIFICATION                          --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div x-show="toast.show" x-cloak
     x-transition:enter="transition ease-out duration-250"
     x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
     x-transition:leave-end="opacity-0 -translate-y-3 scale-95"
     class="fixed top-4 right-4 sm:top-5 sm:right-6 z-[9999] max-w-sm w-full pointer-events-auto">
    <div :class="toast.type === 'error' ? 'bg-[#fff5f5] border-red-200 text-red-900 shadow-[0_10px_30px_rgba(239,68,68,0.15)]' : 'bg-[#f0fdf4] border-emerald-200 text-emerald-900 shadow-[0_10px_30px_rgba(16,185,129,0.15)]'"
         class="border rounded-[14px] p-3 sm:p-3.5 shadow-xl flex items-start gap-3 backdrop-blur-md">
        <div :class="toast.type === 'error' ? 'bg-red-500 text-white' : 'bg-emerald-500 text-white'"
             class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-xs shadow-xs">
            <i :class="toast.type === 'error' ? 'fas fa-exclamation' : 'fas fa-check'"></i>
        </div>
        <div class="flex-1 min-w-0 pt-0.5">
            <p class="text-[12.5px] font-bold leading-tight" x-text="toast.type === 'error' ? 'Pemberitahuan' : 'Sukses'"></p>
            <p class="text-[11.5px] text-gray-700 mt-0.5 leading-snug break-words" x-text="toast.message"></p>
        </div>
        <button type="button" @click="toast.show = false" class="text-gray-400 hover:text-gray-600 text-xs p-1 cursor-pointer">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

<x-order-notification />
<script>
    window.SHOP_ID = {{ $shop->id ?? 'null' }};
</script>
</div></div>
</body>
</html>
