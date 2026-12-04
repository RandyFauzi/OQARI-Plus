<x-cafe-operation-page title="Stok Outlet" :shop="$shop">
    @php
        $materialPayload = $materials->map(function ($m) use ($warehouseBalances) {
            $lower = mb_strtolower($m->name);
            $isPriority = str_contains($lower, 'roti')
                || preg_match('/\bbun\b/i', $lower) === 1
                || str_contains($lower, 'daging')
                || str_contains($lower, 'patty')
                || str_contains($lower, 'beef');

            return [
                'id' => (string) $m->id,
                'name' => $m->name,
                'unit' => $m->unit_label,
                'minimum_stock' => (float) ($m->minimum_stock ?? 0),
                'warehouse_stock' => (float) ($warehouseBalances[$m->id] ?? 0),
                'is_priority' => $isPriority,
            ];
        })->values();
    @endphp

    <div class="space-y-5" x-data="{
        outlets: @js($outletTabs),
        materials: @js($materialPayload),
        activeOutletId: @js((string) ($outletTabs->first()['id'] ?? '')),
        statusFilter: 'all',
        search: '',
        activeOutlet() {
            return this.outlets.find(o => o.id === String(this.activeOutletId)) || this.outlets[0] || null;
        },
        outletStock(outlet, materialId) {
            if (!outlet || !outlet.balances) return 0;
            return Number(outlet.balances[String(materialId)] ?? 0);
        },
        itemStatus(outlet, mat) {
            const qty = this.outletStock(outlet, mat.id);
            if (qty <= 0) return 'empty';
            if (mat.minimum_stock > 0 && qty <= mat.minimum_stock) return 'low';
            return 'safe';
        },
        lowOrEmptyCount(outlet) {
            return this.materials.filter(m => this.itemStatus(outlet, m) !== 'safe').length;
        },
        safeCount(outlet) {
            return this.materials.filter(m => this.itemStatus(outlet, m) === 'safe').length;
        },
        filteredMaterials() {
            const outlet = this.activeOutlet();
            const q = this.search.trim().toLowerCase();
            return this.materials.filter(m => {
                const status = this.itemStatus(outlet, m);
                const statusOk = this.statusFilter === 'all'
                    || (this.statusFilter === 'alert' && status !== 'safe')
                    || (this.statusFilter === 'safe' && status === 'safe');
                const searchOk = !q || m.name.toLowerCase().includes(q) || m.unit.toLowerCase().includes(q);
                return statusOk && searchOk;
            });
        },
        formatQty(val) {
            const num = Number(val || 0);
            if (!Number.isFinite(num)) return '0';
            return Number(num.toFixed(4)).toLocaleString('id-ID');
        }
    }">
        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex flex-col gap-1">
                <h1 class="text-[20px] font-bold tracking-tight text-[#111827] md:text-[22px]">Stok Outlet</h1>
                <p class="text-[13px] text-[#53565a]">Pantau stok bahan baku di setiap outlet secara langsung tanpa perlu membuka dashboard outlet.</p>
            </div>

            <a href="{{ route('admin.warehouse.index') }}"
               class="inline-flex h-[36px] shrink-0 items-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-[12px] font-semibold text-white shadow-[0px_2px_4px_rgba(223,88,38,0.25)] transition hover:bg-[#c94d00]">
                <i class="fas fa-truck-fast text-[12px]" aria-hidden="true"></i>
                <span>Kirim Stok dari Gudang</span>
            </a>
        </div>

        {{-- Outlet Selector Tabs --}}
        <div class="flex items-center gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Pilih Outlet">
            <template x-for="outlet in outlets" :key="outlet.id">
                <button type="button"
                        role="tab"
                        :aria-selected="String(activeOutletId) === outlet.id"
                        @click="activeOutletId = outlet.id"
                        class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-[12px] border px-4 py-2.5 text-[12.5px] font-semibold transition"
                        :class="String(activeOutletId) === outlet.id
                            ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826] shadow-[0px_2px_6px_rgba(223,88,38,0.12)]'
                            : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-gray-300 hover:text-[#111827]'">
                    <i class="fas fa-store text-[12px]" aria-hidden="true"></i>
                    <span x-text="outlet.name"></span>
                    <span x-show="outlet.is_primary" class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-[#53565a]">Utama</span>
                    <span x-show="lowOrEmptyCount(outlet) > 0"
                          class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold tabular-nums text-rose-700"
                          x-text="lowOrEmptyCount(outlet) + ' perlu isi'"></span>
                </button>
            </template>
        </div>

        {{-- KPI Cards for Active Outlet --}}
        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
            <div class="relative flex h-[108px] items-start justify-between overflow-hidden rounded-[14px] border border-[#e9ebf0] bg-[#f9731f] p-4 text-white shadow-[0px_4px_14px_rgba(249,115,31,0.18)]">
                <div class="pointer-events-none absolute -right-3 -top-2 flex h-[104px] w-[104px] items-center justify-center opacity-15">
                    <i class="fas fa-boxes-stacked text-[76px]" aria-hidden="true"></i>
                </div>
                <div class="relative z-10 flex h-full flex-col justify-between">
                    <span class="text-[12px] font-medium text-white/95" x-text="'Total Bahan · ' + (activeOutlet()?.name || 'Outlet')"></span>
                    <div class="flex flex-col gap-0.5">
                        <span class="text-[26px] font-bold leading-tight tabular-nums text-white" x-text="materials.length"></span>
                        <span class="text-[11px] text-white/90">Roti &amp; Daging diprioritaskan di atas</span>
                    </div>
                </div>
            </div>

            <div class="flex h-[108px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 drop-shadow-[0px_2px_4px_rgba(38,39,35,0.04)]">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#53565a]">Stok Aman</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <i class="fas fa-circle-check text-[13px]" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="flex flex-col">
                    <span class="text-[24px] font-bold leading-[28px] tabular-nums text-[#111827]" x-text="safeCount(activeOutlet())"></span>
                    <span class="text-[11px] text-[#7f837e]">Di atas batas minimum outlet</span>
                </div>
            </div>

            <div class="flex h-[108px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 drop-shadow-[0px_2px_4px_rgba(38,39,35,0.04)]">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#53565a]">Stok Menipis / Habis</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                        <i class="fas fa-triangle-exclamation text-[13px]" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="flex flex-col">
                    <span class="text-[24px] font-bold leading-[28px] tabular-nums text-rose-600" x-text="lowOrEmptyCount(activeOutlet())"></span>
                    <span class="text-[11px] text-[#7f837e]">Perlu kirim ulang dari Gudang Utama</span>
                </div>
            </div>
        </div>

        {{-- Filter & Search --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="statusFilter = 'all'"
                        class="cursor-pointer rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition"
                        :class="statusFilter === 'all' ? 'bg-[#111827] text-white' : 'bg-white border border-[#e9ebf0] text-[#53565a] hover:text-[#111827]'">
                    Semua
                </button>
                <button type="button" @click="statusFilter = 'alert'"
                        class="cursor-pointer rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition"
                        :class="statusFilter === 'alert' ? 'bg-rose-600 text-white' : 'bg-white border border-[#e9ebf0] text-[#53565a] hover:text-[#111827]'">
                    Menipis / Habis
                </button>
                <button type="button" @click="statusFilter = 'safe'"
                        class="cursor-pointer rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition"
                        :class="statusFilter === 'safe' ? 'bg-emerald-600 text-white' : 'bg-white border border-[#e9ebf0] text-[#53565a] hover:text-[#111827]'">
                    Stok Aman
                </button>
            </div>

            <div class="flex h-[36px] w-full items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-3 shadow-2xs transition focus-within:border-[#df5826] sm:w-72">
                <i class="fas fa-search text-[12px] text-gray-400" aria-hidden="true"></i>
                <input type="text" x-model="search" placeholder="Cari bahan (misal: Roti, Daging)..."
                       class="w-full border-none bg-transparent text-[12px] text-[#111827] placeholder-[#7f837e] outline-none">
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-hidden rounded-[14px] border border-[#e9ebf0] bg-white shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-[13px]">
                    <thead class="border-b border-[#e9ebf0] bg-[#f8f9fa] text-[11px] font-semibold uppercase tracking-wider text-[#53565a]">
                        <tr>
                            <th class="px-5 py-3">Bahan Baku</th>
                            <th class="px-4 py-3 text-right">Stok Outlet</th>
                            <th class="px-4 py-3 text-right">Stok Gudang Utama</th>
                            <th class="px-4 py-3 text-right">Minimum</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f1f3f5]">
                        <template x-for="mat in filteredMaterials()" :key="mat.id">
                            <tr class="transition hover:bg-[#fafaf9]">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-[#111827]" x-text="mat.name"></span>
                                        <span x-show="mat.is_priority"
                                              class="rounded-full bg-[#fff6f0] px-2 py-0.5 text-[10px] font-bold text-[#df5826]">
                                            Utama
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums"
                                    :class="itemStatus(activeOutlet(), mat) === 'empty' ? 'text-rose-600' : (itemStatus(activeOutlet(), mat) === 'low' ? 'text-amber-600' : 'text-[#111827]')">
                                    <span x-text="formatQty(outletStock(activeOutlet(), mat.id)) + ' ' + mat.unit"></span>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-[#53565a]">
                                    <span x-text="formatQty(mat.warehouse_stock) + ' ' + mat.unit"></span>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-[#7f837e]">
                                    <span x-text="formatQty(mat.minimum_stock) + ' ' + mat.unit"></span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <span x-show="itemStatus(activeOutlet(), mat) === 'safe'"
                                          class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                        Aman
                                    </span>
                                    <span x-show="itemStatus(activeOutlet(), mat) === 'low'"
                                          class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                                        Menipis
                                    </span>
                                    <span x-show="itemStatus(activeOutlet(), mat) === 'empty'"
                                          class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">
                                        Habis
                                    </span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredMaterials().length === 0">
                            <td colspan="5" class="px-5 py-10 text-center text-[#7f837e]">
                                Tidak ada bahan baku yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-cafe-operation-page>
