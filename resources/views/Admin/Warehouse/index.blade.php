<x-cafe-operation-page title="Stok Gudang Utama" :shop="$shop">
    @php
        $format = fn ($value) => rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.') ?: '0';
        $materialPayload = $materials->map(fn ($m) => [
            'id' => (string) $m->id,
            'name' => $m->name,
            'unit' => $m->unit_label,
            'stock' => (float) ($warehouseBalances[$m->id] ?? 0),
        ])->values();
        $branchPayload = $branches->map(fn ($b) => [
            'id' => (string) $b->id,
            'name' => $b->name,
            'is_primary' => (bool) $b->is_primary,
        ])->values();
        $totalReadyItems = $materials->filter(fn ($m) => (float) ($warehouseBalances[$m->id] ?? 0) > 0)->count();
        $totalValuation = $materials->sum(fn ($m) => (float) ($warehouseBalances[$m->id] ?? 0) * (float) $m->cost_per_unit);
        $hasDispatchErrors = $errors->hasAny(['branch_id', 'items', 'items.*', 'notes', 'request_id']) || old('items') !== null;
        $availableUnits = array_merge(config('inventory.units', []), $shop->custom_units ?? []);
        $unitLockedMap = array_flip($unitLockedIds ?? []);
        $initialItems = collect(old('items', [['raw_material_id' => '', 'quantity' => '']]))
            ->values()
            ->map(fn ($row, $idx) => [
                'key' => 'row-' . $idx . '-' . \Illuminate\Support\Str::random(4),
                'raw_material_id' => (string) ($row['raw_material_id'] ?? ''),
                'quantity' => (string) ($row['quantity'] ?? ''),
            ])
            ->all();
    @endphp

    <div class="space-y-6" x-data="{
        activeTab: 'stock',
        search: '',
        dispatchModalOpen: @js($hasDispatchErrors),
        targetType: @js((string) old('target_type', 'outlet')),
        branchesEnabled: @js((bool) $shop->branches_enabled),
        branches: @js($branchPayload),
        branchId: @js((string) old('branch_id', $branches->first()?->id ?? '')),
        notes: @js((string) old('notes', '')),
        requestId: @js((string) old('request_id', (string) \Illuminate\Support\Str::uuid())),
        materials: @js($materialPayload),
        rows: @js($initialItems),
        clientError: '',
        submitting: false,
        reviseModalOpen: false,
        reviseSubmitting: false,
        reviseData: { id: '', material: '', unit: '', from: '', to: '', old_qty: 0, new_qty: '', reason: '', action: '' },
        editMaterialModalOpen: false,
        editMaterialSubmitting: false,
        editMaterial: { id: '', name: '', unit: 'pcs', cost_per_unit: '0', minimum_stock: '0', unit_locked: false, action: '' },
        openEditMaterialModal(id, name, unit, costPerUnit, minStock, unitLocked, actionUrl) {
            this.editMaterial = {
                id: String(id),
                name: String(name ?? ''),
                unit: String(unit ?? 'pcs').toLowerCase(),
                cost_per_unit: String(costPerUnit ?? '0'),
                minimum_stock: String(minStock ?? '0'),
                unit_locked: Boolean(unitLocked),
                action: actionUrl,
            };
            this.editMaterialSubmitting = false;
            this.editMaterialModalOpen = true;
        },
        closeEditMaterialModal() {
            this.editMaterialModalOpen = false;
        },
        openReviseModal(id, material, unit, from, to, oldQty, actionUrl) {
            this.reviseData = { id, material, unit, from, to, old_qty: Number(oldQty || 0), new_qty: String(oldQty ?? ''), reason: '', action: actionUrl };
            this.reviseSubmitting = false;
            this.reviseModalOpen = true;
        },
        nextKey() {
            return 'row-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6);
        },
        openDispatchModal(prefillMaterialId = '') {
            this.requestId = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : this.requestId;
            this.clientError = '';
            this.submitting = false;
            if (prefillMaterialId) {
                this.rows = [{ key: this.nextKey(), raw_material_id: String(prefillMaterialId), quantity: '' }];
            } else if (!this.rows.length) {
                this.rows = [{ key: this.nextKey(), raw_material_id: '', quantity: '' }];
            }
            this.dispatchModalOpen = true;
        },
        closeDispatchModal() {
            this.dispatchModalOpen = false;
            this.$dispatch('close-warehouse-dropdowns');
        },
        addRow() {
            this.rows.push({ key: this.nextKey(), raw_material_id: '', quantity: '' });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },
        branchById(id) {
            return this.branches.find(b => b.id === String(id)) || null;
        },
        materialById(id) {
            return this.materials.find(m => m.id === String(id)) || null;
        },
        isMaterialUsedElsewhere(materialId, currentIndex) {
            if (!materialId) return false;
            return this.rows.some((r, idx) => idx !== currentIndex && String(r.raw_material_id) === String(materialId));
        },
        availableStock(id) {
            const mat = this.materialById(id);
            return mat ? mat.stock : 0;
        },
        formatQty(val) {
            const num = Number(val || 0);
            if (!Number.isFinite(num)) return '0';
            return Number(num.toFixed(4)).toString();
        },
        matchesSearch(name) {
            if (!this.search.trim()) return true;
            return name.toLowerCase().includes(this.search.trim().toLowerCase());
        },
        submitDispatchForm(e) {
            if (this.submitting) {
                e.preventDefault();
                return;
            }
            if (this.targetType === 'outlet' && this.branchesEnabled && !this.branchId) {
                e.preventDefault();
                this.clientError = 'Pilih outlet tujuan terlebih dahulu.';
                return;
            }
            const missingMaterial = this.rows.some(r => !r.raw_material_id);
            if (missingMaterial) {
                e.preventDefault();
                this.clientError = 'Pilih bahan baku pada setiap baris sebelum konfirmasi.';
                return;
            }
            this.clientError = '';
            this.submitting = true;
        }
    }" @keydown.escape.window="closeDispatchModal(); closeEditMaterialModal()">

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

        @if(($pendingIncomingTransfers ?? collect())->isNotEmpty())
            <section class="rounded-[14px] border border-emerald-200 bg-emerald-50/60 p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <i class="fas fa-truck-arrow-right text-sm" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h2 class="text-[14px] font-bold text-[#111827]">Barang Masuk Menunggu Konfirmasi ({{ $pendingIncomingTransfers->count() }})</h2>
                            <p class="text-[12px] text-[#53565a]">Konfirmasi penerimaan agar stok langsung masuk ke saldo Gudang Utama.</p>
                        </div>
                    </div>
                </div>
                <div class="space-y-2">
                    @foreach($pendingIncomingTransfers as $incoming)
                        <div class="flex flex-col gap-3 rounded-[10px] border border-emerald-200/80 bg-white p-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[13px] font-bold text-[#111827]">{{ $incoming->rawMaterial?->name ?? '-' }}</span>
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                        {{ $incoming->fromLocation?->name ?? 'Central Kitchen' }} → Gudang Utama
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[12px] text-[#53565a]">
                                    Dikirim: <strong>{{ $format($incoming->sent_quantity) }}</strong> {{ $incoming->rawMaterial?->unit_label }}
                                    @if((float) $incoming->received_quantity > 0)
                                        · Sudah diterima: <strong>{{ $format($incoming->received_quantity) }}</strong>
                                    @endif
                                </p>
                            </div>
                            <form method="POST" action="{{ route('admin.warehouse.transfers.receive', $incoming) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="number" name="quantity" step="0.000001"
                                       min="{{ max(0.000001, (float) $incoming->received_quantity) }}"
                                       max="{{ (float) $incoming->sent_quantity }}"
                                       value="{{ $format($incoming->sent_quantity) }}"
                                       class="h-[36px] w-28 rounded-[8px] border border-[#e9ebf0] bg-white px-2.5 text-[12px] tabular-nums text-[#111827] outline-none focus:border-emerald-600" required>
                                <button type="submit"
                                        class="inline-flex h-[36px] cursor-pointer items-center gap-1.5 rounded-[8px] bg-emerald-600 px-3.5 text-[12px] font-semibold text-white transition hover:bg-emerald-700">
                                    <i class="fas fa-check text-[11px]" aria-hidden="true"></i>
                                    <span>Konfirmasi Masuk</span>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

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
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button type="button"
                                                @click="openEditMaterialModal(
                                                    '{{ $material->id }}',
                                                    @js($material->name),
                                                    @js(strtolower((string) $material->unit)),
                                                    @js((string) (float) $material->cost_per_unit),
                                                    @js((string) (float) $material->minimum_stock),
                                                    {{ isset($unitLockedMap[(string) $material->id]) ? 'true' : 'false' }},
                                                    @js(route('admin.warehouse.materials.update', ['id' => $material->id]))
                                                )"
                                                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[8px] border border-[#e9ebf0] bg-white px-3 text-[12px] font-semibold text-[#53565a] transition hover:border-[#ffd2b8] hover:text-[#df5826]">
                                            <i class="fas fa-pen-to-square text-[10px]" aria-hidden="true"></i>
                                            <span>Edit</span>
                                        </button>
                                        <button type="button"
                                                @click="openDispatchModal('{{ $material->id }}')"
                                                @disabled($qty <= 0)
                                                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[8px] border border-[#ffd2b8] bg-[#fff6f0] px-3 text-[12px] font-semibold text-[#df5826] transition hover:bg-[#ffe9db] disabled:cursor-not-allowed disabled:opacity-40">
                                            <i class="fas fa-arrow-right-from-bracket text-[10px]" aria-hidden="true"></i>
                                            <span>Keluarkan</span>
                                        </button>
                                    </div>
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
                            @can('dispatch-stock')
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            @endcan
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
                                @can('dispatch-stock')
                                    <td class="px-5 py-3.5 text-right">
                                        @if($dispatch->received_at)
                                            <button type="button"
                                                    @click="openReviseModal('{{ $dispatch->id }}', '{{ addslashes($dispatch->rawMaterial?->name ?? '-') }}', '{{ addslashes($dispatch->rawMaterial?->unit_label ?? '') }}', 'Gudang Utama', '{{ addslashes($dispatch->toLocation?->name ?? 'Outlet') }}', {{ (float) $dispatch->sent_quantity }}, '{{ route('admin.warehouse.transfers.revise', $dispatch) }}')"
                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-[8px] border border-[#e9ebf0] bg-white px-2.5 py-1 text-[11px] font-semibold text-[#53565a] transition hover:border-[#df5826] hover:bg-[#fff6f0] hover:text-[#df5826]">
                                                <i class="fas fa-pen-to-square text-[10px]" aria-hidden="true"></i>
                                                <span>Revisi</span>
                                            </button>
                                        @endif
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-[#7f837e]">Belum ada riwayat pengambilan barang ke outlet.</td>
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
            <div class="fixed inset-0 bg-black/50 backdrop-blur-xs" @click="closeDispatchModal()"></div>

            <div class="relative z-10 flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-[#e9ebf0] px-6 py-4">
                    <div>
                        <h2 id="warehouse-dispatch-title" class="text-[17px] font-bold text-[#111827]">Pengambilan Barang ke Outlet</h2>
                        <p class="mt-0.5 text-[12px] text-[#7f837e]">Setelah dikonfirmasi, stok Gudang Utama berkurang dan stok bahan di outlet tujuan langsung bertambah.</p>
                    </div>
                    <button type="button" @click="closeDispatchModal()" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.warehouse.dispatch') }}" @submit="submitDispatchForm($event)" class="flex flex-1 flex-col overflow-hidden">
                    @csrf
                    <input type="hidden" name="request_id" :value="requestId">
                    <input type="hidden" name="target_type" :value="targetType">

                    <div class="flex-1 space-y-4 overflow-y-auto p-6" @scroll="$dispatch('close-warehouse-dropdowns')">
                        <div x-show="clientError" x-cloak class="flex items-center gap-2 rounded-[10px] border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-[12px] font-semibold text-rose-700">
                            <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                            <span x-text="clientError"></span>
                        </div>

                        <div>
                            <label class="block text-[12px] font-semibold text-[#111827]">Tujuan Pengambilan <span class="text-red-500">*</span></label>
                            <div class="mt-1.5 grid grid-cols-2 gap-2">
                                <button type="button"
                                        @click="targetType = 'outlet'; clientError = ''"
                                        class="flex h-[40px] cursor-pointer items-center justify-center gap-2 rounded-[10px] border text-[12.5px] font-semibold transition"
                                        :class="targetType === 'outlet' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826]' : 'border-[#e9ebf0] bg-[#f8f9fa] text-[#53565a] hover:bg-white'">
                                    <i class="fas fa-store text-[11px]" aria-hidden="true"></i>
                                    <span>Outlet</span>
                                </button>
                                <button type="button"
                                        @click="targetType = 'kitchen'; clientError = ''"
                                        class="flex h-[40px] cursor-pointer items-center justify-center gap-2 rounded-[10px] border text-[12.5px] font-semibold transition"
                                        :class="targetType === 'kitchen' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826]' : 'border-[#e9ebf0] bg-[#f8f9fa] text-[#53565a] hover:bg-white'">
                                    <i class="fas fa-utensils text-[11px]" aria-hidden="true"></i>
                                    <span>Central Kitchen</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="targetType === 'kitchen'" x-cloak class="rounded-[10px] border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-[12px] text-amber-900">
                            <i class="fas fa-circle-info mr-1.5 text-amber-600" aria-hidden="true"></i>
                            Stok Gudang Utama akan berkurang dan langsung masuk ke stok <strong>Central Kitchen</strong>.
                        </div>

                        @if($shop->branches_enabled)
                            <div x-show="targetType === 'outlet'" x-data="{
                                    open: false,
                                    query: '',
                                    pos: { top: 0, bottom: 0, left: 0, width: 300, dropUp: false },
                                    get popoverStyle() {
                                        return this.pos.dropUp
                                            ? `position: fixed; bottom: calc(100vh - ${this.pos.bottom}px); left: ${this.pos.left}px; width: ${this.pos.width}px; z-index: 99999;`
                                            : `position: fixed; top: ${this.pos.top}px; left: ${this.pos.left}px; width: ${this.pos.width}px; z-index: 99999;`;
                                    },
                                    get filtered() {
                                        const q = this.query.trim().toLowerCase();
                                        if (!q) return branches;
                                        return branches.filter(b => b.name.toLowerCase().includes(q));
                                    },
                                    updatePos() {
                                        if (!this.$refs.branchTrigger) return;
                                        const rect = this.$refs.branchTrigger.getBoundingClientRect();
                                        const dropUp = (window.innerHeight - rect.bottom) < 280 && rect.top > 280;
                                        const width = Math.max(rect.width, 280);
                                        const left = Math.min(Math.max(16, rect.left), window.innerWidth - width - 16);
                                        this.pos = {
                                            top: Math.round(rect.bottom + 6),
                                            bottom: Math.round(rect.top - 6),
                                            left: Math.round(left),
                                            width: Math.round(width),
                                            dropUp,
                                        };
                                    },
                                    toggle() {
                                        if (this.open) { this.open = false; return; }
                                        this.$dispatch('close-warehouse-dropdowns');
                                        this.updatePos();
                                        this.open = true;
                                        this.$nextTick(() => this.$refs.branchSearchInput?.focus());
                                    },
                                    select(b) {
                                        branchId = b.id;
                                        this.open = false;
                                        this.query = '';
                                        clientError = '';
                                    }
                                }"
                                @close-warehouse-dropdowns.window="open = false">
                                <label class="block text-[12px] font-semibold text-[#111827]">Outlet Tujuan <span class="text-red-500">*</span></label>
                                <input type="hidden" name="branch_id" :value="branchId">

                                <button type="button"
                                        x-ref="branchTrigger"
                                        @click.stop="toggle()"
                                        class="mt-1.5 flex h-[42px] w-full cursor-pointer items-center justify-between gap-2 rounded-[10px] border bg-[#f8f9fa] px-3.5 text-left text-[13px] transition-all outline-none shadow-2xs"
                                        :class="open ? 'border-[#df5826] bg-white ring-2 ring-[#df5826]/15' : 'border-[#e9ebf0] hover:border-gray-300 hover:bg-white'">
                                    <span class="flex min-w-0 items-center gap-2 truncate">
                                        <template x-if="branchById(branchId)">
                                            <span class="flex items-center gap-2 truncate font-medium text-[#111827]">
                                                <i class="fas fa-store text-[11px] text-[#df5826] shrink-0" aria-hidden="true"></i>
                                                <span class="truncate" x-text="branchById(branchId).name"></span>
                                            </span>
                                        </template>
                                        <template x-if="!branchById(branchId)">
                                            <span class="flex items-center gap-2 text-[#9ca3af] text-[12.5px]">
                                                <i class="fas fa-store text-gray-400 text-xs" aria-hidden="true"></i>
                                                <span>-- Pilih Outlet Tujuan --</span>
                                            </span>
                                        </template>
                                    </span>
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full transition-colors"
                                          :class="open ? 'bg-[#fff6f0] text-[#df5826]' : 'text-gray-400'">
                                        <i class="fas fa-chevron-down text-[10px] transition-transform duration-200" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
                                    </span>
                                </button>

                                <template x-teleport="body">
                                    <div x-show="open"
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                         x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                                         x-cloak
                                         @click.outside="if (!$refs.branchTrigger?.contains($event.target)) { open = false; query = ''; }"
                                         @keydown.escape.window="open = false"
                                         :style="popoverStyle"
                                         class="rounded-[16px] border border-[#e5e7eb] bg-white p-3 shadow-[0_24px_60px_-12px_rgba(15,23,42,0.28),0_6px_20px_rgba(15,23,42,0.08)] font-sans">
                                        <div class="mb-2 flex items-center justify-between border-b border-[#f1f3f5] pb-2 text-[11px]">
                                            <div class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-[#111827]">
                                                <i class="fas fa-store text-[#df5826]" aria-hidden="true"></i>
                                                <span>Daftar Outlet</span>
                                            </div>
                                            <span class="rounded-full border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-0.5 text-[10px] font-semibold text-[#7f837e]"
                                                  x-text="filtered.length + ' outlet'"></span>
                                        </div>

                                        <div class="relative mb-2.5">
                                            <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400" aria-hidden="true"></i>
                                            <input type="text"
                                                   x-ref="branchSearchInput"
                                                   x-model="query"
                                                   placeholder="Cari outlet..."
                                                   style="padding-left: 36px; padding-right: 32px;"
                                                   class="w-full rounded-[10px] border border-[#e5e7eb] bg-[#f8f9fa] py-2 text-[12px] text-[#111827] placeholder:text-[#9ca3af] outline-none transition-all focus:border-[#df5826] focus:bg-white focus:ring-2 focus:ring-[#df5826]/10">
                                            <button type="button"
                                                    x-show="query.length > 0"
                                                    @click="query = ''; $refs.branchSearchInput?.focus()"
                                                    class="absolute right-2.5 top-1/2 flex h-5 w-5 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full text-[11px] text-gray-400 transition hover:bg-gray-200 hover:text-gray-600">
                                                <i class="fas fa-times" aria-hidden="true"></i>
                                            </button>
                                        </div>

                                        <div class="custom-scroll max-h-48 space-y-1 overflow-y-auto pr-1" x-show="filtered.length > 0">
                                            <template x-for="b in filtered" :key="b.id">
                                                <button type="button"
                                                        @click="select(b)"
                                                        class="group flex w-full cursor-pointer items-center justify-between rounded-[10px] border px-3 py-2 text-left text-[12px] transition-all"
                                                        :class="String(branchId) === b.id ? 'border-[#ffdec9] bg-[#fff6f0] font-semibold text-[#df5826]' : 'border-transparent text-[#374151] hover:bg-gray-50'">
                                                    <span class="flex items-center gap-2.5 truncate">
                                                        <span class="h-2 w-2 shrink-0 rounded-full transition-transform group-hover:scale-125"
                                                              :class="String(branchId) === b.id ? 'bg-[#df5826]' : 'bg-gray-300'"></span>
                                                        <span class="truncate" x-text="b.name"></span>
                                                    </span>
                                                    <span x-show="String(branchId) === b.id"
                                                          class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#df5826] text-[9px] text-white">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </span>
                                                </button>
                                            </template>
                                        </div>

                                        <div x-show="filtered.length === 0" class="py-4 text-center text-[12px] text-[#7f837e]">
                                            Outlet tidak ditemukan.
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @endif

                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[12px] font-semibold text-[#111827]">Daftar Barang yang Diambil <span class="text-red-500">*</span></span>
                                <button type="button" @click="addRow()" class="cursor-pointer text-[12px] font-semibold text-[#df5826] hover:underline">
                                    + Tambah Baris Bahan
                                </button>
                            </div>

                            <template x-for="(row, index) in rows" :key="row.key">
                                <div class="rounded-[12px] border border-[#e9ebf0] bg-[#f8f9fa] p-3 space-y-2">
                                    <div class="grid gap-2.5 sm:grid-cols-12 sm:items-end">
                                        <div class="sm:col-span-7"
                                             x-data="{
                                                 open: false,
                                                 query: '',
                                                 pos: { top: 0, bottom: 0, left: 0, width: 320, dropUp: false },
                                                 get popoverStyle() {
                                                     return this.pos.dropUp
                                                         ? `position: fixed; bottom: calc(100vh - ${this.pos.bottom}px); left: ${this.pos.left}px; width: ${this.pos.width}px; z-index: 99999;`
                                                         : `position: fixed; top: ${this.pos.top}px; left: ${this.pos.left}px; width: ${this.pos.width}px; z-index: 99999;`;
                                                 },
                                                 get filtered() {
                                                     const q = this.query.trim().toLowerCase();
                                                     if (!q) return materials;
                                                     return materials.filter(m => m.name.toLowerCase().includes(q) || m.unit.toLowerCase().includes(q));
                                                 },
                                                 updatePos() {
                                                     if (!this.$refs.matTrigger) return;
                                                     const rect = this.$refs.matTrigger.getBoundingClientRect();
                                                     const dropUp = (window.innerHeight - rect.bottom) < 300 && rect.top > 300;
                                                     const width = Math.max(rect.width, 300);
                                                     const left = Math.min(Math.max(16, rect.left), window.innerWidth - width - 16);
                                                     this.pos = {
                                                         top: Math.round(rect.bottom + 6),
                                                         bottom: Math.round(rect.top - 6),
                                                         left: Math.round(left),
                                                         width: Math.round(width),
                                                         dropUp,
                                                     };
                                                 },
                                                 toggle() {
                                                     if (this.open) { this.open = false; return; }
                                                     this.$dispatch('close-warehouse-dropdowns');
                                                     this.updatePos();
                                                     this.open = true;
                                                     this.$nextTick(() => this.$refs.matSearchInput?.focus());
                                                 },
                                                 select(mat) {
                                                     row.raw_material_id = mat.id;
                                                     this.open = false;
                                                     this.query = '';
                                                     clientError = '';
                                                 }
                                             }"
                                             @close-warehouse-dropdowns.window="open = false">
                                            <label class="block text-[11px] font-semibold text-[#53565a]">Bahan Baku</label>
                                            <input type="hidden" :name="'items[' + index + '][raw_material_id]'" :value="row.raw_material_id">

                                            <button type="button"
                                                    x-ref="matTrigger"
                                                    @click.stop="toggle()"
                                                    class="mt-1 flex h-[38px] w-full cursor-pointer items-center justify-between gap-2 rounded-[10px] border bg-white px-3 text-left text-[12.5px] transition-all outline-none shadow-2xs"
                                                    :class="open ? 'border-[#df5826] ring-2 ring-[#df5826]/15' : 'border-[#e9ebf0] hover:border-gray-300'">
                                                <span class="flex min-w-0 items-center gap-2 truncate">
                                                    <template x-if="materialById(row.raw_material_id)">
                                                        <span class="flex items-center gap-1.5 truncate font-medium text-[#111827]">
                                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#df5826]"></span>
                                                            <span class="truncate" x-text="materialById(row.raw_material_id).name"></span>
                                                            <span class="shrink-0 text-[11px] font-normal text-[#7f837e]"
                                                                  x-text="'(' + formatQty(materialById(row.raw_material_id).stock) + ' ' + materialById(row.raw_material_id).unit + ')'"></span>
                                                        </span>
                                                    </template>
                                                    <template x-if="!materialById(row.raw_material_id)">
                                                        <span class="flex items-center gap-2 text-[#9ca3af] text-[12px]">
                                                            <i class="fas fa-boxes-stacked text-gray-400 text-xs" aria-hidden="true"></i>
                                                            <span>-- Pilih Bahan --</span>
                                                        </span>
                                                    </template>
                                                </span>
                                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full transition-colors"
                                                      :class="open ? 'bg-[#fff6f0] text-[#df5826]' : 'text-gray-400'">
                                                    <i class="fas fa-chevron-down text-[10px] transition-transform duration-200" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
                                                </span>
                                            </button>

                                            <template x-teleport="body">
                                                <div x-show="open"
                                                     x-transition:enter="transition ease-out duration-150"
                                                     x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                     x-transition:leave="transition ease-in duration-100"
                                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                                     x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                                                     x-cloak
                                                     @click.outside="if (!$refs.matTrigger?.contains($event.target)) { open = false; query = ''; }"
                                                     @keydown.escape.window="open = false"
                                                     :style="popoverStyle"
                                                     class="rounded-[16px] border border-[#e5e7eb] bg-white p-3 shadow-[0_24px_60px_-12px_rgba(15,23,42,0.28),0_6px_20px_rgba(15,23,42,0.08)] font-sans">
                                                    <div class="mb-2 flex items-center justify-between border-b border-[#f1f3f5] pb-2 text-[11px]">
                                                        <div class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-[#111827]">
                                                            <i class="fas fa-boxes-stacked text-[#df5826]" aria-hidden="true"></i>
                                                            <span>Daftar Bahan Baku</span>
                                                        </div>
                                                        <span class="rounded-full border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-0.5 text-[10px] font-semibold text-[#7f837e]"
                                                              x-text="filtered.length + ' bahan'"></span>
                                                    </div>

                                                    <div class="relative mb-2.5">
                                                        <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400" aria-hidden="true"></i>
                                                        <input type="text"
                                                               x-ref="matSearchInput"
                                                               x-model="query"
                                                               placeholder="Cari nama atau satuan bahan..."
                                                               style="padding-left: 36px; padding-right: 32px;"
                                                               class="w-full rounded-[10px] border border-[#e5e7eb] bg-[#f8f9fa] py-2 text-[12px] text-[#111827] placeholder:text-[#9ca3af] outline-none transition-all focus:border-[#df5826] focus:bg-white focus:ring-2 focus:ring-[#df5826]/10">
                                                        <button type="button"
                                                                x-show="query.length > 0"
                                                                @click="query = ''; $refs.matSearchInput?.focus()"
                                                                class="absolute right-2.5 top-1/2 flex h-5 w-5 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full text-[11px] text-gray-400 transition hover:bg-gray-200 hover:text-gray-600">
                                                            <i class="fas fa-times" aria-hidden="true"></i>
                                                        </button>
                                                    </div>

                                                    <div class="custom-scroll max-h-52 space-y-1 overflow-y-auto pr-1" x-show="filtered.length > 0">
                                                        <template x-for="mat in filtered" :key="mat.id">
                                                            <button type="button"
                                                                    @click="select(mat)"
                                                                    class="group flex w-full cursor-pointer items-center justify-between gap-2 rounded-[10px] border px-3 py-2 text-left text-[12px] transition-all"
                                                                    :class="String(row.raw_material_id) === mat.id ? 'border-[#ffdec9] bg-[#fff6f0] font-semibold text-[#df5826]' : 'border-transparent text-[#374151] hover:bg-gray-50'">
                                                                <span class="flex min-w-0 items-center gap-2.5 truncate">
                                                                    <span class="h-2 w-2 shrink-0 rounded-full transition-transform group-hover:scale-125"
                                                                          :class="String(row.raw_material_id) === mat.id ? 'bg-[#df5826]' : 'bg-gray-300'"></span>
                                                                    <span class="truncate" x-text="mat.name"></span>
                                                                </span>
                                                                <span class="flex shrink-0 items-center gap-1.5">
                                                                    <span x-show="isMaterialUsedElsewhere(mat.id, index)"
                                                                          class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">Dipilih</span>
                                                                    <span class="rounded-md px-1.5 py-0.5 text-[10.5px] font-medium tabular-nums"
                                                                          :class="mat.stock <= 0 ? 'bg-red-50 text-red-600' : 'bg-[#f8f9fa] text-[#53565a]'"
                                                                          x-text="formatQty(mat.stock) + ' ' + mat.unit"></span>
                                                                    <span x-show="String(row.raw_material_id) === mat.id"
                                                                          class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#df5826] text-[9px] text-white">
                                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                                    </span>
                                                                </span>
                                                            </button>
                                                        </template>
                                                    </div>

                                                    <div x-show="filtered.length === 0" class="py-4 text-center text-[12px] text-[#7f837e]">
                                                        Bahan baku tidak ditemukan.
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <div class="sm:col-span-4">
                                            <label class="block text-[11px] font-semibold text-[#53565a]">
                                                Jumlah Keluar <span x-show="materialById(row.raw_material_id)" x-text="'(' + (materialById(row.raw_material_id)?.unit || '') + ')'"></span>
                                            </label>
                                            <input type="number" step="0.000001" min="0.000001" :max="availableStock(row.raw_material_id) || null"
                                                   :name="'items[' + index + '][quantity]'" x-model="row.quantity" required placeholder="0"
                                                   class="mt-1 block h-[38px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-[12.5px] text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                                        </div>

                                        <div class="sm:col-span-1 flex justify-end">
                                            <button type="button" @click="removeRow(index)" x-show="rows.length > 1"
                                                    class="flex h-[38px] w-[38px] cursor-pointer items-center justify-center rounded-[10px] border border-red-200 bg-white text-red-600 hover:bg-red-50" title="Hapus baris">
                                                <i class="fas fa-trash-can text-[12px]" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <p x-show="row.raw_material_id" class="text-[11px] text-[#53565a]">
                                        Tersedia di Gudang: <strong x-text="formatQty(availableStock(row.raw_material_id)) + ' ' + (materialById(row.raw_material_id)?.unit || '')"></strong>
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

                        <div>
                            <label for="dispatch-notes" class="block text-[12px] font-semibold text-[#111827]">Catatan / Nama Pengambil (Opsional)</label>
                            <input id="dispatch-notes" type="text" name="notes" x-model="notes" maxlength="250"
                                   placeholder="Contoh: Diambil oleh Budi untuk stok minggu ini"
                                   class="mt-1.5 block h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-[12.5px] text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-[#e9ebf0] bg-[#f8f9fa] px-6 py-4">
                        <button type="button" @click="closeDispatchModal()"
                                class="h-[40px] cursor-pointer rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[13px] font-semibold text-[#53565a] hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting"
                                class="inline-flex h-[40px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-5 text-[13px] font-semibold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-60">
                            <i class="fas fa-check text-[12px]" aria-hidden="true"></i>
                            <span x-text="submitting ? 'Menyimpan...' : 'Konfirmasi & Keluarkan Stok'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- POPUP MODAL: REVISI BARANG KELUAR --}}
        @can('dispatch-stock')
            <div x-show="reviseModalOpen" x-cloak class="fixed inset-0 z-[130] flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-[2px]" @click="reviseModalOpen = false"></div>
                <div class="relative z-10 w-full max-w-md overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-[#e9ebf0] px-6 py-4">
                        <div>
                            <h2 class="text-[16px] font-bold text-[#111827]">Revisi Jumlah Barang Keluar</h2>
                            <p class="mt-0.5 text-[12px] text-[#7f837e]" x-text="reviseData.material + ' (' + reviseData.from + ' → ' + reviseData.to + ')'"></p>
                        </div>
                        <button type="button" @click="reviseModalOpen = false" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>
                    <form method="POST" :action="reviseData.action" @submit="reviseSubmitting = true" class="space-y-4 p-6">
                        @csrf
                        @method('PATCH')
                        <div class="rounded-[10px] border border-[#e9ebf0] bg-[#f8f9fa] px-3.5 py-2.5 text-[12px] text-[#53565a]">
                            Jumlah tercatat sebelumnya: <strong class="text-[#111827]" x-text="formatQty(reviseData.old_qty) + ' ' + reviseData.unit"></strong>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[12px] font-semibold text-[#111827]">
                                Jumlah Aktual Diambil / Diterima <span x-text="'(' + reviseData.unit + ')'"></span> <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="quantity" x-model="reviseData.new_qty" min="0" step="0.000001" required
                                   class="h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[13px] tabular-nums text-[#111827] outline-none focus:border-[#df5826]">
                            <p class="text-[11px]"
                               :class="(Number(reviseData.new_qty || 0) - reviseData.old_qty) < 0 ? 'text-emerald-700' : ((Number(reviseData.new_qty || 0) - reviseData.old_qty) > 0 ? 'text-amber-700' : 'text-[#7f837e]')"
                               x-text="(Number(reviseData.new_qty || 0) - reviseData.old_qty) < 0
                                   ? 'Selisih ' + formatQty(Math.abs(Number(reviseData.new_qty || 0) - reviseData.old_qty)) + ' ' + reviseData.unit + ' akan dikembalikan ke ' + reviseData.from + '.'
                                   : ((Number(reviseData.new_qty || 0) - reviseData.old_qty) > 0
                                       ? 'Tambahan ' + formatQty(Number(reviseData.new_qty || 0) - reviseData.old_qty) + ' ' + reviseData.unit + ' akan dipotong dari ' + reviseData.from + '.'
                                       : 'Tidak ada selisih jumlah.')"></p>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[12px] font-semibold text-[#111827]">Alasan Revisi (Tercatat di Log Aktivitas) <span class="text-rose-500">*</span></label>
                            <input type="text" name="reason" x-model="reviseData.reason" maxlength="250" required
                                   placeholder="Contoh: Di outlet hanya terambil 89 pcs, 11 pcs kembali ke gudang"
                                   class="h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[12.5px] text-[#111827] outline-none focus:border-[#df5826]">
                        </div>
                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button type="button" @click="reviseModalOpen = false"
                                    class="h-[38px] cursor-pointer rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[12px] font-semibold text-[#111827] hover:bg-gray-50">
                                Batal
                            </button>
                            <button type="submit" :disabled="reviseSubmitting"
                                    class="inline-flex h-[38px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-[12px] font-semibold text-white hover:bg-[#c94d00] disabled:opacity-60">
                                <i class="fas fa-check text-[11px]" aria-hidden="true"></i>
                                <span x-text="reviseSubmitting ? 'Menyimpan...' : 'Simpan Revisi'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan

        {{-- POPUP MODAL: EDIT DATA BAHAN --}}
        <div x-show="editMaterialModalOpen" x-cloak class="fixed inset-0 z-[130] flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-black/50 backdrop-blur-[2px]" @click="closeEditMaterialModal()"></div>
            <div class="relative z-10 w-full max-w-md overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-[#e9ebf0] px-6 py-4">
                    <div>
                        <h2 class="text-[16px] font-bold text-[#111827]">Edit Data Bahan</h2>
                        <p class="mt-0.5 text-[12px] text-[#7f837e]">Perbaiki nama bahan, satuan, harga satuan, atau stok minimum.</p>
                    </div>
                    <button type="button" @click="closeEditMaterialModal()" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Tutup modal Edit Data Bahan">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>
                <form method="POST" :action="editMaterial.action" @submit="editMaterialSubmitting = true" class="space-y-4 p-6">
                    @csrf
                    @method('PATCH')
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#111827]">Nama Bahan <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="editMaterial.name" maxlength="120" required
                               placeholder="Contoh: Daging Patty"
                               class="h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[13px] text-[#111827] outline-none focus:border-[#df5826]">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#111827]">Satuan <span class="text-rose-500">*</span></label>
                        <template x-if="editMaterial.unit_locked">
                            <input type="hidden" name="unit" :value="editMaterial.unit">
                        </template>
                        <select :name="editMaterial.unit_locked ? '' : 'unit'"
                                x-model="editMaterial.unit"
                                :disabled="editMaterial.unit_locked"
                                class="h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-[13px] text-[#111827] outline-none focus:border-[#df5826] disabled:cursor-not-allowed disabled:bg-[#f8f9fa] disabled:text-[#7f837e]">
                            @foreach ($availableUnits as $unitKey => $unitLabel)
                                <option value="{{ strtolower((string) $unitKey) }}">{{ $unitLabel }}</option>
                            @endforeach
                        </select>
                        <p x-show="editMaterial.unit_locked" x-cloak class="text-[11px] text-amber-700">
                            Satuan dikunci karena bahan sudah memiliki stok, resep, atau riwayat mutasi.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-[12px] font-semibold text-[#111827]">Harga Satuan (Rp)</label>
                            <input type="number" name="cost_per_unit" x-model="editMaterial.cost_per_unit" min="0" step="0.000001"
                                   class="h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[13px] tabular-nums text-[#111827] outline-none focus:border-[#df5826]">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[12px] font-semibold text-[#111827]">Stok Minimum</label>
                            <input type="number" name="minimum_stock" x-model="editMaterial.minimum_stock" min="0" step="0.000001"
                                   class="h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[13px] tabular-nums text-[#111827] outline-none focus:border-[#df5826]">
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" @click="closeEditMaterialModal()"
                                class="h-[38px] cursor-pointer rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[12px] font-semibold text-[#111827] hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="editMaterialSubmitting"
                                class="inline-flex h-[38px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-[12px] font-semibold text-white hover:bg-[#c94d00] disabled:opacity-60">
                            <i class="fas fa-check text-[11px]" aria-hidden="true"></i>
                            <span x-text="editMaterialSubmitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-cafe-operation-page>
