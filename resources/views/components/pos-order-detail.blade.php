@php
    $effectiveOrderActor = auth()->check()
        ? (app(\App\Services\OutletCrewSession::class)->current(auth()->user()) ?? auth()->user())
        : null;
@endphp
<dialog x-data="orderDetailDialog({ canManagePayments: @js(auth()->user()?->can('manage-payments') ?? false), canManageOrders: @js(auth()->user()?->can('manage-orders') ?? false), canVoidOrders: @js($effectiveOrderActor?->can('void-orders') ?? false) })"
    x-ref="dialog" @open-order-detail.window="open($event.detail)" @cancel.prevent="close()" @close="cancelLoad()"
    aria-labelledby="pos-order-detail-title" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[500px] overflow-hidden rounded-[24px] border border-[#e9ebf0] bg-white text-[#111827] shadow-xl backdrop:bg-[#111827]/60">
    <div class="flex max-h-[calc(100dvh-2rem)] flex-col">
        <header class="flex shrink-0 items-center gap-4 border-b border-[#e9ebf0] p-4 sm:p-6">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-[#ffd6bd] bg-[#fff6f0]">
                <img src="{{ asset('images/sparta/order-detail-receipt.svg') }}" class="h-5 w-5" alt="">
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="pos-order-detail-title" class="text-lg font-bold">Detail Pesanan <span class="text-[#c94d00]" x-text="order ? '#' + order.id : ''"></span></h2>
                <p class="text-xs text-[#53565a]" x-text="dateTime(order?.created_at)"></p>
            </div>
            <button type="button" autofocus aria-label="Tutup detail pesanan" @click="close()" :disabled="pending" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg hover:bg-[#f8f9fa]">
                <img src="{{ asset('images/sparta/order-detail-close.svg') }}" class="h-3 w-3" alt="">
            </button>
        </header>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4 sm:p-6">
            <p x-show="loading" role="status" class="text-sm text-[#53565a]">Memuat detail pesanan…</p>
            <p x-show="error" role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800" x-text="error"></p>

            <template x-if="order">
                <div class="space-y-5">
                    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-[#e9ebf0] bg-[#f8f9fa] p-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-xs font-bold" :class="channel.iconBg" x-text="channel.short"></span>
                        <div class="min-w-0 flex-1">
                            <p class="break-words text-sm font-bold" x-text="order.customer_name || 'Pelanggan umum'"></p>
                            <p class="break-words text-xs text-[#53565a]" x-text="[channel.label, order.table, order.merchant_order_code].filter(Boolean).join(' · ')"></p>
                        </div>
                        <span class="rounded-md border border-[#e9ebf0] bg-white px-2 py-1 text-[11px] font-semibold"
                              :class="order.order_status === 'VOIDED' ? 'border-red-200 bg-red-50 text-red-700' : ''"
                              x-text="statusLabel"></span>
                    </div>

                    <section>
                        <div class="mb-2 flex justify-between gap-2 text-[13px] font-semibold">
                            <h3>Daftar Menu</h3>
                            <p class="text-[11px] text-[#53565a]" x-text="order.items.length + ' ITEM'"></p>
                        </div>
                        <ul class="divide-y divide-[#e9ebf0]">
                            <template x-for="item in order.items" :key="item.id">
                                <li class="flex items-start gap-3 py-2.5" :class="item.status === 'voided' ? 'opacity-50' : ''">
                                    <div x-show="item.image" class="h-9 w-9 shrink-0 overflow-hidden rounded-lg">
                                        <img :src="item.image" class="h-full w-full object-cover" alt="">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="break-words text-sm font-bold" :class="item.status === 'voided' ? 'line-through' : ''" x-text="item.name || 'Menu'"></p>
                                            <span x-show="item.status === 'voided'" class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700">Void</span>
                                            <span x-show="item.status === 'partially_voided'" class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800"
                                                  x-text="'Void ' + Number(item.voided_quantity || 0)"></span>
                                        </div>
                                        <p x-show="itemOptions(item)" class="break-words text-xs text-[#53565a]" x-text="itemOptions(item)"></p>
                                        <p x-show="item.notes" class="break-words text-xs text-[#c94d00]" x-text="item.notes"></p>
                                    </div>
                                    <span class="rounded-md bg-[#f1f3f5] px-1.5 text-xs" x-text="item.quantity + '×'"></span>
                                    <div class="text-right shrink-0">
                                        <span class="block text-sm font-bold" x-text="money(item.subtotal)"></span>
                                        <button type="button"
                                                x-show="canVoidOrder && remainingItemQty(item) > 0"
                                                @click="openVoidItem(item)"
                                                :disabled="pending"
                                                class="mt-1 cursor-pointer text-[11px] font-semibold text-red-600 hover:underline">
                                            Void Item
                                        </button>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </section>

                    <section class="space-y-3 border-t border-[#d8dce2] pt-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13px] font-semibold">Pembayaran</h3>
                            <span :class="paid ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : (order.payment_status === 'REFUNDED' ? 'border-red-200 bg-red-50 text-red-700' : 'border-[#f98eae] bg-[#fff0f4] text-[#b91f50]')" class="rounded-md border px-2 py-1 text-[11px] font-semibold"
                                x-text="paid ? 'Pembayaran Lunas' : (order.payment_status === 'REFUNDED' ? 'Refund / Void' : (awaitingPayment ? 'Menunggu Konfirmasi' : 'Belum Lunas'))"></span>
                        </div>
                        <dl class="space-y-2 text-[13px]">
                            <div class="flex items-center justify-between gap-4"><dt class="text-[#53565a]">Total tagihan</dt><dd class="font-bold" x-text="money(order.total)"></dd></div>
                            <div x-show="Number(order.voided_amount || 0) > 0" class="flex items-center justify-between gap-4 text-red-700">
                                <dt>Total Void</dt>
                                <dd class="font-bold" x-text="'- ' + money(order.voided_amount)"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-4"><dt class="text-[#53565a]">Metode pembayaran</dt><dd class="flex items-center gap-1.5 font-semibold">
                                <img x-show="order.payment_method === 'QRIS'" src="{{ asset('images/sparta/order-detail-qris.svg') }}" class="h-4 w-4" alt="">
                                <span x-text="methodLabel"></span>
                            </dd></div>
                            <div class="flex items-center justify-between gap-4"><dt class="text-[#53565a]">Dana diterima</dt><dd class="text-right font-semibold" x-text="paid || order.payment_status === 'REFUNDED' ? money(order.amount_paid) : 'Belum dikonfirmasi'"></dd></div>
                        </dl>
                        <p x-show="(paid || order.payment_status === 'REFUNDED') && order.paid_at" class="text-xs text-[#53565a]" x-text="'Dibayar ' + dateTime(order.paid_at)"></p>

                        @can('manage-payments')
                            <form x-show="awaitingPayment" @submit.prevent="confirmPayment()" class="grid gap-3 border-t border-[#d8dce2] pt-4">
                                <label class="grid gap-1 text-[13px] font-semibold">Nominal diterima
                                    <input type="number" min="0" step="0.01" inputmode="decimal" required x-model="amount" :placeholder="money(order.total)" :disabled="pending" class="rounded-xl border-[#d8dce2] bg-[#f8f9fa] text-sm">
                                    <span x-show="amount !== '' && Number(amount) !== order.total" class="text-[11px] font-normal text-red-600" x-text="'Nominal harus sama dengan total tagihan (' + money(order.total) + ')'"></span>
                                </label>
                                <label class="grid gap-1 text-[13px] font-semibold">Referensi pembayaran <span class="font-normal text-[#71717a]">(opsional)</span>
                                    <input type="text" maxlength="100" autocomplete="off" x-model="reference" placeholder="Otomatis jika dikosongkan" :disabled="pending" class="rounded-xl border-[#d8dce2] bg-[#f8f9fa] text-sm">
                                </label>
                                <button type="submit" :disabled="!canConfirmPayment" class="rounded-xl bg-[#df5826] px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#c94d00] disabled:cursor-not-allowed disabled:bg-[#f3f4f6] disabled:text-[#9ca3af] disabled:shadow-none">
                                    <span x-text="pending ? 'Mengonfirmasi...' : 'Konfirmasi Dana Masuk'"></span>
                                </button>
                            </form>
                        @endcan
                    </section>

                    {{-- Inline Confirmation Panel: Void Pesanan / Void Item --}}
                    <form x-show="voidPanel.open" x-cloak @submit.prevent="submitVoid()" class="space-y-3 rounded-2xl border border-red-200 bg-red-50/60 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-red-800"
                                    x-text="voidPanel.mode === 'item' ? ('Void Item: ' + (voidPanel.targetItem?.name || 'Menu')) : ('Void Pesanan #' + order.id)"></h4>
                                <p class="text-[11px] text-red-700">Transaksi yang di-void tetap tercatat di audit log &amp; laporan tutup shift.</p>
                            </div>
                            <button type="button" @click="closeVoidPanel()" :disabled="pending" class="cursor-pointer text-xs font-semibold text-red-700 hover:underline">Batal</button>
                        </div>

                        <template x-if="voidPanel.mode === 'item'">
                            <div class="grid gap-1">
                                <label class="text-xs font-semibold text-[#111827]">Jumlah di-void</label>
                                <input type="number" step="0.001" min="0.001" :max="remainingItemQty(voidPanel.targetItem)"
                                       x-model="voidPanel.quantity" required
                                       class="rounded-xl border border-red-200 bg-white px-3 py-2 text-sm">
                            </div>
                        </template>

                        <div class="grid gap-1">
                            <label class="text-xs font-semibold text-[#111827]">Alasan Void</label>
                            <select x-model="voidPanel.reasonCode" @change="onVoidReasonChange()" required
                                    class="rounded-xl border border-red-200 bg-white px-3 py-2 text-sm">
                                <template x-for="r in voidReasons" :key="r.code">
                                    <option :value="r.code" x-text="r.label"></option>
                                </template>
                            </select>
                        </div>

                        <div class="grid gap-1">
                            <label class="text-xs font-semibold text-[#111827]">
                                Catatan Alasan <span x-show="selectedVoidReason?.requires_note" class="text-red-600">*</span>
                            </label>
                            <input type="text" x-model="voidPanel.reasonNote" :required="Boolean(selectedVoidReason?.requires_note)"
                                   maxlength="500" placeholder="Keterangan tambahan..."
                                   class="rounded-xl border border-red-200 bg-white px-3 py-2 text-sm">
                        </div>

                        <div class="grid gap-1">
                            <label class="text-xs font-semibold text-[#111827]">Status Bahan Baku / Stok</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="voidPanel.stockDisposition = 'restock'"
                                        :class="voidPanel.stockDisposition === 'restock' ? 'border-emerald-600 bg-emerald-50 text-emerald-800 font-bold' : 'border-[#d8dce2] bg-white text-[#53565a]'"
                                        class="cursor-pointer rounded-xl border px-3 py-2 text-xs">
                                    Kembalikan Stok (Restock)
                                </button>
                                <button type="button" @click="voidPanel.stockDisposition = 'waste'"
                                        :class="voidPanel.stockDisposition === 'waste' ? 'border-red-600 bg-red-100 text-red-800 font-bold' : 'border-[#d8dce2] bg-white text-[#53565a]'"
                                        class="cursor-pointer rounded-xl border px-3 py-2 text-xs">
                                    Sudah Dimasak (Waste)
                                </button>
                            </div>
                        </div>

                        <template x-if="needsSupervisorPin">
                            <div class="grid gap-1">
                                <label class="text-xs font-semibold text-[#111827]">PIN Supervisor <span class="text-red-600">*</span></label>
                                <input type="password" inputmode="numeric" minlength="4" maxlength="12" autocomplete="off"
                                       x-model="voidPanel.supervisorPin" required
                                       placeholder="Masukkan PIN Manager / Admin"
                                       class="rounded-xl border border-red-200 bg-white px-3 py-2 text-sm">
                            </div>
                        </template>

                        <p x-show="error" role="alert" class="rounded-lg bg-red-100 px-3 py-2 text-xs font-semibold text-red-800" x-text="error"></p>

                        <button type="submit" :disabled="pending"
                                class="w-full cursor-pointer rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-50">
                            <span x-text="pending ? 'Memproses Void...' : 'Konfirmasi Void'"></span>
                        </button>
                    </form>
                </div>
            </template>
        </div>

        <footer x-show="order" class="flex shrink-0 flex-col gap-2.5 border-t border-[#e9ebf0] p-4 sm:px-6">
            <p x-show="printNotice" x-cloak class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-800" x-text="printNotice"></p>

            <div class="flex flex-col gap-1.5 rounded-xl border px-3 py-2 text-xs"
                 :class="printerConnected ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-[#e9ebf0] bg-[#fafaf8] text-[#53565a]'">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full shrink-0" :class="printerConnected ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                        <span class="truncate font-semibold"
                              x-text="printerConnected ? ('Printer: ' + (printerName || 'Terhubung') + (printerTransport === 'bluetooth' ? ' (BLE)' : ' (USB)')) : (savedPrinterName ? ('Printer tersimpan: ' + savedPrinterName + ' (perlu sambung di tab ini)') : 'Direct Print belum terhubung di halaman ini')"></span>
                    </div>
                    <div x-show="!printerConnected" class="flex items-center gap-1.5 shrink-0">
                        <button type="button" x-show="savedPrinterName" @click="reconnectSavedPrinterAndPrint()" :disabled="printerBusy"
                                class="cursor-pointer rounded-lg bg-[#df5826] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#c94d00] disabled:opacity-50">
                            <i class="fas fa-bolt mr-0.5"></i> Sambung &amp; Cetak
                        </button>
                        <button type="button" @click="connectOrderPrinterBluetooth()" :disabled="printerBusy"
                                class="cursor-pointer rounded-lg border border-[#df5826] bg-[#fff6f0] px-2 py-1 text-[11px] font-bold text-[#df5826] hover:bg-[#ffecdf] disabled:opacity-50">
                            <i class="fab fa-bluetooth-b mr-0.5"></i> BLE
                        </button>
                        <button type="button" @click="connectOrderPrinterUsb()" :disabled="printerBusy"
                                class="cursor-pointer rounded-lg border border-[#d8dce2] bg-white px-2 py-1 text-[11px] font-bold text-[#111827] hover:bg-gray-50 disabled:opacity-50">
                            <i class="fas fa-usb mr-0.5"></i> USB
                        </button>
                    </div>
                </div>
                <div x-show="!printerConnected" class="flex items-center justify-between gap-2 text-[10.5px] text-[#71717a] border-t border-[#e9ebf0] pt-1.5">
                    <span>Agar Bluetooth BLE otomatis tersambung di semua halaman: aktifkan flag Chrome Experiments.</span>
                    <a href="chrome://flags/#enable-web-bluetooth-new-permissions-backend"
                       target="_blank"
                       rel="noopener"
                       @click="copyChromeBluetoothFlag()"
                       class="shrink-0 cursor-pointer rounded-md border border-[#d8dce2] bg-white px-2 py-0.5 text-[10.5px] font-bold text-[#111827] hover:bg-gray-50 no-underline">
                        <span x-text="printerFlagCopied ? 'Dibuka / Disalin!' : 'Buka Chrome'"></span>
                    </a>
                </div>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <button type="button" :disabled="pending" @click="printOrderReceipt()"
                    class="flex min-h-10 grow items-center justify-center gap-2 rounded-xl border border-[#d8dce2] px-3 text-sm font-semibold text-[#c94d00] hover:bg-[#fff6f0] cursor-pointer disabled:opacity-50">
                    <img src="{{ asset('images/sparta/order-detail-print.svg') }}" class="h-4 w-4" alt=""> Cetak Struk
                </button>
                <button type="button" x-show="canVoidOrder && !voidPanel.open" :disabled="pending" @click="openVoidOrder()"
                    class="flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3.5 text-sm font-semibold text-red-700 hover:bg-red-100 cursor-pointer">
                    <i class="fas fa-ban text-xs" aria-hidden="true"></i> Void Pesanan
                </button>
                <template x-for="batch in readyBatches" :key="batch">
                    <button type="button" @click="confirmBatch(batch)" :disabled="pending || loading" class="flex min-h-10 grow items-center justify-center gap-2 rounded-xl bg-[#c94d00] px-3 text-sm font-semibold text-white hover:bg-[#b84218] disabled:opacity-50">
                        <span x-text="readyBatches.length > 1 ? 'Konfirmasi Batch ' + batch : 'Konfirmasi Pesanan'"></span>
                        <img src="{{ asset('images/sparta/order-detail-next.svg') }}" class="h-4 w-4" alt="">
                    </button>
                </template>
            </div>
        </footer>
    </div>
</dialog>
