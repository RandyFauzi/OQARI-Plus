@extends('SuperAdmin.layouts.app')

@section('title', 'Monitoring Integrasi WA & MCP - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-plug text-[10px]" aria-hidden="true"></i>
                Konektivitas Platform
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Monitoring Integrasi WA &amp; MCP</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Pantau status sesi WhatsApp, log pengiriman pesan gagal, dan koneksi MCP AI per toko.</p>
        </div>
    </header>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('superadmin.integrations.index', ['tab' => 'whatsapp']) }}"
           class="inline-flex items-center gap-2 rounded-[10px] border px-3.5 py-2 text-xs font-bold transition {{ $tab === 'whatsapp' ? 'border-[#df5826] bg-[#fff6f0] text-[#c94d00]' : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-[#df5826] hover:text-[#df5826]' }}">
            <i class="fab fa-whatsapp text-xs" aria-hidden="true"></i>
            <span>Koneksi WhatsApp</span>
            <span class="rounded-full border border-[#e9ebf0] bg-white px-2 py-0.5 text-[10px] font-bold tabular-nums text-[#111827]">{{ $counts['whatsapp'] }}</span>
            @if($counts['whatsapp_disconnected'] > 0)
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">{{ $counts['whatsapp_disconnected'] }} putus</span>
            @endif
        </a>

        <a href="{{ route('superadmin.integrations.index', ['tab' => 'wa_logs']) }}"
           class="inline-flex items-center gap-2 rounded-[10px] border px-3.5 py-2 text-xs font-bold transition {{ $tab === 'wa_logs' ? 'border-[#df5826] bg-[#fff6f0] text-[#c94d00]' : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-[#df5826] hover:text-[#df5826]' }}">
            <i class="fas fa-triangle-exclamation text-[11px]" aria-hidden="true"></i>
            <span>Log Pesan WA Gagal</span>
            <span class="rounded-full border border-[#e9ebf0] bg-white px-2 py-0.5 text-[10px] font-bold tabular-nums text-[#111827]">{{ $counts['wa_logs'] }}</span>
        </a>

        <a href="{{ route('superadmin.integrations.index', ['tab' => 'mcp']) }}"
           class="inline-flex items-center gap-2 rounded-[10px] border px-3.5 py-2 text-xs font-bold transition {{ $tab === 'mcp' ? 'border-[#df5826] bg-[#fff6f0] text-[#c94d00]' : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-[#df5826] hover:text-[#df5826]' }}">
            <i class="fas fa-microchip text-[11px]" aria-hidden="true"></i>
            <span>Koneksi MCP</span>
            <span class="rounded-full border border-[#e9ebf0] bg-white px-2 py-0.5 text-[10px] font-bold tabular-nums text-[#111827]">{{ $counts['mcp'] }} aktif</span>
        </a>
    </div>

    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="flex flex-col justify-between gap-4 border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4 sm:flex-row sm:items-center">
            <h2 class="text-sm font-bold text-[#111827]">
                {{ $tab === 'whatsapp' ? 'Status Sesi WhatsApp Toko' : ($tab === 'wa_logs' ? 'Riwayat Pesan WhatsApp' : 'Daftar Token Koneksi MCP') }}
            </h2>

            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari toko / nomor / nama..."
                    class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15 sm:w-56"
                >
                @if($tab === 'whatsapp')
                    <select name="status" class="h-10 rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="connected" @selected($statusFilter === 'connected')>Connected</option>
                        <option value="disconnected" @selected($statusFilter === 'disconnected')>Disconnected</option>
                        <option value="qr" @selected($statusFilter === 'qr')>Menunggu QR</option>
                    </select>
                @elseif($tab === 'wa_logs')
                    <select name="status" class="h-10 rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none">
                        <option value="failed" @selected($statusFilter === '' || $statusFilter === 'failed')>Hanya Gagal</option>
                        <option value="all" @selected($statusFilter === 'all')>Semua Log</option>
                    </select>
                @else
                    <select name="status" class="h-10 rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none">
                        <option value="">Semua Koneksi</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="revoked" @selected($statusFilter === 'revoked')>Dicabut</option>
                    </select>
                @endif
                <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                    Filter
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            @if($tab === 'whatsapp')
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                        <tr>
                            <th class="px-5 py-3.5">Toko</th>
                            <th class="px-4 py-3.5">Nomor &amp; Session</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Terakhir Terhubung</th>
                            <th class="px-5 py-3.5">Error Terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e9ebf0]/70">
                        @forelse($whatsappConnections as $conn)
                            <tr class="transition hover:bg-[#fbfaf8]">
                                <td class="px-5 py-3.5 font-bold text-[#111827]">
                                    @if($conn->shop)
                                        <a href="{{ route('superadmin.shops.show', $conn->shop) }}" class="text-[#df5826] hover:underline">{{ $conn->shop->name }}</a>
                                    @else
                                        <span class="text-[#7f837e]">Shop #{{ $conn->shop_id }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-semibold text-[#111827]">{{ $conn->phone_number ?: '-' }}</div>
                                    <div class="text-[#7f837e]">{{ $conn->tenant_id }} / {{ $conn->session_id }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($conn->status === 'connected')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Connected
                                        </span>
                                    @elseif($conn->status === 'qr')
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Menunggu QR</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">{{ ucfirst($conn->status ?: 'disconnected') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#7f837e]">
                                    {{ $conn->last_connected_at ? $conn->last_connected_at->diffForHumans() : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-red-600">
                                    {{ $conn->last_error ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-xs text-[#7f837e]">Belum ada koneksi WhatsApp tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                @if($whatsappConnections->hasPages())
                    <div class="border-t border-[#e9ebf0] px-5 py-4">{{ $whatsappConnections->links() }}</div>
                @endif
            @elseif($tab === 'wa_logs')
                <table class="w-full min-w-[740px] text-left text-sm">
                    <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                        <tr>
                            <th class="px-5 py-3.5">Waktu</th>
                            <th class="px-4 py-3.5">Toko</th>
                            <th class="px-4 py-3.5">Tujuan</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Pesan Error</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e9ebf0]/70">
                        @forelse($whatsappLogs as $log)
                            <tr class="transition hover:bg-[#fbfaf8]">
                                <td class="px-5 py-3.5 text-xs text-[#7f837e]">{{ $log->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-4 py-3.5 font-semibold text-[#111827]">{{ $log->shop?->name ?? 'Shop #'.$log->shop_id }}</td>
                                <td class="px-4 py-3.5 font-mono text-xs text-[#53565a]">{{ $log->phone ?: '-' }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $log->status === 'failed' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-red-600">{{ $log->error ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-xs text-[#7f837e]">Tidak ada log pesan gagal.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                @if($whatsappLogs->hasPages())
                    <div class="border-t border-[#e9ebf0] px-5 py-4">{{ $whatsappLogs->links() }}</div>
                @endif
            @else
                <table class="w-full min-w-[740px] text-left text-sm">
                    <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                        <tr>
                            <th class="px-5 py-3.5">Koneksi</th>
                            <th class="px-4 py-3.5">Toko &amp; Pemilik</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Terakhir Dipakai</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e9ebf0]/70">
                        @forelse($mcpConnections as $conn)
                            <tr class="transition hover:bg-[#fbfaf8]">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-[#111827]">{{ $conn->name }}</div>
                                    <div class="text-xs text-[#7f837e]">Role: {{ $conn->role }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-semibold text-[#111827]">{{ $conn->shop?->name ?? '-' }}</div>
                                    <div class="text-[#7f837e]">{{ $conn->user?->email ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($conn->revoked_at)
                                        <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">Dicabut</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Aktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#7f837e]">
                                    {{ $conn->last_used_at ? $conn->last_used_at->diffForHumans() : 'Belum pernah' }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if($conn->revoked_at === null)
                                        <form method="POST" action="{{ route('superadmin.integrations.mcp.revoke', $conn) }}" onsubmit="return confirm('Cabut akses MCP {{ $conn->name }}?');">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-[10px] border border-red-200 bg-red-50 px-3 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                                Cabut Token
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-xs text-[#7f837e]">Belum ada koneksi MCP terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                @if($mcpConnections->hasPages())
                    <div class="border-t border-[#e9ebf0] px-5 py-4">{{ $mcpConnections->links() }}</div>
                @endif
            @endif
        </div>
    </section>
</div>
@endsection
