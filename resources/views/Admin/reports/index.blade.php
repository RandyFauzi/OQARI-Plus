@php
    $selectedBranchObj = (! ($isWarehouse ?? false) && ($selectedBranchId ?? null)) ? ($branches ?? collect())->firstWhere('id', $selectedBranchId) : null;
@endphp
<div x-data="{ reportTab: '{{ request('tab', ($transactionsCount === 0 && (($totalCashOut ?? 0) > 0 || ($totalCashIn ?? 0) > 0)) ? 'cash_out' : 'orders') }}' }" class="flex-1 min-h-0 overflow-y-auto overscroll-contain bg-white p-4 font-['DM_Sans',sans-serif] md:p-6 lg:p-7">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <div class="mb-1.5 flex flex-wrap items-center gap-2">
                @if($isWarehouse ?? false)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                        <i class="fas fa-warehouse text-[10px]"></i>
                        <span>Laporan Gudang Utama / Pusat</span>
                    </span>
                    <a href="{{ route('admin.reports.index', ['date' => $date, 'period' => $period, 'branch_id' => 'all']) }}" class="text-[11px] font-semibold text-[#df5826] hover:underline">
                        &larr; Kembali ke Bisnis Utama
                    </a>
                @elseif($selectedBranchObj)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-[11px] font-bold text-blue-700">
                        <i class="fas fa-store text-[10px]"></i>
                        <span>Laporan Outlet: {{ $selectedBranchObj->name }}</span>
                    </span>
                    <a href="{{ route('admin.reports.index', ['date' => $date, 'period' => $period, 'branch_id' => 'all']) }}" class="text-[11px] font-semibold text-[#df5826] hover:underline">
                        &larr; Kembali ke Bisnis Utama
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#fff0e6] border border-[#ffd2b8] px-2.5 py-0.5 text-[11px] font-bold text-[#df5826]">
                        <i class="fas fa-building text-[10px]"></i>
                        <span>Laporan Bisnis Utama (Konsolidasi)</span>
                    </span>
                @endif
            </div>
            <h1 class="text-[25px] font-semibold tracking-tight">
                @if($isWarehouse ?? false)
                    Laporan Keuangan — Gudang Utama / Pusat
                @elseif($selectedBranchObj)
                    Laporan Keuangan — {{ $selectedBranchObj->name }}
                @else
                    Laporan Keuangan Bisnis Utama
                @endif
            </h1>
            <p class="mt-1.5 text-[13px] text-[#7f837e]">Penjualan dibayar, HPP, uang masuk & keluar kasir, serta jurnal manual · {{ $timezone }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="$dispatch('open-manual-journal-modal')" class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl border border-[#df5826] bg-white hover:bg-[#fff0e6] px-4 py-2.5 text-xs font-bold text-[#df5826] shadow-xs transition cursor-pointer">
                <i class="fas fa-book-medical text-xs" aria-hidden="true"></i>
                <span>Buat Jurnal Manual</span>
            </button>
            <button type="button" @click="$dispatch('open-cash-out-modal')" class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl bg-[#df5826] hover:bg-[#c94d00] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition cursor-pointer">
                <i class="fas fa-plus-circle text-xs" aria-hidden="true"></i>
                <span>Catat Mutasi Kas</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            <i class="fas fa-check-circle mr-1.5"></i>{{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-800">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.reports.index') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-[#e9ebf0] bg-white p-5">
        <input type="hidden" name="tab" :value="reportTab">
        <div>
            <label for="report-branch" class="mb-1.5 block text-xs text-[#53565a]">Outlet / Gudang</label>
            <select id="report-branch" name="branch_id" class="h-11 rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                <option value="all" @selected(! ($isWarehouse ?? false) && ($selectedBranchId ?? null) === null)>Semua (Gudang + Outlet)</option>
                <option value="warehouse" @selected($isWarehouse ?? false)>Gudang Utama / Pusat</option>
                @foreach(($branches ?? collect()) as $branch)
                    <option value="{{ $branch->id }}" @selected(! ($isWarehouse ?? false) && ($selectedBranchId ?? null) === $branch->id)>Outlet: {{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="report-date" class="mb-1.5 block text-xs text-[#53565a]">Tanggal acuan</label><input id="report-date" type="date" name="date" value="{{ $date }}" required class="h-11 rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500"></div>
        <div><label for="report-period" class="mb-1.5 block text-xs text-[#53565a]">Periode</label><select id="report-period" name="period" class="h-11 rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">@foreach(['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'all' => 'Semua periode'] as $key => $label)<option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="report-channel" class="mb-1.5 block text-xs text-[#53565a]">Sumber / Jenis</label><select id="report-channel" name="channel" class="h-11 rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">@foreach(['all' => 'Semua sumber', 'TAKEAWAY' => 'Takeaway', 'DINE_IN' => 'Dine In', 'DELIVERY' => 'Delivery', 'WEB' => 'Web / QR Storefront', 'GOJEK' => 'Gojek', 'SHOPEE' => 'Shopee', 'GRAB' => 'Grab'] as $key => $label)<option value="{{ $key }}" @selected(($channel ?? 'all') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="report-payment" class="mb-1.5 block text-xs text-[#53565a]">Pembayaran</label><select id="report-payment" name="payment_method" class="h-11 rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">@foreach(['all' => 'Semua metode', 'CASH' => 'Tunai (Cash)', 'QRIS' => 'QRIS', 'TRANSFER' => 'Transfer', 'OTHER' => 'Aplikasi / Lainnya'] as $key => $label)<option value="{{ $key }}" @selected(($paymentMethod ?? 'all') === $key)>{{ $label }}</option>@endforeach</select></div>
        <button type="submit" class="h-11 rounded-lg border border-[#e9ebf0] px-4 text-xs font-semibold text-[#53565a] hover:bg-gray-50">Tampilkan</button>
    </form>
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-[#e9ebf0] bg-white p-5 shadow-sm">
            <p class="text-xs text-[#7f837e]">Penjualan bersih</p>
            <p class="mt-3 text-xl font-semibold">Rp {{ number_format($netSales, 0, ',', '.') }}</p>
            @if(($merchantFeeTotal ?? 0) > 0)
                <p class="mt-1 text-[11px] text-[#7f837e]">Sudah dipotong fee merchant Rp {{ number_format($merchantFeeTotal, 0, ',', '.') }}</p>
            @endif
        </div>
        <div class="rounded-xl border border-[#e9ebf0] bg-white p-5 shadow-sm">
            <p class="text-xs text-[#7f837e]">HPP tersimpan</p>
            <p class="mt-3 text-xl font-semibold">Rp {{ number_format($totalCogs, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-[#e9ebf0] bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs text-[#7f837e]">Laba kotor</p>
                <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[10.5px] font-semibold text-emerald-700">{{ $margin }}%</span>
            </div>
            <p class="mt-3 text-xl font-semibold text-emerald-700">Rp {{ number_format($grossProfit, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-[#e9ebf0] bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs text-[#7f837e]">Kas keluar tercatat</p>
                @if(($totalCashOut ?? 0) > 0)
                    <button type="button" @click="reportTab = 'cash_out'; document.getElementById('report-tables-container')?.scrollIntoView({ behavior: 'smooth' })" class="text-[10.5px] text-[#df5826] hover:text-[#c94d00] underline font-semibold cursor-pointer">
                        Rincian
                    </button>
                @endif
            </div>
            <p class="mt-3 text-xl font-semibold text-[#df5826]">Rp {{ number_format($totalCashOut ?? 0, 0, ',', '.') }}</p>
        </div>
    </div>
    <div class="mb-5 grid gap-5 lg:grid-cols-3">
        <section class="rounded-xl border border-[#e9ebf0] bg-white p-5">
            <h2 class="text-sm font-semibold">Ringkasan periode</h2>
            <dl class="mt-4 space-y-3 text-xs">
                <div class="flex justify-between"><dt class="text-[#7f837e]">Transaksi dibayar</dt><dd class="font-medium">{{ $transactionsCount }}</dd></div>
                <div class="flex justify-between"><dt class="text-[#7f837e]">Omzet kotor (harga POS)</dt><dd class="font-medium">Rp {{ number_format($grossSales, 0, ',', '.') }}</dd></div>
                @if(($merchantFeeTotal ?? 0) > 0)
                    <div class="flex justify-between"><dt class="text-[#7f837e]">Potongan fee merchant</dt><dd class="font-medium text-red-600">- Rp {{ number_format($merchantFeeTotal, 0, ',', '.') }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-[#7f837e]">Rata-rata transaksi</dt><dd class="font-medium">Rp {{ number_format($aov, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between"><dt class="text-[#7f837e]">Margin laba kotor</dt><dd class="font-medium">{{ $margin }}%</dd></div>
                @if(($manualIncomeTotal ?? 0) > 0)
                    <div class="flex justify-between"><dt class="text-[#7f837e]">Pemasukan jurnal manual</dt><dd class="font-medium text-emerald-700">+ Rp {{ number_format($manualIncomeTotal, 0, ',', '.') }}</dd></div>
                @endif
                @if(($manualExpenseTotal ?? 0) > 0)
                    <div class="flex justify-between"><dt class="text-[#7f837e]">Pengeluaran jurnal manual</dt><dd class="font-medium text-red-600">- Rp {{ number_format($manualExpenseTotal, 0, ',', '.') }}</dd></div>
                @endif
                <div class="flex justify-between items-center border-t border-[#f0f0ee] pt-2">
                    <dt class="text-[#7f837e]">Laba bersih operasional</dt>
                    <dd class="font-bold text-[#111827]">Rp {{ number_format($netOperatingProfit ?? ($grossProfit - ($totalCashOut ?? 0)), 0, ',', '.') }}</dd>
                </div>
            </dl>
        </section>
        <section class="rounded-xl border border-[#e9ebf0] bg-white p-5"><h2 class="text-sm font-semibold">Penerimaan pembayaran</h2><div class="mt-4 space-y-3 text-xs">@forelse($payments as $method => $amount)<div class="flex justify-between gap-3"><span class="text-[#7f837e]">{{ $method }}</span><span class="font-medium">Rp {{ number_format($amount, 0, ',', '.') }}</span></div>@empty<p class="text-[#7f837e]">Belum ada pembayaran.</p>@endforelse</div></section>
        <section class="rounded-xl border border-[#e9ebf0] bg-white p-5"><h2 class="text-sm font-semibold">Menu terlaris</h2><div class="mt-4 space-y-3 text-xs">@forelse($bestSellers as $item)<div class="flex justify-between gap-3"><span class="text-[#53565a]">{{ $item->product_name }}</span><span class="whitespace-nowrap text-[#7f837e]">{{ $item->total_qty }} terjual</span></div>@empty<p class="text-[#7f837e]">Belum ada penjualan.</p>@endforelse</div></section>
    </div>

    @if(! ($isWarehouse ?? false) && ($selectedBranchId ?? null) === null && ($outletBreakdown ?? collect())->isNotEmpty())
        <section class="mb-5 overflow-hidden rounded-xl border border-[#e9ebf0] bg-white shadow-sm">
            <div class="border-b border-[#e9ebf0] px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Laporan Keuangan per Outlet &amp; Gudang</h2>
                    <p class="text-[11px] text-[#7f837e]">Perbandingan performa keuangan setiap cabang dan Gudang Utama pada periode terpilih</p>
                </div>
                <span class="rounded-full bg-[#fff0e6] px-2.5 py-1 text-[10.5px] font-bold text-[#df5826]">{{ $branches->count() }} Outlet + Gudang</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-xs">
                    <thead class="bg-[#f8f9fa] text-[10.5px] uppercase tracking-wider text-[#7f837e] border-b border-[#e9ebf0]">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Outlet / Gudang</th>
                            <th class="px-5 py-3 font-semibold text-right">Transaksi</th>
                            <th class="px-5 py-3 font-semibold text-right">Penjualan Bersih</th>
                            <th class="px-5 py-3 font-semibold text-right">HPP</th>
                            <th class="px-5 py-3 font-semibold text-right">Laba Kotor</th>
                            <th class="px-5 py-3 font-semibold text-right">Kas Keluar</th>
                            <th class="px-5 py-3 font-semibold text-right">Jurnal (+/-)</th>
                            <th class="px-5 py-3 font-semibold text-right">Laba Bersih</th>
                            <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f0f0ee]">
                        @foreach($outletBreakdown as $row)
                            @php
                                $journalNet = ($row['manual_income'] ?? 0) - ($row['manual_expense'] ?? 0);
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition {{ ($row['is_warehouse'] ?? false) ? 'bg-amber-50/30' : '' }}">
                                <td class="px-5 py-3.5 font-semibold text-[#111827]">
                                    <div class="flex items-center gap-2">
                                        @if($row['is_warehouse'] ?? false)
                                            <i class="fas fa-warehouse text-amber-600 text-[11px]"></i>
                                        @endif
                                        <span>{{ $row['name'] }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right text-[#53565a]">{{ $row['transactions_count'] }}</td>
                                <td class="px-5 py-3.5 text-right font-medium">Rp {{ number_format($row['net_sales'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right text-[#7f837e]">Rp {{ number_format($row['cogs'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right font-medium text-emerald-700">Rp {{ number_format($row['gross_profit'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right text-[#df5826]">- Rp {{ number_format($row['cash_out'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right font-medium {{ $journalNet >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                                    {{ $journalNet >= 0 ? '+' : '-' }} Rp {{ number_format(abs($journalNet), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-[#111827]">Rp {{ number_format($row['net_profit'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.reports.index', ['date' => $date, 'period' => $period, 'channel' => $channel ?? 'all', 'payment_method' => $paymentMethod ?? 'all', 'branch_id' => $row['id']]) }}" class="inline-flex items-center gap-1 rounded-lg border border-[#e9ebf0] px-2.5 py-1 text-[11px] font-semibold text-[#53565a] hover:border-[#df5826] hover:text-[#df5826] transition">
                                        <span>Detail</span>
                                        <i class="fas fa-arrow-right text-[9px]"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
    
    {{-- TABBED DATA TABLES SECTION --}}
    <section id="report-tables-container" class="overflow-hidden rounded-xl border border-[#e9ebf0] bg-white shadow-sm">
        <div class="border-b border-[#e9ebf0] px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 bg-white">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="reportTab = 'orders'" 
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                        :class="reportTab === 'orders' ? 'bg-[#fff0e6] text-[#df5826] border border-[#ffd2b8] shadow-2xs font-bold' : 'text-[#7f837e] hover:text-[#111827] hover:bg-gray-50 border border-transparent'">
                    <i class="fas fa-receipt" :class="reportTab === 'orders' ? 'text-[#df5826]' : 'text-gray-400'"></i>
                    <span>Transaksi Penjualan</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold transition"
                          :class="reportTab === 'orders' ? 'bg-[#df5826] text-white' : 'bg-gray-100 text-[#53565a]'">
                        {{ $transactionsCount }}
                    </span>
                </button>
                <button type="button" @click="reportTab = 'cash_out'" 
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                        :class="reportTab === 'cash_out' ? 'bg-[#fff0e6] text-[#df5826] border border-[#ffd2b8] shadow-2xs font-bold' : 'text-[#7f837e] hover:text-[#df5826] hover:bg-orange-50/50 border border-transparent'">
                    <i class="fas fa-arrow-right-arrow-left" :class="reportTab === 'cash_out' ? 'text-[#df5826]' : 'text-gray-400'"></i>
                    <span>Uang Masuk & Keluar</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold transition"
                          :class="reportTab === 'cash_out' ? 'bg-[#df5826] text-white' : 'bg-gray-100 text-[#53565a]'">
                        {{ $cashOutTransactions->total() }}
                    </span>
                </button>
                @php
                    $journalsCount = isset($manualJournals) ? (method_exists($manualJournals, 'total') ? $manualJournals->total() : $manualJournals->count()) : 0;
                @endphp
                <button type="button" @click="reportTab = 'journals'" 
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                        :class="reportTab === 'journals' ? 'bg-[#fff0e6] text-[#df5826] border border-[#ffd2b8] shadow-2xs font-bold' : 'text-[#7f837e] hover:text-[#df5826] hover:bg-orange-50/50 border border-transparent'">
                    <i class="fas fa-book" :class="reportTab === 'journals' ? 'text-[#df5826]' : 'text-gray-400'"></i>
                    <span>Jurnal Manual</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold transition"
                          :class="reportTab === 'journals' ? 'bg-[#df5826] text-white' : 'bg-gray-100 text-[#53565a]'">
                        {{ $journalsCount }}
                    </span>
                </button>
            </div>
            
            <div class="flex items-center gap-3.5 flex-wrap">
                <div class="text-xs text-[#7f837e]">
                    <span x-show="reportTab === 'orders'">Total Penjualan Bersih: <strong class="text-[#111827]">Rp {{ number_format($netSales, 0, ',', '.') }}</strong></span>
                    <span x-show="reportTab === 'cash_out'">Masuk: <strong class="text-emerald-700 font-bold">+ Rp {{ number_format($totalCashIn ?? 0, 0, ',', '.') }}</strong> · Keluar: <strong class="text-[#df5826] font-bold">- Rp {{ number_format($totalCashOut ?? 0, 0, ',', '.') }}</strong></span>
                    <span x-show="reportTab === 'journals'">Net Jurnal: <strong class="text-[#111827]">Rp {{ number_format(($manualIncomeTotal ?? 0) - ($manualExpenseTotal ?? 0), 0, ',', '.') }}</strong></span>
                </div>

                {{-- Secondary Action Button: Ekspor XLS --}}
                <a :href="'{{ route('admin.reports.index', ['date' => $date, 'period' => $period, 'channel' => $channel ?? 'all', 'payment_method' => $paymentMethod ?? 'all', 'branch_id' => ($isWarehouse ?? false) ? 'warehouse' : ($selectedBranchId ?? 'all'), 'format' => 'xls']) }}' + (reportTab === 'journals' ? '&type=journals' : (reportTab === 'cash_out' ? '&type=cash_out' : '&type=orders'))" 
                   class="inline-flex items-center gap-1.5 rounded-lg border border-[#e9ebf0] bg-white px-3 py-1.5 text-xs font-semibold text-[#53565a] hover:bg-gray-50 hover:text-[#111827] hover:border-gray-300 shadow-2xs transition cursor-pointer"
                   title="Unduh laporan dalam format file spreadsheet Excel (XLS)">
                    <i class="fas fa-file-excel text-emerald-600" aria-hidden="true"></i>
                    <span>Ekspor XLS</span>
                </a>
            </div>
        </div>

        {{-- TAB 1: TRANSAKSI PENJUALAN --}}
        <div x-show="reportTab === 'orders'">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-xs">
                    <caption class="sr-only">Transaksi dibayar sesuai periode laporan</caption>
                    <thead class="bg-[#f8f9fa] text-[10px] uppercase tracking-wider text-[#7f837e]">
                        <tr>
                            <th scope="col" class="px-5 py-4">Transaksi</th>
                            <th scope="col" class="px-5 py-4">Pelanggan</th>
                            <th scope="col" class="px-5 py-4">Sumber / Jenis</th>
                            <th scope="col" class="px-5 py-4">Pembayaran</th>
                            <th scope="col" class="px-5 py-4 text-right">Penjualan bersih</th>
                            <th scope="col" class="px-5 py-4 text-right">HPP</th>
                            <th scope="col" class="px-5 py-4 text-right">Laba kotor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e9ebf0]">
                        @forelse($transactions as $transaction)
                            @php
                                $resolvedChannel = $transaction->resolvedChannel();
                                $isMerchant = in_array($resolvedChannel, \App\Models\Order::MerchantChannels, true);
                                $isWebOrder = $transaction->payment_channel === \App\Models\Order::StaticQrisChannel || ! empty($transaction->qr_request_id);
                                $merchantIcons = ['GOJEK' => 'pos-merchant-gojek.svg', 'SHOPEE' => 'pos-merchant-shopee.svg', 'GRAB' => 'pos-merchant-grab.svg'];
                            @endphp
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-semibold">#{{ $transaction->id }}</p>
                                    <p class="mt-1 text-[11px] text-[#7f837e]">{{ ($transaction->paid_at ?? $transaction->created_at)->timezone($timezone)->format('d M Y H:i') }}</p>
                                </td>
                                <td class="px-5 py-4">{{ $transaction->customer_name ?: 'Pelanggan' }}</td>
                                <td class="px-5 py-4">
                                    @if($isMerchant)
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-1 text-[11px] font-semibold text-[#111827]">
                                            <img src="{{ asset('images/sparta/' . ($merchantIcons[$resolvedChannel] ?? 'pos-merchant-gojek.svg')) }}" class="h-3.5 w-3.5" alt="">
                                            <span>{{ $transaction->channelLabel() }}</span>
                                        </span>
                                    @elseif($isWebOrder)
                                        <span class="inline-flex items-center gap-1 rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-semibold text-sky-800">
                                            <i class="fas fa-globe text-[10px]"></i>
                                            <span>Web · {{ $transaction->channelLabel() }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-md border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-1 text-[11px] font-medium text-[#53565a]">
                                            <i class="fas fa-cash-register text-[10px] text-[#7f837e]"></i>
                                            <span>Kasir · {{ $transaction->channelLabel() }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">{{ $transaction->payment_method ?: '—' }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($transaction->subtotal - $transaction->discount_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($transaction->total_cogs, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($transaction->subtotal - $transaction->discount_amount - $transaction->total_cogs, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-[#7f837e]">
                                    Belum ada transaksi dibayar pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="border-t border-[#e9ebf0] p-5">{{ $transactions->links() }}</div>
            @endif
        </div>

        {{-- TAB 2: UANG MASUK & KELUAR KASIR --}}
        <div x-show="reportTab === 'cash_out'">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-xs">
                    <caption class="sr-only">Daftar uang masuk dan keluar kasir sesuai periode laporan</caption>
                    <thead class="bg-[#f8f9fa] text-[10px] uppercase tracking-wider text-[#7f837e]">
                        <tr>
                            <th scope="col" class="px-5 py-4">ID & Waktu</th>
                            <th scope="col" class="px-5 py-4">Outlet / Cabang</th>
                            <th scope="col" class="px-5 py-4">Keperluan / Keterangan</th>
                            <th scope="col" class="px-5 py-4">Dicatat Oleh</th>
                            <th scope="col" class="px-5 py-4">Sesi Shift</th>
                            <th scope="col" class="px-5 py-4">Jenis</th>
                            <th scope="col" class="px-5 py-4 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e9ebf0]">
                        @forelse($cashOutTransactions as $tx)
                            @php
                                $isCashIn = $tx->type === 'CASH_IN';
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#111827]">#{{ $tx->id }}</p>
                                    <p class="mt-1 text-[11px] text-[#7f837e]">{{ $tx->created_at ? $tx->created_at->timezone($timezone)->format('d M Y H:i') : '—' }}</p>
                                </td>
                                <td class="px-5 py-4 font-medium text-[#53565a]">
                                    {{ $tx->session?->register?->branch?->name ?? 'Utama' }}
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#111827]">{{ $tx->description ?: ($isCashIn ? 'Kas Masuk' : 'Pengeluaran Kas') }}</p>
                                </td>
                                <td class="px-5 py-4 text-[#53565a]">
                                    <div class="flex items-center gap-1.5">
                                        <i class="fas fa-user text-gray-400 text-[10px]"></i>
                                        <span>{{ $tx->user?->name ?: 'Kasir / Staf' }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-[#7f837e]">
                                    Shift #{{ $tx->cash_register_session_id }}
                                    @if($tx->session?->register?->name)
                                        <span class="text-[10px] text-gray-400">({{ $tx->session->register->name }})</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if($isCashIn)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            KAS MASUK
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#fff0e6] text-[#df5826] border border-[#ffd2b8]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#df5826]"></span>
                                            KAS KELUAR
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right font-bold text-sm {{ $isCashIn ? 'text-emerald-700' : 'text-[#df5826]' }}">
                                    {{ $isCashIn ? '+' : '-' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-[#7f837e]">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <div class="w-10 h-10 rounded-full bg-[#fff0e6] text-[#df5826] flex items-center justify-center">
                                            <i class="fas fa-arrow-right-arrow-left"></i>
                                        </div>
                                        <p class="font-semibold text-xs text-[#111827]">Belum ada mutasi uang masuk atau keluar pada periode ini.</p>
                                        <p class="text-[11px] text-[#7f837e]">Gunakan tombol "Catat Mutasi Kas" di atas untuk mencatat kas masuk atau pengeluaran operasional.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($cashOutTransactions->count() > 0)
                        <tfoot class="bg-[#f8f9fa] border-t-2 border-[#e9ebf0]">
                            <tr>
                                <th colspan="6" class="px-5 py-3 text-xs font-bold text-[#53565a] uppercase">Total Periode Ini (Kas Masuk / Kas Keluar)</th>
                                <th class="px-5 py-3 text-right text-xs font-black">
                                    <span class="text-emerald-700">+ Rp {{ number_format($totalCashIn ?? 0, 0, ',', '.') }}</span>
                                    <span class="mx-1 text-gray-400">/</span>
                                    <span class="text-[#df5826]">- Rp {{ number_format($totalCashOut ?? 0, 0, ',', '.') }}</span>
                                </th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if($cashOutTransactions->hasPages())
                <div class="border-t border-[#e9ebf0] p-5">{{ $cashOutTransactions->links() }}</div>
            @endif
        </div>

        {{-- TAB 3: JURNAL MANUAL --}}
        <div x-show="reportTab === 'journals'" x-cloak>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-xs">
                    <caption class="sr-only">Jurnal manual pemasukan dan pengeluaran</caption>
                    <thead class="bg-[#f8f9fa] text-[10.5px] uppercase tracking-wider text-[#7f837e] border-b border-[#e9ebf0]">
                        <tr>
                            <th class="px-5 py-3.5 font-semibold">Tanggal</th>
                            <th class="px-5 py-3.5 font-semibold">Outlet / Pusat</th>
                            <th class="px-5 py-3.5 font-semibold">Kategori & Keterangan</th>
                            <th class="px-5 py-3.5 font-semibold">Metode</th>
                            <th class="px-5 py-3.5 font-semibold">Dicatat Oleh</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Nominal</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f0f0ee]">
                        @forelse(($manualJournals ?? collect()) as $journal)
                            @php
                                $isIncome = $journal->type === \App\Models\FinancialJournal::TypeIncome;
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <p class="font-semibold text-[#111827]">{{ $journal->entry_date?->format('d M Y') ?? '—' }}</p>
                                    @if($journal->reference_no)
                                        <p class="mt-0.5 text-[10.5px] text-[#7f837e]">Ref: {{ $journal->reference_no }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 font-medium text-[#53565a]">
                                    {{ $journal->branch?->name ?? 'Gudang Utama / Pusat' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isIncome ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                            {{ $isIncome ? 'PEMASUKAN' : 'PENGELUARAN' }} · {{ $journal->category }}
                                        </span>
                                        @if($journal->source_type === \App\Models\GoodsReceipt::class)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[9.5px] font-bold text-amber-800">
                                                <i class="fas fa-truck text-[8px]"></i> AUTO · PO
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 font-semibold text-[#111827]">{{ $journal->description }}</p>
                                </td>
                                <td class="px-5 py-4 text-[#53565a]">{{ $journal->payment_method }}</td>
                                <td class="px-5 py-4 text-[#7f837e]">{{ $journal->creator?->name ?? 'Owner' }}</td>
                                <td class="px-5 py-4 text-right font-bold text-sm {{ $isIncome ? 'text-emerald-700' : 'text-red-600' }}">
                                    {{ $isIncome ? '+' : '-' }} Rp {{ number_format($journal->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    @if($journal->source_type !== null)
                                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-1 text-[10.5px] font-medium text-[#7f837e]">
                                            <i class="fas fa-lock text-[9px]"></i>
                                            <span>Otomatis PO</span>
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('admin.reports.journals.destroy', $journal->id) }}" onsubmit="return confirm('Hapus jurnal manual ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-100 transition cursor-pointer">
                                                <i class="fas fa-trash-alt text-[10px]"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-[#7f837e]">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <div class="w-10 h-10 rounded-full bg-[#fff0e6] text-[#df5826] flex items-center justify-center">
                                            <i class="fas fa-book"></i>
                                        </div>
                                        <p class="font-semibold text-xs text-[#111827]">Belum ada jurnal manual pada periode ini.</p>
                                        <p class="text-[11px] text-[#7f837e]">Klik tombol "Buat Jurnal Manual" di atas untuk mencatat pemasukan atau pengeluaran operasional di luar kasir.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(isset($manualJournals) && method_exists($manualJournals, 'hasPages') && $manualJournals->hasPages())
                <div class="border-t border-[#e9ebf0] p-5">{{ $manualJournals->links() }}</div>
            @endif
        </div>
    </section>
    
    <p class="mt-4 text-[11px] leading-relaxed text-[#7f837e]">Periode penjualan mengikuti tanggal pesanan. Penerimaan mengikuti tanggal pembayaran. Transaksi batal dan pembayaran dibatalkan dikecualikan. Laba bersih operasional menghitung laba kotor dikurangi kas keluar kasir serta ditambah/dikurangi jurnal manual.</p>

    {{-- POP-UP MODAL CATAT KAS KELUAR --}}
    <x-cash-out-modal />

    {{-- POP-UP MODAL BUAT JURNAL MANUAL --}}
    <div x-data="{ open: false }"
         @open-manual-journal-modal.window="open = true"
         @keydown.escape.window="open = false"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overscroll-contain bg-black/50 p-3 sm:p-4">
        <div @click.outside="open = false" class="flex max-h-[90dvh] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl">
            <div class="flex shrink-0 items-center justify-between border-b border-[#e9ebf0] px-6 py-4">
                <div>
                    <h3 class="text-base font-bold text-[#111827]">Buat Jurnal Manual</h3>
                    <p class="text-xs text-[#7f837e]">Catat pemasukan atau pengeluaran Gudang Utama maupun Outlet</p>
                </div>
                <button type="button" @click="open = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.reports.journals.store') }}" class="min-h-0 flex-1 overflow-y-auto overscroll-contain space-y-4 p-6 text-xs">
                @csrf
                <input type="hidden" name="filter_branch_id" value="{{ ($isWarehouse ?? false) ? 'warehouse' : ($selectedBranchId ?? 'all') }}">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="journal-date" class="mb-1 block font-semibold text-[#53565a]">Tanggal Jurnal</label>
                        <input id="journal-date" type="date" name="entry_date" value="{{ $date }}" required class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="journal-branch" class="mb-1 block font-semibold text-[#53565a]">Outlet / Gudang</label>
                        <select id="journal-branch" name="branch_id" class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                            <option value="" @selected($isWarehouse ?? false)>Gudang Utama / Pusat (Di luar Outlet)</option>
                            @foreach(($branches ?? collect()) as $branch)
                                <option value="{{ $branch->id }}" @selected(! ($isWarehouse ?? false) && ($selectedBranchId ?? null) === $branch->id)>Outlet: {{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="journal-type" class="mb-1 block font-semibold text-[#53565a]">Jenis Jurnal</label>
                        <select id="journal-type" name="type" required class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                            <option value="{{ \App\Models\FinancialJournal::TypeExpense }}">Pengeluaran (Beban)</option>
                            <option value="{{ \App\Models\FinancialJournal::TypeIncome }}">Pemasukan (Pendapatan)</option>
                        </select>
                    </div>
                    <div>
                        <label for="journal-category" class="mb-1 block font-semibold text-[#53565a]">Kategori</label>
                        <select id="journal-category" name="category" required class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                            @foreach(\App\Models\FinancialJournal::Categories as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="journal-payment" class="mb-1 block font-semibold text-[#53565a]">Metode Pembayaran</label>
                        <select id="journal-payment" name="payment_method" required class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                            <option value="CASH">Tunai (Cash)</option>
                            <option value="TRANSFER">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                            <option value="OTHER">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label for="journal-amount" class="mb-1 block font-semibold text-[#53565a]">Nominal (Rp)</label>
                        <input id="journal-amount" type="number" name="amount" min="1" step="1" required placeholder="Contoh: 150000" class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </div>
                <div>
                    <label for="journal-desc" class="mb-1 block font-semibold text-[#53565a]">Keterangan / Deskripsi</label>
                    <input id="journal-desc" type="text" name="description" maxlength="255" required placeholder="Contoh: Bayar listrik outlet bulan ini" class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label for="journal-ref" class="mb-1 block font-semibold text-[#53565a]">No. Referensi / Bukti (Opsional)</label>
                    <input id="journal-ref" type="text" name="reference_no" maxlength="80" placeholder="Contoh: INV-2026-001" class="h-10 w-full rounded-lg border-[#e9ebf0] text-xs focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="rounded-xl border border-[#e9ebf0] px-4 py-2.5 text-xs font-semibold text-[#53565a] hover:bg-gray-50 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#df5826] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#c94d00] cursor-pointer">Simpan Jurnal</button>
                </div>
            </form>
        </div>
    </div>
</div>
