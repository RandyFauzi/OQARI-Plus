@extends('SuperAdmin.layouts.app')

@section('title', 'Pengumuman & Status Sistem - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-bullhorn text-[10px]" aria-hidden="true"></i>
                Komunikasi &amp; Queue
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Pengumuman &amp; Status Sistem</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Kirim banner pengumuman ke dashboard owner dan pantau antrean job yang gagal.</p>
        </div>

        <div class="flex items-center gap-2.5">
            <div class="rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 py-2 text-xs shadow-2xs">
                <span class="text-[#7f837e]">Antrean Aktif:</span>
                <strong class="ml-1 tabular-nums text-[#111827]">{{ number_format($pendingJobsCount) }}</strong>
            </div>
            <div class="rounded-[12px] border border-[#e9ebf0] bg-white px-3.5 py-2 text-xs shadow-2xs">
                <span class="text-[#7f837e]">Job Gagal:</span>
                <strong class="ml-1 tabular-nums {{ $failedJobs->total() > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ number_format($failedJobs->total()) }}</strong>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Create Announcement --}}
        <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
            <div class="border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4">
                <h2 class="text-sm font-bold text-[#111827]">Buat Pengumuman Baru</h2>
                <p class="mt-0.5 text-xs text-[#7f837e]">Ditampilkan sebagai banner di dashboard seluruh owner.</p>
            </div>
            <form method="POST" action="{{ route('superadmin.system.announcements.store') }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label for="ann-title" class="mb-1.5 block text-xs font-semibold text-[#374151]">Judul <span class="text-red-500">*</span></label>
                    <input id="ann-title" type="text" name="title" value="{{ old('title') }}" required maxlength="150"
                           placeholder="Contoh: Jadwal Maintenance Sistem"
                           class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                </div>
                <div>
                    <label for="ann-type" class="mb-1.5 block text-xs font-semibold text-[#374151]">Tipe Banner</label>
                    <select id="ann-type" name="type" class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] focus:border-[#df5826] focus:outline-none">
                        <option value="info">Info (Oranye OQARI)</option>
                        <option value="warning">Peringatan (Kuning/Amber)</option>
                        <option value="success">Pembaruan / Fitur Baru (Hijau)</option>
                    </select>
                </div>
                <div>
                    <label for="ann-message" class="mb-1.5 block text-xs font-semibold text-[#374151]">Pesan <span class="text-red-500">*</span></label>
                    <textarea id="ann-message" name="message" rows="3" required maxlength="1000"
                              placeholder="Tulis informasi singkat untuk pemilik toko..."
                              class="w-full resize-none rounded-[10px] border border-[#e9ebf0] bg-white px-3 py-2.5 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                    <i class="fas fa-paper-plane text-[11px]" aria-hidden="true"></i>
                    <span>Publikasikan Pengumuman</span>
                </button>
            </form>
        </section>

        {{-- Active & Past Announcements --}}
        <section class="lg:col-span-2 overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
            <div class="border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4">
                <h2 class="text-sm font-bold text-[#111827]">Daftar Pengumuman Platform</h2>
            </div>
            <div class="divide-y divide-[#e9ebf0]/70">
                @forelse($announcements as $item)
                    <div class="flex flex-col justify-between gap-3 p-5 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-sm text-[#111827]">{{ $item->title }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                <span class="rounded-full border border-[#e9ebf0] bg-[#fbfaf8] px-2 py-0.5 text-[10px] font-semibold uppercase text-[#53565a]">
                                    {{ $item->type }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-[#53565a]">{{ $item->message }}</p>
                            <p class="mt-1.5 text-[11px] text-[#7f837e]">
                                Oleh {{ $item->creator?->name ?? 'System' }} &middot; {{ $item->created_at->diffForHumans() }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <form method="POST" action="{{ route('superadmin.system.announcements.toggle', $item) }}">
                                @csrf
                                <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('superadmin.system.announcements.destroy', $item) }}" onsubmit="return confirm('Hapus pengumuman ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Hapus pengumuman" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[10px] border border-red-200 bg-red-50 text-red-600 transition hover:bg-red-100">
                                    <i class="fas fa-trash text-xs" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-xs text-[#7f837e]">Belum ada pengumuman platform.</div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Failed Jobs --}}
    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="flex items-center justify-between border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600">
                    <i class="fas fa-server text-xs" aria-hidden="true"></i>
                </span>
                <h2 class="text-sm font-bold text-[#111827]">Daftar Failed Jobs (Queue)</h2>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                    <tr>
                        <th class="px-5 py-3.5">UUID / Queue</th>
                        <th class="px-4 py-3.5">Error Ringkas</th>
                        <th class="px-4 py-3.5">Waktu Gagal</th>
                        <th class="px-5 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e9ebf0]/70">
                    @forelse($failedJobs as $job)
                        <tr class="transition hover:bg-[#fbfaf8]">
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-mono font-semibold text-[#111827]">{{ $job->uuid }}</div>
                                <div class="mt-0.5 text-[#7f837e]">{{ $job->connection }} / {{ $job->queue }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-red-600">
                                {{ \Illuminate\Support\Str::limit(strtok((string) $job->exception, "\n"), 120) }}
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#7f837e]">{{ $job->failed_at }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('superadmin.system.failed-jobs.retry', $job->uuid) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                                            Retry
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('superadmin.system.failed-jobs.delete', $job->uuid) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-[10px] border border-red-200 bg-red-50 px-3 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-xs text-[#7f837e]">
                                Tidak ada failed job. Semua antrean berjalan normal.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($failedJobs->hasPages())
            <div class="border-t border-[#e9ebf0] px-5 py-4">{{ $failedJobs->links() }}</div>
        @endif
    </section>

    {{-- System Error Logs --}}
    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="flex items-center justify-between border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                    <i class="fas fa-bug text-xs" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-[#111827]">Log Error Sistem (Deduplikasi)</h2>
                    <p class="text-[11px] text-[#7f837e]">Error yang tertahan oleh anti-spam email tetap tercatat di sini secara otomatis.</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                    <tr>
                        <th class="px-5 py-3.5">Error &amp; Lokasi</th>
                        <th class="px-4 py-3.5">Toko &amp; Endpoint</th>
                        <th class="px-4 py-3.5">Kejadian</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e9ebf0]/70">
                    @forelse($errorLogs as $err)
                        <tr class="transition hover:bg-[#fbfaf8]">
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-bold text-[#111827]">{{ class_basename($err->exception_class) }}</div>
                                <div class="mt-0.5 text-red-600">{{ \Illuminate\Support\Str::limit($err->message, 100) }}</div>
                                <div class="mt-0.5 font-mono text-[11px] text-[#7f837e]">{{ $err->app_frame ?: $err->file.':'.$err->line }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <div class="font-semibold text-[#111827]">{{ $err->shop_name ?: 'Platform / Guest' }}</div>
                                <div class="mt-0.5 font-mono text-[11px] text-[#7f837e]">{{ $err->method ?: 'CLI' }} {{ \Illuminate\Support\Str::limit((string) $err->url, 50) }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <span class="inline-flex rounded-md border border-[#e9ebf0] bg-[#fbfaf8] px-2 py-0.5 font-bold tabular-nums text-[#111827]">{{ $err->occurrences }}x</span>
                                <div class="mt-1 text-[11px] text-[#7f837e]">{{ $err->last_seen_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($err->resolved_at)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Selesai</span>
                                @else
                                    <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">Aktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('superadmin.system.error-logs.resolve', $err) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                                        {{ $err->resolved_at ? 'Buka Lagi' : 'Tandai Selesai' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-xs text-[#7f837e]">
                                Belum ada error sistem tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($errorLogs->hasPages())
            <div class="border-t border-[#e9ebf0] px-5 py-4">{{ $errorLogs->links() }}</div>
        @endif
    </section>
</div>
@endsection
