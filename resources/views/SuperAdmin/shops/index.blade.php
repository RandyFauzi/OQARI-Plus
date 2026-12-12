@extends('SuperAdmin.layouts.app')

@section('title', 'Manajemen Toko - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-store text-[10px]" aria-hidden="true"></i>
                Tenant &amp; Bisnis
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Manajemen Toko</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Pantau status toko terdaftar, jumlah karyawan, dan volume transaksi.</p>
        </div>
    </header>

    <section class="flex flex-col overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="flex flex-col justify-between gap-4 border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                    <i class="fas fa-store text-xs" aria-hidden="true"></i>
                </span>
                <h2 class="text-sm font-bold text-[#111827]">Daftar Toko Terdaftar</h2>
            </div>

            <form method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative flex-1 sm:flex-none">
                    <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#9ca3af]" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama / slug..."
                        class="h-10 w-full min-w-[180px] rounded-[10px] border border-[#e9ebf0] bg-white pl-8 pr-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15 sm:w-56"
                    >
                </div>
                <select
                    name="status"
                    class="h-10 rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs font-medium text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                >
                    <option value="">Semua status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="trial" @selected(request('status') === 'trial')>Trial</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
                </select>
                <button
                    type="submit"
                    class="inline-flex h-10 cursor-pointer items-center justify-center rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]"
                >
                    Filter
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                    <tr>
                        <th class="px-5 py-3.5">Toko</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Karyawan</th>
                        <th class="px-4 py-3.5">Total Order</th>
                        <th class="px-4 py-3.5">Terdaftar</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e9ebf0]/70">
                    @forelse($shops as $shop)
                        <tr class="transition hover:bg-[#fbfaf8]">
                            <td class="px-5 py-4">
                                <div class="font-bold text-[#111827]">{{ $shop->name }}</div>
                                <a href="/{{ $shop->slug }}" target="_blank" class="mt-0.5 inline-flex items-center gap-1 text-xs font-medium text-[#df5826] hover:underline">
                                    <span>{{ $shop->slug }}</span>
                                    <i class="fas fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                                </a>
                                @if($shop->isDormant())
                                    <div class="mt-1 inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">
                                        <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                                        <span>Tidak ada order 14 hari+</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @if($shop->status === 'active')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Active
                                    </span>
                                @elseif($shop->status === 'trial')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                                        Trial
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        Suspended
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-lg border border-[#e9ebf0] bg-[#fbfaf8] px-2.5 py-0.5 text-xs font-bold tabular-nums text-[#111827]">
                                    {{ $shop->users_count }}
                                </span>
                            </td>
                            <td class="px-4 py-4 font-semibold tabular-nums text-[#53565a]">{{ number_format($shop->orders_count) }}</td>
                            <td class="px-4 py-4 text-xs text-[#7f837e]">{{ $shop->created_at->format('d M Y') }}</td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('superadmin.shops.show', $shop) }}"
                                   class="inline-flex items-center gap-1.5 rounded-[10px] border border-[#e9ebf0] bg-white px-3 py-1.5 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                                    <i class="fas fa-eye text-[11px]" aria-hidden="true"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-[#7f837e]">
                                Tidak ada toko yang cocok dengan pencarian Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shops->hasPages())
            <div class="border-t border-[#e9ebf0] bg-white px-5 py-4">
                {{ $shops->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
