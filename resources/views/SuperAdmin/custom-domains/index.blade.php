@extends('SuperAdmin.layouts.app')

@section('title', 'Domain Kustom - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-globe text-[10px]" aria-hidden="true"></i>
                DNS &amp; Domain
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Persetujuan Domain Kustom</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Kelola pengajuan domain toko dan aktifkan setelah ditambahkan sebagai Parked Domain di Hostinger.</p>
        </div>

        <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-3 py-1.5 text-xs font-semibold text-[#c94d00]">
            <i class="fas fa-server text-[11px]" aria-hidden="true"></i>
            <span>Hostinger Parked Domain Mode</span>
        </span>
    </header>

    {{-- Filter Tabs --}}
    <div class="flex flex-wrap gap-2">
        @php
            $filterTabs = [
                'all' => 'Semua',
                'pending_approval' => 'Siap Disetujui',
                'active' => 'Aktif',
                'pending' => 'Menunggu DNS',
                'failed' => 'Gagal',
            ];
        @endphp
        @foreach($filterTabs as $key => $label)
            <a href="{{ route('superadmin.custom-domains.index', $key === 'all' ? [] : ['status' => $key]) }}"
               class="inline-flex items-center gap-2 rounded-[10px] border px-3.5 py-2 text-xs font-bold transition {{ $status === $key ? 'border-[#df5826] bg-[#fff6f0] text-[#c94d00]' : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-[#df5826] hover:text-[#df5826]' }}">
                <span>{{ $label }}</span>
                <span class="rounded-full border border-[#e9ebf0] bg-white px-2 py-0.5 text-[10px] font-bold tabular-nums text-[#111827]">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- Domains List --}}
    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                    <tr>
                        <th class="px-5 py-3.5">Domain</th>
                        <th class="px-4 py-3.5">Toko</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Diajukan</th>
                        <th class="px-5 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e9ebf0]/70">
                    @forelse($domains as $item)
                        <tr class="transition hover:bg-[#fbfaf8]">
                            <td class="px-5 py-4">
                                <div class="font-bold text-[#111827]">{{ $item->domain }}</div>
                                @if($item->last_error)
                                    <div class="mt-0.5 text-xs text-red-600">{{ $item->last_error }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-semibold text-[#111827]">{{ $item->shop?->name ?? '-' }}</div>
                                <div class="text-xs text-[#7f837e]">/{{ $item->shop?->slug }}</div>
                            </td>
                            <td class="px-4 py-4">
                                @if($item->isActive())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @elseif($item->isPendingApproval())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                                        Siap Disetujui
                                    </span>
                                @elseif($item->status === \App\Models\ShopDomain::STATUS_FAILED)
                                    <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">Ditolak / Gagal</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Menunggu DNS</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs text-[#7f837e]">
                                <div>{{ $item->created_at->format('d/m/Y H:i') }}</div>
                                @if($item->verified_at)
                                    <div class="text-emerald-700">Aktif {{ $item->verified_at->diffForHumans() }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @unless($item->isActive())
                                        <form method="POST" action="{{ route('superadmin.custom-domains.approve', $item->id) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-[10px] bg-emerald-600 px-3 text-xs font-bold text-white transition hover:bg-emerald-700">
                                                Setujui &amp; Aktifkan
                                            </button>
                                        </form>
                                    @endunless
                                    @if($item->isPendingApproval() || $item->isActive())
                                        <form method="POST" action="{{ route('superadmin.custom-domains.reject', $item->id) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-[10px] border border-red-200 bg-red-50 px-3 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                                {{ $item->isActive() ? 'Nonaktifkan' : 'Tolak' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-xs text-[#7f837e]">
                                Belum ada pengajuan domain kustom pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($domains->hasPages())
            <div class="border-t border-[#e9ebf0] px-5 py-4">{{ $domains->links() }}</div>
        @endif
    </section>
</div>
@endsection
