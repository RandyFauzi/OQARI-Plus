@extends('SuperAdmin.layouts.app')

@section('title', 'Audit Log Platform - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-clock-rotate-left text-[10px]" aria-hidden="true"></i>
                Keamanan &amp; Jejak Aktivitas
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Audit Log Platform</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Lacak seluruh aktivitas administratif Super Admin berdasarkan aktor, jenis aksi, dan rentang tanggal.</p>
        </div>
    </header>

    {{-- Filters --}}
    <section class="rounded-[16px] border border-[#e9ebf0] bg-white p-5 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label for="audit-search" class="mb-1 block text-[11px] font-semibold text-[#7f837e]">Cari Target / IP</label>
                <div class="relative">
                    <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#9ca3af]" aria-hidden="true"></i>
                    <input
                        id="audit-search"
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Nama toko, email, domain, atau IP..."
                        class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white pl-8 pr-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
                    >
                </div>
            </div>

            <div>
                <label for="audit-actor" class="mb-1 block text-[11px] font-semibold text-[#7f837e]">Aktor</label>
                <select id="audit-actor" name="actor_id" class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                    <option value="">Semua Aktor</option>
                    @foreach($actors as $actor)
                        <option value="{{ $actor->id }}" @selected((string) $actorId === (string) $actor->id)>{{ $actor->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="audit-action" class="mb-1 block text-[11px] font-semibold text-[#7f837e]">Jenis Aksi</label>
                <select id="audit-action" name="action" class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                    <option value="">Semua Aksi</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="audit-from" class="mb-1 block text-[11px] font-semibold text-[#7f837e]">Dari Tanggal</label>
                <input id="audit-from" type="date" name="date_from" value="{{ $dateFrom }}" class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
            </div>

            <div>
                <label for="audit-to" class="mb-1 block text-[11px] font-semibold text-[#7f837e]">Sampai Tanggal</label>
                <div class="flex gap-2">
                    <input id="audit-to" type="date" name="date_to" value="{{ $dateTo }}" class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                    <button type="submit" class="inline-flex h-10 shrink-0 cursor-pointer items-center rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                        Filter
                    </button>
                </div>
            </div>
        </form>
    </section>

    {{-- Table --}}
    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-4 py-3.5">Aktor</th>
                        <th class="px-4 py-3.5">Aksi</th>
                        <th class="px-4 py-3.5">Target</th>
                        <th class="px-5 py-3.5 text-right">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e9ebf0]/70">
                    @forelse($logs as $log)
                        <tr class="transition hover:bg-[#fbfaf8]">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-[#53565a]">
                                <div class="font-semibold text-[#111827]">{{ $log->created_at->format('d M Y, H:i') }}</div>
                                <div class="text-[11px] text-[#7f837e]">{{ $log->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-[#111827]">
                                {{ $log->actor->name ?? 'System' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-md border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#c94d00]">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-[#111827]">{{ $log->target_label }}</div>
                                @if(! empty($log->meta))
                                    <div class="mt-0.5 text-[11px] text-[#7f837e]">
                                        {{ collect($log->meta)->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->implode(' · ') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-xs text-[#7f837e]">
                                {{ $log->ip_address ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-xs text-[#7f837e]">
                                Belum ada catatan audit log yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="border-t border-[#e9ebf0] bg-white px-5 py-4">{{ $logs->links() }}</div>
        @endif
    </section>
</div>
@endsection
