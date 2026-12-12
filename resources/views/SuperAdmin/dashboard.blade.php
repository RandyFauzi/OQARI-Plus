@extends('SuperAdmin.layouts.app')

@section('title', 'Dashboard - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-shield-halved text-[10px]" aria-hidden="true"></i>
                Administrasi Platform
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Dashboard</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Ringkasan performa seluruh toko, pengguna, dan aktivitas platform 30 hari terakhir.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('superadmin.shops.index') }}" class="inline-flex h-10 items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                <i class="fas fa-store text-xs text-[#df5826]" aria-hidden="true"></i>
                <span>Kelola Toko</span>
            </a>
            <a href="{{ route('superadmin.users.create') }}" class="inline-flex h-10 items-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                <i class="fas fa-plus text-[11px]" aria-hidden="true"></i>
                <span>Tambah Pengguna</span>
            </a>
        </div>
    </header>

    <!-- Stats -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-[#7f837e]">Toko Aktif</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i class="fas fa-store text-sm" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums tracking-tight text-[#111827]">
                {{ number_format($activeShops) }}
                <span class="text-sm font-medium text-[#7f837e]">/ {{ number_format($totalShops) }}</span>
            </p>
        </div>

        <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-[#7f837e]">Total Pengguna</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#fff6f0] text-[#df5826]">
                    <i class="fas fa-users text-sm" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums tracking-tight text-[#111827]">{{ number_format($totalUsers) }}</p>
        </div>

        <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-[#7f837e]">Order &middot; 30 Hari Terakhir</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <i class="fas fa-receipt text-sm" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums tracking-tight text-[#111827]">{{ number_format($ordersLast30d) }}</p>
        </div>

        <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-[#7f837e]">Omzet Platform &middot; 30 Hari</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <i class="fas fa-coins text-sm" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums tracking-tight text-[#111827]">Rp{{ number_format($revenueLast30d, 0, ',', '.') }}</p>
        </div>
    </div>

    @if($pendingApprovalCount > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-[16px] border border-[#ffe0cb] bg-[#fff6f0] px-5 py-4 text-sm">
            <div class="flex items-center gap-3 text-[#111827]">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#df5826] shadow-2xs">
                    <i class="fas fa-globe text-sm" aria-hidden="true"></i>
                </span>
                <span class="text-xs sm:text-sm">Ada <strong>{{ $pendingApprovalCount }}</strong> pengajuan domain kustom menunggu persetujuan.</span>
            </div>
            <a href="{{ route('superadmin.custom-domains.index', ['status' => 'pending_approval']) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[#df5826] px-3.5 text-xs font-bold text-white transition hover:bg-[#c94d00]">
                <span>Buka Halaman Domain Kustom</span>
                <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
            </a>
        </div>
    @endif

    <!-- Activity Log -->
    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="flex items-center justify-between border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                    <i class="fas fa-clock-rotate-left text-xs" aria-hidden="true"></i>
                </span>
                <h2 class="text-sm font-bold text-[#111827]">Aktivitas Super Admin Terbaru</h2>
            </div>
        </div>
        <div class="divide-y divide-[#e9ebf0]/70">
            @forelse($recentActivity as $log)
                <div class="flex flex-col justify-between gap-1 px-5 py-3.5 text-xs sm:flex-row sm:items-center sm:text-sm">
                    <div class="text-[#111827]">
                        <span class="font-bold">{{ $log->actor->name ?? 'System' }}</span>
                        <span class="mx-1 text-[#9ca3af]">&middot;</span>
                        <span class="text-[#53565a]">{{ str_replace('.', ' ', $log->action) }}</span>
                        @if($log->target_label)
                            <span class="mx-1 text-[#9ca3af]">&middot;</span>
                            <span class="font-medium text-[#7f837e]">{{ $log->target_label }}</span>
                        @endif
                    </div>
                    <span class="shrink-0 text-xs text-[#7f837e]">{{ $log->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-xs text-[#7f837e]">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
