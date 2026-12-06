@extends('Admin.Users.layout')

@section('pageTitle', 'Import Data POS Lama')

@section('content')
<div class="space-y-6 font-['DM_Sans',sans-serif]">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-[25px] font-semibold leading-[30px] tracking-tight text-[#111827]">Import Data POS Lama</h1>
            <p class="mt-1 text-[13px] leading-[18px] text-[#7f837e]">
                Migrasi riwayat transaksi CSV (Sales Detail) dari sistem POS sebelumnya ke database OQARI Plus secara aman dan anti-duplikat.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.owner.dashboard') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Dashboard Owner
            </a>
            <a href="{{ route('admin.reports.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-orange-200 bg-orange-50 px-4 text-sm font-semibold text-orange-800 hover:bg-orange-100">
                <i class="fas fa-book" aria-hidden="true"></i> Lihat Laporan Keuangan
            </a>
        </div>
    </header>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
            <div class="flex items-start gap-3">
                <i class="fas fa-circle-check mt-0.5 text-emerald-600" aria-hidden="true"></i>
                <div class="flex-1 text-sm">
                    <p class="font-semibold">{{ session('success') }}</p>
                    @if($res = session('import_result'))
                        <p class="mt-1 text-xs text-emerald-800">
                            Omzet masuk: <strong>Rp {{ number_format((float) ($res['total_omzet'] ?? 0), 0, ',', '.') }}</strong>
                            @if(($res['created_branches'] ?? 0) > 0)
                                · Cabang baru dibuat: <strong>{{ $res['created_branches'] }}</strong>
                            @endif
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold">File CSV belum dapat diproses:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-2xl border border-[#e9ebf0] bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-[#111827]">1. Unggah File CSV Sales Detail</h2>
            <p class="mt-1 text-xs text-[#7f837e]">
                Mendukung format ekspor POS lama (termasuk baris judul/periode di bagian atas sebelum header <code>No Transaksi, Bill Number, Sales In Date...</code>).
            </p>

            <form method="POST" action="{{ route('admin.owner.import.preview') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="csv_file" class="block text-sm font-medium text-gray-800">Pilih File CSV (.csv)</label>
                    <input id="csv_file" name="csv_file" type="file" accept=".csv,.txt" required
                           class="mt-1.5 block w-full rounded-xl border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-800 file:mr-4 file:rounded-lg file:border-0 file:bg-orange-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-orange-700">
                </div>

                <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 cursor-pointer">
                    <input type="checkbox" name="auto_create_branches" value="1" @checked(old('auto_create_branches', $autoCreateBranches))
                           class="mt-0.5 h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                    <span class="text-xs text-gray-700">
                        <strong class="block text-sm text-gray-900">Buat cabang baru otomatis jika nama cabang di CSV belum ada</strong>
                        Jika dimatikan, proses akan berhenti bila ada nama cabang di CSV yang belum terdaftar di menu Semua Cabang.
                    </span>
                </label>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="submit"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-gradient-to-r from-[#f9731f] to-[#ea580c] px-5 text-sm font-semibold text-white shadow-sm transition hover:from-[#ea580c] hover:to-[#c2410c]">
                        <i class="fas fa-magnifying-glass-chart" aria-hidden="true"></i>
                        <span>Preview & Cek Data CSV</span>
                    </button>
                    <span class="text-xs text-gray-500">Data belum disimpan ke database sebelum Anda menekan tombol Konfirmasi Import.</span>
                </div>
            </form>
        </div>

        <aside class="rounded-2xl border border-[#e9ebf0] bg-white p-6 shadow-xs space-y-4">
            <h2 class="text-base font-semibold text-[#111827]">Kemana Data Masuk & Tampil?</h2>
            <ul class="space-y-3 text-xs leading-relaxed text-gray-700">
                <li class="flex gap-2.5">
                    <i class="fas fa-store mt-0.5 text-orange-600" aria-hidden="true"></i>
                    <span><strong>Cabang (<code>branches</code>)</strong>: Nama di kolom <code>Cabang</code> dicocokkan ke outlet OQARI ({{ $branches->count() }} cabang aktif saat ini).</span>
                </li>
                <li class="flex gap-2.5">
                    <i class="fas fa-receipt mt-0.5 text-orange-600" aria-hidden="true"></i>
                    <span><strong>Transaksi (<code>orders</code>)</strong>: Tanggal <code>Sales In/Out</code>, channel (<code>Take Away</code>, <code>GoFood</code>, <code>ShopeeFood</code>, <code>GrabFood</code>), diskon, pajak, & status (<code>Sales</code> / <code>Void</code>).</span>
                </li>
                <li class="flex gap-2.5">
                    <i class="fas fa-money-bill-wave mt-0.5 text-orange-600" aria-hidden="true"></i>
                    <span><strong>Pembayaran (<code>payments</code>)</strong>: Transaksi <code>Sales</code> tercatat sesuai metode bayar (<code>Cash</code>, <code>QRIS</code>, <code>Online/Transfer</code>).</span>
                </li>
                <li class="flex gap-2.5">
                    <i class="fas fa-chart-line mt-0.5 text-emerald-600" aria-hidden="true"></i>
                    <span><strong>Tampil Otomatis</strong>: Langsung terbaca di <strong>Laporan Keuangan</strong>, <strong>Dashboard Owner</strong>, dan <strong>Pesanan Aktif</strong> sesuai tanggal aslinya.</span>
                </li>
                <li class="flex gap-2.5">
                    <i class="fas fa-shield-halved mt-0.5 text-blue-600" aria-hidden="true"></i>
                    <span><strong>Aman</strong>: Anti-duplikat (upload ulang CSV yang sama tidak menggandakan omzet), tidak memotong stok bahan, & tidak mengubah Petty Cash kasir hari ini.</span>
                </li>
            </ul>
        </aside>
    </div>

    @if($preview)
        <section class="rounded-2xl border border-orange-200 bg-white p-6 shadow-xs space-y-5">
            <div class="flex flex-col justify-between gap-4 border-b border-gray-100 pb-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-semibold text-[#111827]">2. Preview Data: {{ $fileName }}</h2>
                    <p class="text-xs text-[#7f837e]">Periksa ringkasan di bawah sebelum menyimpan transaksi ke database.</p>
                </div>

                @if($preview['summary']['importable_count'] > 0 && ($autoCreateBranches || $preview['summary']['unmapped_branch_count'] === 0))
                    <form method="POST" action="{{ route('admin.owner.import.store') }}">
                        @csrf
                        <input type="hidden" name="import_token" value="{{ $importToken }}">
                        <input type="hidden" name="auto_create_branches" value="{{ $autoCreateBranches ? '1' : '0' }}">
                        <button type="submit"
                                class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                            <i class="fas fa-file-import" aria-hidden="true"></i>
                            <span>Jalankan Import Sekarang ({{ number_format($preview['summary']['importable_count']) }} Baris)</span>
                        </button>
                    </form>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-3.5">
                    <p class="text-[11px] font-medium text-gray-500">Total Baris</p>
                    <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($preview['summary']['total_rows']) }}</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5">
                    <p class="text-[11px] font-medium text-emerald-700">Penjualan Valid</p>
                    <p class="mt-1 text-xl font-bold text-emerald-900">{{ number_format($preview['summary']['valid_sales_count']) }}</p>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5">
                    <p class="text-[11px] font-medium text-amber-700">Void / Batal</p>
                    <p class="mt-1 text-xl font-bold text-amber-900">{{ number_format($preview['summary']['void_count']) }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-3.5">
                    <p class="text-[11px] font-medium text-gray-500">Duplikat Dilewati</p>
                    <p class="mt-1 text-xl font-bold text-gray-700">{{ number_format($preview['summary']['duplicate_count']) }}</p>
                </div>
                <div class="rounded-xl border border-orange-200 bg-orange-50 p-3.5">
                    <p class="text-[11px] font-medium text-orange-700">Omzet Masuk</p>
                    <p class="mt-1 text-lg font-bold text-orange-900">Rp {{ number_format($preview['summary']['total_omzet'], 0, ',', '.') }}</p>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-gray-900 mb-2">Pemetaan Cabang Terdeteksi</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($preview['branches'] as $branch)
                        <div class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs
                            {{ $branch['status'] === 'matched' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : ($branch['status'] === 'will_create' ? 'border-blue-200 bg-blue-50 text-blue-900' : 'border-red-200 bg-red-50 text-red-900') }}">
                            <span class="font-semibold">{{ $branch['name'] }}</span>
                            <span>({{ $branch['rows'] }} baris · Rp {{ number_format($branch['omzet'], 0, ',', '.') }})</span>
                            <span class="rounded bg-white/80 px-1.5 py-0.5 text-[10px] font-semibold">
                                {{ $branch['status'] === 'matched' ? 'Cabang Ada' : ($branch['status'] === 'will_create' ? 'Akan Dibuat' : 'Belum Ada') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50 text-left font-semibold text-gray-600">
                        <tr>
                            <th class="px-3 py-2.5">Waktu</th>
                            <th class="px-3 py-2.5">No Transaksi / Bill</th>
                            <th class="px-3 py-2.5">Cabang</th>
                            <th class="px-3 py-2.5">Channel</th>
                            <th class="px-3 py-2.5">Metode</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5 text-right">Grand Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($preview['sample_rows'] as $row)
                            <tr class="{{ $row['is_duplicate'] ? 'bg-gray-50 text-gray-400' : '' }}">
                                <td class="px-3 py-2 whitespace-nowrap">{{ $row['date_label'] }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-medium text-gray-900">{{ $row['no_transaksi'] }}</div>
                                    <div class="text-[11px] text-gray-500">{{ $row['bill_number'] }}</div>
                                </td>
                                <td class="px-3 py-2">{{ $row['branch_name'] }}</td>
                                <td class="px-3 py-2">{{ $row['order_channel'] }}</td>
                                <td class="px-3 py-2">{{ $row['payment_method'] }}</td>
                                <td class="px-3 py-2">
                                    @if($row['is_duplicate'])
                                        <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-semibold text-gray-700">Duplikat</span>
                                    @elseif($row['is_void'])
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Void</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">Sales</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right font-semibold">Rp {{ number_format($row['grand_total'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($recentImports->isNotEmpty())
        <section class="rounded-2xl border border-[#e9ebf0] bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-[#111827]">Riwayat Import Terakhir</h2>
            <div class="mt-3 divide-y divide-gray-100 text-xs">
                @foreach($recentImports as $log)
                    <div class="flex flex-col justify-between gap-1 py-2.5 sm:flex-row sm:items-center">
                        <span class="text-gray-800">{{ $log->description }}</span>
                        <span class="text-gray-500">{{ $log->created_at?->timezone(config('attendance.timezone', 'Asia/Makassar'))->format('d M Y H:i') }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
