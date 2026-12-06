<dialog x-data="orderDetailDialog({ canManagePayments: @js(auth()->user()->can('manage-payments')), canManageOrders: @js(auth()->user()->can('manage-orders')) })"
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
                        <span class="rounded-md border border-[#e9ebf0] bg-white px-2 py-1 text-[11px] font-semibold" x-text="statusLabel"></span>
                    </div>

                    <section>
                        <div class="mb-2 flex justify-between gap-2 text-[13px] font-semibold">
                            <h3>Daftar Menu</h3>
                            <p class="text-[11px] text-[#53565a]" x-text="order.items.length + ' ITEM'"></p>
                        </div>
                        <ul class="divide-y divide-[#e9ebf0]">
                            <template x-for="item in order.items" :key="item.id">
                                <li class="flex items-start gap-3 py-2.5">
                                    <div x-show="item.image" class="h-9 w-9 shrink-0 overflow-hidden rounded-lg">
                                        <img :src="item.image" class="h-full w-full object-cover" alt="">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="break-words text-sm font-bold" x-text="item.name || 'Menu'"></p>
                                        <p x-show="itemOptions(item)" class="break-words text-xs text-[#53565a]" x-text="itemOptions(item)"></p>
                                        <p x-show="item.notes" class="break-words text-xs text-[#c94d00]" x-text="item.notes"></p>
                                    </div>
                                    <span class="rounded-md bg-[#f1f3f5] px-1.5 text-xs" x-text="item.quantity + '×'"></span>
                                    <span class="shrink-0 text-sm font-bold" x-text="money(item.subtotal)"></span>
                                </li>
                            </template>
                        </ul>
                    </section>

                    <section class="space-y-3 border-t border-[#d8dce2] pt-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13px] font-semibold">Pembayaran</h3>
                            <span :class="paid ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-[#f98eae] bg-[#fff0f4] text-[#b91f50]'" class="rounded-md border px-2 py-1 text-[11px] font-semibold"
                                x-text="paid ? 'Pembayaran Lunas' : (awaitingPayment ? 'Menunggu Konfirmasi' : 'Belum Lunas')"></span>
                        </div>
                        <dl class="space-y-2 text-[13px]">
                            <div class="flex items-center justify-between gap-4"><dt class="text-[#53565a]">Total tagihan</dt><dd class="font-bold" x-text="money(order.total)"></dd></div>
                            <div class="flex items-center justify-between gap-4"><dt class="text-[#53565a]">Metode pembayaran</dt><dd class="flex items-center gap-1.5 font-semibold">
                                <img x-show="order.payment_method === 'QRIS'" src="{{ asset('images/sparta/order-detail-qris.svg') }}" class="h-4 w-4" alt="">
                                <span x-text="methodLabel"></span>
                            </dd></div>
                            <div class="flex items-center justify-between gap-4"><dt class="text-[#53565a]">Dana diterima</dt><dd class="text-right font-semibold" x-text="paid ? money(order.amount_paid) : 'Belum dikonfirmasi'"></dd></div>
                        </dl>
                        <p x-show="paid && order.paid_at" class="text-xs text-[#53565a]" x-text="'Dibayar ' + dateTime(order.paid_at)"></p>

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
                </div>
            </template>
        </div>

        <footer x-show="order" class="flex shrink-0 flex-wrap gap-2.5 border-t border-[#e9ebf0] p-4 sm:px-6">
            <button type="button" :disabled="pending" @click="printReceiptSilently('/admin/api/orders/' + order.id + '/print?type=customer')"
                class="flex min-h-10 grow items-center justify-center gap-2 rounded-xl border border-[#d8dce2] px-3 text-sm font-semibold text-[#c94d00] hover:bg-[#fff6f0]">
                <img src="{{ asset('images/sparta/order-detail-print.svg') }}" class="h-4 w-4" alt=""> Cetak Struk
            </button>
            <template x-for="batch in readyBatches" :key="batch">
                <button type="button" @click="confirmBatch(batch)" :disabled="pending || loading" class="flex min-h-10 grow items-center justify-center gap-2 rounded-xl bg-[#c94d00] px-3 text-sm font-semibold text-white hover:bg-[#b84218] disabled:opacity-50">
                    <span x-text="readyBatches.length > 1 ? 'Konfirmasi Batch ' + batch : 'Konfirmasi Pesanan'"></span>
                    <img src="{{ asset('images/sparta/order-detail-next.svg') }}" class="h-4 w-4" alt="">
                </button>
            </template>
        </footer>
    </div>
</dialog>
