@extends('SuperAdmin.layouts.app')

@section('title', 'Onboarding & Retensi Klien - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-seedling text-[10px]" aria-hidden="true"></i>
                Kesehatan Klien
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Onboarding &amp; Retensi Klien</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Pantau toko yang belum menyelesaikan onboarding, masa trial hampir habis, dan toko dormant 14+ hari.</p>
        </div>
    </header>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        @php
            $tabs = [
                'onboarding' => ['label' => 'Belum Selesai Onboarding', 'icon' => 'fa-list-check'],
                'trial_expiring' => ['label' => 'Trial Hampir Habis / Expired', 'icon' => 'fa-hourglass-half'],
                'dormant' => ['label' => 'Dormant (14+ Hari)', 'icon' => 'fa-moon'],
            ];
            $searchParam = $search !== '' ? ['search' => $search] : [];
        @endphp
        @foreach($tabs as $key => $meta)
            <a href="{{ route('superadmin.retention.index', array_merge($searchParam, ['tab' => $key])) }}"
               class="inline-flex items-center gap-2 rounded-[10px] border px-3.5 py-2 text-xs font-bold transition {{ $tab === $key ? 'border-[#df5826] bg-[#fff6f0] text-[#c94d00]' : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-[#df5826] hover:text-[#df5826]' }}">
                <i class="fas {{ $meta['icon'] }} text-[11px]" aria-hidden="true"></i>
                <span>{{ $meta['label'] }}</span>
                <span class="rounded-full border border-[#e9ebf0] bg-white px-2 py-0.5 text-[10px] font-bold tabular-nums text-[#111827]">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="flex flex-col justify-between gap-4 border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4 sm:flex-row sm:items-center">
            <h2 class="text-sm font-bold text-[#111827]">{{ $tabs[$tab]['label'] }}</h2>

            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="relative flex-1 sm:flex-none">
                    <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#9ca3af]" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari toko / slug / WA..."
                        class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white pl-8 pr-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15 sm:w-64"
                    >
                </div>
                <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[740px] text-left text-sm">
                <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                    <tr>
                        <th class="px-5 py-3.5">Toko</th>
                        <th class="px-4 py-3.5">Status / Tahap</th>
                        <th class="px-4 py-3.5">Pengguna &amp; Order</th>
                        <th class="px-4 py-3.5">Aktivitas / Daftar</th>
                        <th class="px-5 py-3.5 text-right">Follow-Up</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e9ebf0]/70">
                    @forelse($shops as $shop)
                        <tr class="transition hover:bg-[#fbfaf8]">
                            <td class="px-5 py-4">
                                <div class="font-bold text-[#111827]">{{ $shop->name }}</div>
                                <div class="mt-0.5 text-xs text-[#7f837e]">/{{ $shop->slug }}</div>
                            </td>
                            <td class="px-4 py-4">
                                @if($tab === 'onboarding')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                        Step: {{ $shop->onboarding_step ?: 'welcome' }}
                                    </span>
                                    <div class="mt-1 text-[11px] text-[#7f837e]">Status: {{ $shop->onboarding_status ?: 'pending' }}</div>
                                @elseif($tab === 'trial_expiring')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                                        Trial
                                    </span>
                                    <div class="mt-1 text-[11px] text-[#7f837e]">
                                        {{ $shop->trial_ends_at ? 'Berakhir '.$shop->trial_ends_at->diffForHumans() : 'Tanggal trial belum diset' }}
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">
                                        Dormant 14+ Hari
                                    </span>
                                    <div class="mt-1 text-[11px] text-[#7f837e]">
                                        @php($lastActivity = $shop->lastActivityAt())
                                        Aktif terakhir: {{ $lastActivity ? $lastActivity->diffForHumans() : 'Belum ada transaksi' }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs text-[#53565a]">
                                <div><strong class="text-[#111827]">{{ $shop->users_count }}</strong> pengguna</div>
                                <div class="mt-0.5"><strong class="text-[#111827]">{{ number_format($shop->orders_count) }}</strong> order</div>
                            </td>
                            <td class="px-4 py-4 text-xs text-[#7f837e]">
                                Daftar {{ $shop->created_at->format('d M Y') }}
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if($shop->whatsapp_number)
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $shop->whatsapp_number) }}"
                                           target="_blank"
                                           class="inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                                            <span>Hubungi</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('superadmin.shops.show', $shop) }}"
                                       class="inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                                        <i class="fas fa-eye text-[11px]" aria-hidden="true"></i>
                                        <span>Detail</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-xs text-[#7f837e]">
                                Tidak ada toko pada kategori ini. Semua klien dalam kondisi baik.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shops->hasPages())
            <div class="border-t border-[#e9ebf0] bg-white px-5 py-4">{{ $shops->links() }}</div>
        @endif
    </section>
</div>
@endsection
