@extends('Admin.Users.layout')

@section('pageTitle', 'Pelanggan')

@section('content')
    @php
        $timezone = config('attendance.timezone');
        $pageCustomers = $customers->getCollection();
        $pagePurchasesCount = (int) $pageCustomers->sum('purchase_count');
        $pageTotalSpent = (float) $pageCustomers->sum('total_spent');
        $outletPayload = $outlets->map(fn ($o) => [
            'id' => (string) $o->id,
            'name' => $o->name.($o->is_active ? '' : ' (nonaktif)'),
            'is_active' => (bool) $o->is_active,
        ])->values();
    @endphp

    <div class="space-y-6" x-data="{
        outletOpen: false,
        outletSearch: '',
        outletId: @js((string) ($outletFilter ?? '')),
        outlets: @js($outletPayload),
        selectedOutletLabel() {
            if (!this.outletId) return 'Semua outlet';
            const found = this.outlets.find(o => o.id === String(this.outletId));
            return found ? found.name : 'Semua outlet';
        },
        filteredOutlets() {
            const q = (this.outletSearch || '').trim().toLowerCase();
            if (!q) return this.outlets;
            return this.outlets.filter(o => o.name.toLowerCase().includes(q));
        }
    }" @keydown.escape.window="outletOpen = false">

        {{-- Page Header --}}
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-[25px] font-semibold leading-tight tracking-tight text-[#111827]">Pelanggan</h1>
                <p class="mt-0.5 text-[13px] text-[#53565a]">
                    {{ $scopeName }} · Riwayat transaksi lunas
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if($isBusiness)
                    <a href="{{ route('admin.owner.dashboard') }}"
                       class="inline-flex h-[40px] items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[13px] font-semibold text-[#53565a] shadow-2xs transition hover:border-[#ffd2b8] hover:text-[#df5826]">
                        <i class="fas fa-arrow-left text-[11px]" aria-hidden="true"></i>
                        <span>Dashboard Owner</span>
                    </a>
                @elseif(auth()->user()->role === 'owner' && auth()->user()->shop?->branches_enabled)
                    <a href="{{ route('admin.owner.customers.index') }}"
                       class="inline-flex h-[40px] items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[13px] font-semibold text-[#53565a] shadow-2xs transition hover:border-[#ffd2b8] hover:text-[#df5826]">
                        <i class="fas fa-store text-[12px] text-[#df5826]" aria-hidden="true"></i>
                        <span>Pelanggan semua outlet</span>
                    </a>
                @endif
            </div>
        </header>

        {{-- KPI Cards --}}
        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="flex h-[100px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Total Pelanggan</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-users text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="flex items-baseline justify-between">
                    <span class="text-[22px] font-bold tabular-nums text-[#111827]">{{ number_format($customers->total(), 0, ',', '.') }}</span>
                    <span class="text-[11px] text-[#7f837e]">{{ $scopeName }}</span>
                </dd>
            </div>

            <div class="flex h-[100px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Transaksi (Halaman Ini)</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                        <i class="fas fa-receipt text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="flex items-baseline justify-between">
                    <span class="text-[22px] font-bold tabular-nums text-[#111827]">{{ number_format($pagePurchasesCount, 0, ',', '.') }}</span>
                    <span class="text-[11px] text-[#7f837e]">Transaksi lunas</span>
                </dd>
            </div>

            <div class="flex h-[100px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Belanja (Halaman Ini)</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <i class="fas fa-coins text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd>
                    <span class="text-[20px] font-bold tabular-nums text-[#111827]">Rp {{ number_format($pageTotalSpent, 0, ',', '.') }}</span>
                </dd>
            </div>
        </dl>

        {{-- Filter & Table Card --}}
        <section class="overflow-hidden rounded-[14px] border border-[#e9ebf0] bg-white shadow-[0px_2px_4px_rgba(38,39,35,0.03)]" aria-label="Daftar pelanggan">
            <form method="GET" action="{{ route($routePrefix.'index') }}" class="flex flex-wrap items-end gap-3 border-b border-[#e9ebf0] bg-[#fafbfc] p-4">
                <div class="min-w-0 flex-1 sm:min-w-[16rem]">
                    <label for="customer-search" class="mb-1.5 block text-[12px] font-semibold text-[#111827]">Cari pelanggan</label>
                    <div class="flex h-[40px] items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-3 transition focus-within:border-[#df5826] focus-within:ring-2 focus-within:ring-[#df5826]/15">
                        <i class="fas fa-search text-[12px] text-gray-400" aria-hidden="true"></i>
                        <input id="customer-search" type="search" name="q" value="{{ $search }}" maxlength="100" autocomplete="off"
                               placeholder="Nama, nomor WhatsApp, atau email"
                               class="w-full border-0 bg-transparent p-0 text-[13px] text-[#111827] placeholder-[#7f837e] focus:outline-none focus:ring-0">
                    </div>
                </div>

                @if($isBusiness && $outlets->isNotEmpty())
                    <div class="relative w-full sm:w-64" @click.outside="outletOpen = false">
                        <label class="mb-1.5 block text-[12px] font-semibold text-[#111827]">Outlet</label>
                        <input type="hidden" name="outlet" :value="outletId">
                        <button type="button" @click="outletOpen = !outletOpen"
                                class="flex h-[40px] w-full cursor-pointer items-center justify-between gap-2 rounded-[10px] border bg-white px-3.5 text-left text-[13px] transition"
                                :class="outletOpen ? 'border-[#df5826] ring-2 ring-[#df5826]/15' : 'border-[#e9ebf0] hover:border-gray-300'">
                            <span class="flex min-w-0 items-center gap-2">
                                <i class="fas fa-store text-[11px] text-[#df5826] shrink-0" aria-hidden="true"></i>
                                <span class="truncate font-medium text-[#111827]" x-text="selectedOutletLabel()">Semua outlet</span>
                            </span>
                            <i class="fas fa-chevron-down text-[11px] text-[#7f837e] transition-transform shrink-0"
                               :class="outletOpen ? 'rotate-180 text-[#df5826]' : ''" aria-hidden="true"></i>
                        </button>

                        <div x-show="outletOpen" x-cloak
                             class="absolute left-0 right-0 top-[calc(100%+4px)] z-30 overflow-hidden rounded-[12px] border border-[#e9ebf0] bg-white shadow-xl">
                            @if($outlets->count() > 5)
                                <div class="border-b border-[#f1f3f5] p-2">
                                    <div class="flex items-center gap-2 rounded-[8px] border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-1.5 focus-within:border-[#df5826] focus-within:bg-white">
                                        <i class="fas fa-search text-[11px] text-gray-400"></i>
                                        <input type="text" x-model="outletSearch" placeholder="Cari outlet..."
                                               class="w-full border-none bg-transparent text-[12px] text-[#111827] outline-none">
                                    </div>
                                </div>
                            @endif
                            <div class="max-h-52 overflow-y-auto p-1.5 space-y-0.5">
                                <button type="button" @click="outletId = ''; outletOpen = false; outletSearch = ''"
                                        class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-[8px] px-3 py-2 text-left text-[12.5px] transition"
                                        :class="outletId === '' ? 'bg-[#fff6f0] font-semibold text-[#df5826]' : 'text-[#111827] hover:bg-[#f8f9fa]'">
                                    <span>Semua outlet</span>
                                    <i x-show="outletId === ''" class="fas fa-check text-[11px] text-[#df5826]"></i>
                                </button>
                                <template x-for="outlet in filteredOutlets()" :key="outlet.id">
                                    <button type="button" @click="outletId = outlet.id; outletOpen = false; outletSearch = ''"
                                            class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-[8px] px-3 py-2 text-left text-[12.5px] transition"
                                            :class="outletId === outlet.id ? 'bg-[#fff6f0] font-semibold text-[#df5826]' : 'text-[#111827] hover:bg-[#f8f9fa]'">
                                        <span class="truncate" x-text="outlet.name"></span>
                                        <i x-show="outletId === outlet.id" class="fas fa-check text-[11px] text-[#df5826] shrink-0"></i>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="inline-flex h-[40px] cursor-pointer items-center gap-1.5 rounded-[10px] bg-[#df5826] px-4 text-[13px] font-semibold text-white shadow-[0px_2px_4px_rgba(223,88,38,0.25)] transition hover:bg-[#c94d00]">
                        <i class="fas fa-filter text-[11px]" aria-hidden="true"></i>
                        <span>Terapkan</span>
                    </button>
                    @if($search || $outletFilter)
                        <a href="{{ route($routePrefix.'index') }}"
                           class="inline-flex h-[40px] items-center rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[12.5px] font-semibold text-[#53565a] transition hover:bg-gray-50 hover:text-[#111827]">
                            Hapus filter
                        </a>
                    @endif
                </div>
            </form>

            @if($customers->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left text-[13px]">
                        <thead class="border-b border-[#e9ebf0] bg-[#f8f9fa] text-[11px] font-bold uppercase tracking-wider text-[#53565a]">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Pelanggan</th>
                                <th scope="col" class="px-5 py-3.5">Kontak</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Pembelian</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Total belanja</th>
                                <th scope="col" class="px-5 py-3.5">Pembelian terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f1f3f5]">
                            @foreach($customers as $customer)
                                @php
                                    $displayName = $customer->display_name ?? 'Pelanggan tanpa nama';
                                    $initial = mb_strtoupper(mb_substr(trim($displayName), 0, 2));
                                @endphp
                                <tr class="transition hover:bg-[#fafbfc]">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route($routePrefix.'show', array_filter(['purchase' => $customer->id, 'outlet' => $outletFilter])) }}"
                                           class="group inline-flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-[#fff6f0] text-[11.5px] font-bold text-[#df5826] ring-1 ring-[#ffdec9]">
                                                {{ $initial }}
                                            </span>
                                            <span class="font-semibold text-[#111827] transition group-hover:text-[#df5826]">
                                                {{ $displayName }}
                                                <i class="fas fa-chevron-right ml-1 text-[10px] text-[#df5826] opacity-75 transition group-hover:translate-x-0.5" aria-hidden="true"></i>
                                            </span>
                                        </a>
                                    </td>
                                    <td class="max-w-xs break-all px-5 py-3.5 text-[12.5px] text-[#53565a]">
                                        @if($customer->phone)
                                            <span class="flex items-center gap-1.5">
                                                <i class="fab fa-whatsapp text-[11px] text-emerald-600 shrink-0" aria-hidden="true"></i>
                                                <span>{{ $customer->phone }}</span>
                                            </span>
                                        @endif
                                        @if($customer->display_email)
                                            <span class="mt-0.5 flex items-center gap-1.5 text-[12px] text-[#7f837e]">
                                                <i class="fas fa-envelope text-[10px] text-gray-400 shrink-0" aria-hidden="true"></i>
                                                <span>{{ $customer->display_email }}</span>
                                            </span>
                                        @endif
                                        @unless($customer->phone || $customer->display_email)
                                            <span class="text-[#7f837e]">Belum tercatat</span>
                                        @endunless
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <span class="inline-flex items-center rounded-full border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-0.5 text-[12px] font-semibold tabular-nums text-[#111827]">
                                            {{ number_format($customer->purchase_count, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right font-bold tabular-nums text-[#111827]">
                                        Rp {{ number_format($customer->total_spent, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-[#111827]">
                                        <time class="font-medium" datetime="{{ \Carbon\CarbonImmutable::parse($customer->ordered_at, config('app.timezone'))->toIso8601String() }}">
                                            {{ \Carbon\CarbonImmutable::parse($customer->ordered_at, config('app.timezone'))->timezone($timezone)->format('d/m/Y H:i') }}
                                        </time>
                                        <span class="mt-0.5 flex items-center gap-1 text-[11.5px] text-[#7f837e]">
                                            <i class="fas fa-store text-[10px] text-[#df5826]" aria-hidden="true"></i>
                                            <span>{{ $customer->outlet ?? 'Outlet tidak tercatat' }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-5 py-12 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-[14px] bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-users text-[18px]" aria-hidden="true"></i>
                    </div>
                    <p class="text-[14px] font-semibold text-[#111827]">
                        {{ $search ? 'Pelanggan tidak ditemukan' : 'Belum ada data pelanggan' }}
                    </p>
                    <p class="mt-1 text-[12px] text-[#7f837e]">
                        {{ $search ? 'Tidak ada pelanggan yang cocok dengan pencarian.' : 'Belum ada transaksi lunas dengan nama atau kontak pelanggan di cakupan ini.' }}
                    </p>
                </div>
            @endif

            @if($customers->hasPages())
                <div class="border-t border-[#e9ebf0] px-5 py-3.5">{{ $customers->links() }}</div>
            @endif
        </section>
    </div>
@endsection
