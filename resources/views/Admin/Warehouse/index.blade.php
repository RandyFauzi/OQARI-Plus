<x-cafe-operation-page title="Stok Gudang Utama" :shop="$shop">
    @php
        $format = fn ($value) => rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.') ?: '0';
        $materialPayload = $materials->map(fn ($m) => [
            'id' => (string) $m->id,
            'name' => $m->name,
            'unit' => $m->unit_label,
            'stock' => (float) ($warehouseBalances[$m->id] ?? 0),
        ])->values();
        $totalReadyItems = $materials->filter(fn ($m) => (float) ($warehouseBalances[$m->id] ?? 0) > 0)->count();
        $totalValuation = $materials->sum(fn ($m) => (float) ($warehouseBalances[$m->id] ?? 0) * (float) $m->cost_per_unit);
        $hasDispatchErrors = $errors->hasAny(['branch_id', 'items', 'items.*', 'notes', 'request_id']) || old('items') !== null;
        $initialItems = collect(old('items', [['raw_material_id' => '', 'quantity' => '']]))
            ->map(fn ($row) => [
                'raw_material_id' => (string) ($row['raw_material_id'] ?? ''),
                'quantity' => (string) ($row['quantity'] ?? ''),
                'open' => false,
                'search' => '',
            ])
            ->values()
            ->all();
        $branchPayload = $branches->map(fn ($b) => [
            'id' => (string) $b->id,
            'name' => $b->name,
            'address' => $b->address ?? '',
        ])->values();
    @endphp

    <div class="space-y-6" x-data="{
        activeTab: 'stock',
        search: '',
        dispatchModalOpen: @js($hasDispatchErrors),
        branchOpen: false,
        branchSearch: '',
        branches: @js($branchPayload),
        branchId: @js((string) old('branch_id', $branches->first()?->id ?? '')),
        notes: @js((string) old('notes', '')),
        requestId: @js((string) old('request_id', (string) \Illuminate\Support\Str::uuid())),
        materials: @js($materialPayload),
        rows: @js($initialItems),
        formError: '',
        openDispatchModal(prefillMaterialId = '') {
            this.requestId = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : this.requestId;
            this.formError = '';
            this.branchOpen = false;
            if (prefillMaterialId) {
                this.rows = [{ raw_material_id: String(prefillMaterialId), quantity: '', open: false, search: '' }];
            } else if (!this.rows.length) {
                this.rows = [{ raw_material_id: '', quantity: '', open: false, search: '' }];
            } else {
                this.rows.forEach(r => { r.open = false; });
            }
            this.dispatchModalOpen = true;
        },
        addRow() {
            this.rows.forEach(r => { r.open = false; });
            this.rows.push({ raw_material_id: '', quantity: '', open: false, search: '' });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },
        selectedBranch() {
            return this.branches.find(b => b.id === String(this.branchId)) || null;
        },
        filteredBranches() {
            const q = (this.branchSearch || '').trim().toLowerCase();
            if (!q) return this.branches;
            return this.branches.filter(b => b.name.toLowerCase().includes(q) || (b.address || '').toLowerCase().includes(q));
        },
        filteredMaterials(q) {
            const term = (q || '').trim().toLowerCase();
            if (!term) return this.materials;
            return this.materials.filter(m => m.name.toLowerCase().includes(term) || m.unit.toLowerCase().includes(term));
        },
        materialById(id) {
            return this.materials.find(m => m.id === String(id)) || null;
        },
        availableStock(id) {
            const mat = this.materialById(id);
            return mat ? mat.stock : 0;
        },
        validateDispatchSubmit(event) {
            this.formError = '';
            if (this.branches.length > 0 && !this.branchId) {
                this.formError = 'Pilih outlet tujuan terlebih dahulu.';
                event.preventDefault();
                return;
            }
            const missingMaterial = this.rows.some(r => !r.raw_material_id || !(Number(r.quantity) > 0));
            if (missingMaterial) {
                this.formError = 'Lengkapi pilihan bahan baku dan jumlah keluar pada setiap baris.';
                event.preventDefault();
            }
        },
        formatQty(val) {
            const num = Number(val || 0);
            if (!Number.isFinite(num)) return '0';
            return Number(num.toFixed(4)).toString();
        },
        matchesSearch(name) {
            if (!this.search.trim()) return true;
            return name.toLowerCase().includes(this.search.trim().toLowerCase());
        }
    }" @keydown.escape.window="dispatchModalOpen = false; branchOpen = false; rows.forEach(r => r.open = false)">

        {{-- Page Header --}}
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-[25px] font-semibold leading-tight tracking-tight text-[#111827]">Stok Gudang Utama</h1>
                <p class="mt-0.5 text-[13px] text-[#53565a]">
                    Stok dari PO masuk ke sini. Catat barang keluar agar stok gudang berkurang &amp; stok bahan outlet langsung bertambah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @can('view-purchases')
                    <a href="{{ route('admin.purchases.index') }}"
                       class="inline-flex h-[40px] items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[13px] font-semibold text-[#53565a] shadow-2xs transition hover:border-[#ffd2b8] hover:text-[#df5826]">
                        <i class="fas fa-truck text-[12px]" aria-hidden="true"></i>
                        <span>Pembelian (PO)</span>
                    </a>
                @endcan
                <button type="button" @click="openDispatchModal()"
                        class="inline-flex h-[40px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-[13px] font-semibold text-white shadow-[0px_2px_4px_rgba(223,88,38,0.25)] transition hover:bg-[#c94d00]">
                    <i class="fas fa-arrow-right-from-bracket text-[12px]" aria-hidden="true"></i>
                    <span>Catat Barang Keluar</span>
                </button>
            </div>
        </header>

        {{-- KPI Cards --}}
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex h-[104px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Total Bahan</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-boxes-stacked text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="flex items-baseline justify-between">
                    <span class="text-[22px] font-bold tabular-nums text-[#111827]">{{ $materials->count() }}</span>
                    <span class="text-[11px] text-[#7f837e]">{{ $totalReadyItems }} tersedia</span>
                </dd>
            </div>

            <div class="flex h-[104px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Nilai Stok Gudang</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <i class="fas fa-coins text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd>
                    <span class="text-[20px] font-bold tabular-nums text-[#111827]">Rp {{ number_format($totalValuation, 0, ',', '.') }}</span>
                </dd>
            </div>

            <div class="flex h-[104px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">PO Masuk Terbaru</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                        <i class="fas fa-file-invoice text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="flex items-baseline justify-between">
                    <span class="text-[22px] font-bold tabular-nums text-[#111827]">{{ $receipts->count() }}</span>
                    <span class="text-[11px] text-[#7f837e]">Penerimaan terakhir</span>
                </dd>
            </div>

            <div class="flex h-[104px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Pengambilan Outlet</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                        <i class="fas fa-truck-ramp-box text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="flex items-baseline justify-between">
                    <span class="text-[22px] font-bold tabular-nums text-[#111827]">{{ $dispatches->total() }}</span>
                    <span class="text-[11px] text-[#7f837e]">Total transaksi keluar</span>
                </dd>
            </div>
        </dl>

        {{-- Navigation Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e9ebf0] pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="activeTab = 'stock'"
                        :class="activeTab === 'stock' ? 'bg-[#fff6f0] text-[#df5826] border-[#ffd2b8]' : 'bg-white text-[#53565a] border-[#e9ebf0] hover:text-[#111827]'"
                        class="cursor-pointer rounded-[10px] border px-3.5 py-2 text-[12.5px] font-semibold transition">
                    Stok Gudang Saat Ini
                </button>
                <button type="button" @click="activeTab = 'dispatches'"
                        :class="activeTab === 'dispatches' ? 'bg-[#fff6f0] text-[#df5826] border-[#ffd2b8]' : 'bg-white text-[#53565a] border-[#e9ebf0] hover:text-[#111827]'"
                        class="cursor-pointer rounded-[10px] border px-3.5 py-2 text-[12.5px] font-semibold transition">
                    Riwayat Barang Keluar ({{ $dispatches->total() }})
                </button>
                <button type="button" @click="activeTab = 'receipts'"
                        :class="activeTab === 'receipts' ? 'bg-[#fff6f0] text-[#df5826] border-[#ffd2b8]' : 'bg-white text-[#53565a] border-[#e9ebf0] hover:text-[#111827]'"
                        class="cursor-pointer rounded-[10px] border px-3.5 py-2 text-[12.5px] font-semibold transition">
                    Riwayat PO Masuk ({{ $receipts->count() }})
                </button>
            </div>

            <div x-show="activeTab === 'stock'" class="flex h-[36px] w-full items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-3 sm:w-64">
                <i class="fas fa-search text-[12px] text-gray-400" aria-hidden="true"></i>
                <input type="search" x-model="search" placeholder="Cari bahan baku..."
                       class="w-full border-0 bg-transparent p-0 text-[12px] text-[#111827] placeholder-[#7f837e] focus:outline-none focus:ring-0">
            </div>
        </div>

        {{-- TAB 1: Stok Gudang Saat Ini --}}
        <section x-show="activeTab === 'stock'" class="overflow-hidden rounded-[14px] border border-[#e9ebf0] bg-white shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="border-b border-[#e9ebf0] bg-[#f8f9fa] text-[11px] font-bold uppercase tracking-wider text-[#53565a]">
                        <tr>
                            <th class="px-5 py-3.5">Nama Bahan</th>
                            <th class="px-5 py-3.5">Stok di Gudang Utama</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f1f3f5]">
                        @forelse($materials as $material)
                            @php
                                $qty = (float) ($warehouseBalances[$material->id] ?? 0);
                            @endphp
                            <tr x-show="matchesSearch(@js($material->name))" class="hover:bg-[#fafbfc]">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-[#111827]">{{ $material->name }}</p>
                                    <p class="text-[11px] text-[#7f837e]">Harga satuan: Rp {{ number_format((float) $material->cost_per_unit, 0, ',', '.') }} / {{ $material->unit_label }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="text-[15px] font-bold tabular-nums text-[#111827]">{{ $format($qty) }}</span>
                                    <span class="ml-1 text-[12px] text-[#7f837e]">{{ $material->unit_label }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($qty <= 0)
                                        <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">Kosong</span>
                                    @elseif($material->min_stock > 0 && $qty <= (float) $material->min_stock)
                                        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">Menipis</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Tersedia</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button type="button"
                                            @click="openDispatchModal('{{ $material->id }}')"
                                            @disabled($qty <= 0)
                                            class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[8px] border border-[#ffd2b8] bg-[#fff6f0] px-3 text-[12px] font-semibold text-[#df5826] transition hover:bg-[#ffe9db] disabled:cursor-not-allowed disabled:opacity-40">
                                        <i class="fas fa-arrow-right-from-bracket text-[10px]" aria-hidden="true"></i>
                                        <span>Keluarkan</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center text-[#7f837e]">
                                    Belum ada bahan baku terdaftar. Tambahkan bahan di menu <strong>Bahan &amp; Stok</strong> atau terima PO terlebih dahulu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TAB 2: Riwayat Barang Keluar ke Outlet --}}
        <section x-show="activeTab === 'dispatches'" x-cloak class="overflow-hidden rounded-[14px] border border-[#e9ebf0] bg-white shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="border-b border-[#e9ebf0] bg-[#f8f9fa] text-[11px] font-bold uppercase tracking-wider text-[#53565a]">
                        <tr>
                            <th class="px-5 py-3.5">Waktu</th>
                            <th class="px-5 py-3.5">Bahan Baku</th>
                            <th class="px-5 py-3.5">Outlet Tujuan</th>
                            <th class="px-5 py-3.5">Jumlah Keluar</th>
                            <th class="px-5 py-3.5">Petugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f1f3f5]">
                        @forelse($dispatches as $dispatch)
                            <tr class="hover:bg-[#fafbfc]">
                                <td class="px-5 py-3.5 text-[12px] text-[#53565a]">{{ $dispatch->created_at?->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-3.5 font-semibold text-[#111827]">{{ $dispatch->rawMaterial?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-0.5 text-[11px] font-semibold text-[#111827]">
                                        <i class="fas fa-store text-[10px] text-[#df5826]" aria-hidden="true"></i>
                                        {{ $dispatch->toLocation?->name ?? 'Outlet' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold tabular-nums text-[#df5826]">
                                    -{{ $format($dispatch->sent_quantity) }} {{ $dispatch->rawMaterial?->unit_label }}
                                </td>
                                <td class="px-5 py-3.5 text-[12px] text-[#53565a]">{{ $dispatch->sender?->name ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-[#7f837e]">Belum ada riwayat pengambilan barang ke outlet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($dispatches->hasPages())
                <div class="border-t border-[#e9ebf0] px-5 py-3">{{ $dispatches->links() }}</div>
            @endif
        </section>

        {{-- TAB 3: Riwayat PO Masuk --}}
        <section x-show="activeTab === 'receipts'" x-cloak class="overflow-hidden rounded-[14px] border border-[#e9ebf0] bg-white shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
            <div class="divide-y divide-[#f1f3f5]">
                @forelse($receipts as $receipt)
                    <div class="p-5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-emerald-50 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-700">PO #{{ $receipt->purchase_order_id }}</span>
                                <span class="text-[13px] font-bold text-[#111827]">{{ $receipt->purchaseOrder?->supplier?->name ?? 'Supplier' }}</span>
                                <span class="text-[12px] text-[#7f837e]">· Surat Jalan: {{ $receipt->delivery_reference }}</span>
                            </div>
                            <span class="text-[11px] text-[#7f837e]">{{ $receipt->created_at?->format('d M Y, H:i') }} · {{ $receipt->receiver?->name }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($receipt->items as $line)
                                @if((float) $line->accepted_quantity > 0)
                                    <span class="rounded-lg border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-1 text-[11.5px] font-medium text-[#111827]">
                                        {{ $line->purchaseOrderItem?->rawMaterial?->name }}:
                                        <strong class="text-emerald-700">+{{ $format($line->accepted_quantity) }} {{ $line->purchaseOrderItem?->rawMaterial?->unit_label }}</strong>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-[#7f837e]">Belum ada penerimaan PO yang masuk ke Gudang Utama.</div>
                @endforelse
            </div>
        </section>

        {{-- POPUP MODAL: Catat Barang Keluar (Pengambilan Outlet) --}}
        <div x-show="dispatchModalOpen" x-cloak class="fixed inset-0 z-[120] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="warehouse-dispatch-title">
            <div class="fixed inset-0 bg-black/50 backdrop-blur-xs" @click="dispatchModalOpen = false"></div>

            <div class="relative z-10 flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-[#e9ebf0] px-6 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[#fff6f0] text-[#df5826]">
                            <i class="fas fa-truck-ramp-box text-[15px]" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h2 id="warehouse-dispatch-title" class="text-[17px] font-bold text-[#111827]">Pengambilan Barang ke Outlet</h2>
                            <p class="mt-0.5 text-[12px] text-[#7f837e]">Setelah dikonfirmasi, stok Gudang Utama berkurang dan stok bahan di outlet tujuan langsung bertambah.</p>
                        </div>
                    </div>
                    <button type="button" @click="dispatchModalOpen = false" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.warehouse.dispatch') }}" @submit="validateDispatchSubmit($event)" class="flex flex-1 flex-col overflow-hidden">
                    @csrf
                    <input type="hidden" name="request_id" :value="requestId">

                    <div class="flex-1 space-y-5 overflow-y-auto p-6">
                        <div x-show="formError" x-cloak class="rounded-[10px] border border-red-200 bg-red-50 px-3.5 py-2.5 text-[12px] font-medium text-red-700" x-text="formError"></div>

                        @if($shop->branches_enabled)
                            <div class="relative space-y-1.5" @click.outside="branchOpen = false">
                                <label class="block text-[12px] font-semibold text-[#111827]">Outlet Tujuan <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="branch_id" :value="branchId">
                                <button type="button" @click="branchOpen = !branchOpen; rows.forEach(r => r.open = false)"
                                        class="flex h-[42px] w-full cursor-pointer items-center justify-between gap-2 rounded-[10px] border bg-white px-3.5 text-left text-[13px] transition"
                                        :class="branchOpen ? 'border-[#df5826] ring-2 ring-[#df5826]/15' : 'border-[#e9ebf0] hover:border-gray-300'">
                                    <span class="flex min-w-0 items-center gap-2">
                                        <i class="fas fa-store text-[12px] text-[#df5826] shrink-0" aria-hidden="true"></i>
                                        <span class="truncate" :class="selectedBranch() ? 'font-semibold text-[#111827]' : 'text-[#7f837e]'"
                                              x-text="selectedBranch() ? selectedBranch().name : 'Pilih outlet tujuan'"></span>
                                    </span>
                                    <i class="fas fa-chevron-down text-[11px] text-[#7f837e] transition-transform shrink-0"
                                       :class="branchOpen ? 'rotate-180 text-[#df5826]' : ''" aria-hidden="true"></i>
                                </button>

                                <div x-show="branchOpen" x-cloak
                                     class="absolute left-0 right-0 top-[calc(100%+4px)] z-40 overflow-hidden rounded-[12px] border border-[#e9ebf0] bg-white shadow-xl">
                                    @if($branches->count() > 5)
                                        <div class="border-b border-[#f1f3f5] p-2">
                                            <div class="flex items-center gap-2 rounded-[8px] border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-1.5 focus-within:border-[#df5826] focus-within:bg-white">
                                                <i class="fas fa-search text-[11px] text-gray-400"></i>
                                                <input type="text" x-model="branchSearch" placeholder="Cari outlet..."
                                                       class="w-full border-none bg-transparent text-[12px] text-[#111827] outline-none">
                                            </div>
                                        </div>
                                    @endif
                                    <div class="max-h-52 overflow-y-auto p-1.5 space-y-0.5">
                                        <template x-for="branch in filteredBranches()" :key="branch.id">
                                            <button type="button" @click="branchId = branch.id; branchOpen = false; branchSearch = ''"
                                                    class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-[8px] px-3 py-2 text-left text-[12.5px] transition"
                                                    :class="String(branchId) === branch.id ? 'bg-[#fff6f0] font-semibold text-[#df5826]' : 'text-[#111827] hover:bg-[#f8f9fa]'">
                                                <div class="min-w-0">
                                                    <div class="truncate" x-text="branch.name"></div>
                                                    <div x-show="branch.address" class="truncate text-[11px] font-normal text-[#7f837e]" x-text="branch.address"></div>
                                                </div>
                                                <i x-show="String(branchId) === branch.id" class="fas fa-check text-[11px] text-[#df5826] shrink-0"></i>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[12px] font-semibold text-[#111827]">Daftar Barang yang Diambil <span class="text-rose-500">*</span></span>
                                <button type="button" @click="addRow()" class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-[#fff6f0] px-2.5 py-1 text-[12px] font-semibold text-[#df5826] hover:bg-[#ffe9db] transition">
                                    <i class="fas fa-plus text-[10px]" aria-hidden="true"></i>
                                    <span>Tambah Baris Bahan</span>
                                </button>
                            </div>

                            <template x-for="(row, index) in rows" :key="index">
                                <div class="rounded-[12px] border border-[#e9ebf0] bg-[#f8f9fa] p-3.5 space-y-2.5">
                                    <div class="grid gap-3 sm:grid-cols-12 sm:items-end">
                                        <div class="relative space-y-1 sm:col-span-7" @click.outside="row.open = false">
                                            <label class="block text-[11px] font-semibold text-[#53565a]">Bahan Baku</label>
                                            <input type="hidden" :name="'items[' + index + '][raw_material_id]'" :value="row.raw_material_id">
                                            <button type="button" @click="const wasOpen = row.open; rows.forEach(r => r.open = false); branchOpen = false; row.open = !wasOpen"
                                                    class="flex h-[40px] w-full cursor-pointer items-center justify-between gap-2 rounded-[10px] border bg-white px-3 text-left text-[12.5px] transition"
                                                    :class="row.open ? 'border-[#df5826] ring-2 ring-[#df5826]/15' : 'border-[#e9ebf0] hover:border-gray-300'">
                                                <span class="truncate" :class="materialById(row.raw_material_id) ? 'font-medium text-[#111827]' : 'text-[#7f837e]'"
                                                      x-text="materialById(row.raw_material_id) ? materialById(row.raw_material_id).name : 'Pilih bahan baku'"></span>
                                                <i class="fas fa-chevron-down text-[10px] text-[#7f837e] transition-transform shrink-0"
                                                   :class="row.open ? 'rotate-180 text-[#df5826]' : ''" aria-hidden="true"></i>
                                            </button>

                                            <div x-show="row.open" x-cloak
                                                 class="absolute left-0 right-0 top-[calc(100%+4px)] z-40 overflow-hidden rounded-[12px] border border-[#e9ebf0] bg-white shadow-xl">
                                                <div class="border-b border-[#f1f3f5] p-2">
                                                    <div class="flex items-center gap-2 rounded-[8px] border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-1.5 focus-within:border-[#df5826] focus-within:bg-white">
                                                        <i class="fas fa-search text-[11px] text-gray-400"></i>
                                                        <input type="text" x-model="row.search" placeholder="Cari bahan baku..."
                                                               class="w-full border-none bg-transparent text-[12px] text-[#111827] outline-none">
                                                    </div>
                                                </div>
                                                <div class="max-h-48 overflow-y-auto p-1.5 space-y-0.5">
                                                    <template x-for="mat in filteredMaterials(row.search)" :key="mat.id">
                                                        <button type="button" @click="row.raw_material_id = mat.id; row.open = false; row.search = ''"
                                                                class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-[8px] px-3 py-2 text-left text-[12px] transition"
                                                                :class="String(row.raw_material_id) === mat.id ? 'bg-[#fff6f0] font-semibold text-[#df5826]' : 'text-[#111827] hover:bg-[#f8f9fa]'">
                                                            <div class="min-w-0">
                                                                <div class="truncate" x-text="mat.name"></div>
                                                                <div class="text-[11px] font-normal" :class="mat.stock > 0 ? 'text-[#7f837e]' : 'text-red-500'"
                                                                     x-text="'Stok Gudang: ' + formatQty(mat.stock) + ' ' + mat.unit"></div>
                                                            </div>
                                                            <i x-show="String(row.raw_material_id) === mat.id" class="fas fa-check text-[11px] text-[#df5826] shrink-0"></i>
                                                        </button>
                                                    </template>
                                                    <p x-show="filteredMaterials(row.search).length === 0" class="px-3 py-3 text-center text-[11.5px] text-[#7f837e]">Bahan tidak ditemukan.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="space-y-1 sm:col-span-4">
                                            <label class="block text-[11px] font-semibold text-[#53565a] whitespace-nowrap">Jumlah Keluar</label>
                                            <div class="flex h-[40px] items-center overflow-hidden rounded-[10px] border border-[#e9ebf0] bg-white focus-within:border-[#df5826] focus-within:ring-2 focus-within:ring-[#df5826]/15">
                                                <input type="number" step="0.000001" min="0.000001" :max="availableStock(row.raw_material_id) || null"
                                                       :name="'items[' + index + '][quantity]'" x-model="row.quantity" required placeholder="0"
                                                       class="h-full w-full border-0 bg-transparent px-3 text-[13px] font-semibold text-[#111827] focus:outline-none focus:ring-0">
                                                <span x-show="materialById(row.raw_material_id)"
                                                      class="shrink-0 border-l border-[#f1f3f5] bg-[#f8f9fa] px-2.5 py-2 text-[11px] font-semibold text-[#53565a]"
                                                      x-text="materialById(row.raw_material_id)?.unit || ''"></span>
                                            </div>
                                        </div>

                                        <div class="sm:col-span-1 flex justify-end">
                                            <button type="button" @click="removeRow(index)" x-show="rows.length > 1"
                                                    class="flex h-[40px] w-[40px] cursor-pointer items-center justify-center rounded-[10px] border border-red-200 bg-white text-red-600 transition hover:bg-red-50" title="Hapus baris">
                                                <i class="fas fa-trash-can text-[12px]" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <p x-show="row.raw_material_id" class="flex flex-wrap items-center gap-x-2 text-[11.5px] text-[#53565a]">
                                        <span>Stok Gudang: <strong class="text-[#111827]" x-text="formatQty(availableStock(row.raw_material_id)) + ' ' + (materialById(row.raw_material_id)?.unit || '')"></strong></span>
                                        <template x-if="Number(row.quantity) > 0">
                                            <span>
                                                · Sisa setelah keluar:
                                                <strong :class="(availableStock(row.raw_material_id) - Number(row.quantity)) < 0 ? 'text-red-600' : 'text-emerald-700'"
                                                        x-text="formatQty(availableStock(row.raw_material_id) - Number(row.quantity)) + ' ' + (materialById(row.raw_material_id)?.unit || '')"></strong>
                                            </span>
                                        </template>
                                    </p>
                                </div>
                            </template>
                        </div>

                        <div class="space-y-1.5">
                            <label for="dispatch-notes" class="block text-[12px] font-semibold text-[#111827]">Catatan / Nama Pengambil (Opsional)</label>
                            <input id="dispatch-notes" type="text" name="notes" x-model="notes" maxlength="250"
                                   placeholder="Contoh: Diambil oleh Budi untuk stok minggu ini"
                                   class="block h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[12.5px] text-[#111827] placeholder-[#7f837e] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-[#e9ebf0] bg-[#f8f9fa] px-6 py-4">
                        <button type="button" @click="dispatchModalOpen = false"
                                class="h-[40px] cursor-pointer rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[13px] font-semibold text-[#53565a] transition hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit"
                                class="inline-flex h-[40px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-5 text-[13px] font-semibold text-white shadow-[0px_2px_4px_rgba(223,88,38,0.25)] transition hover:bg-[#c94d00]">
                            <i class="fas fa-check text-[12px]" aria-hidden="true"></i>
                            <span>Konfirmasi &amp; Keluarkan Stok</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-cafe-operation-page>
