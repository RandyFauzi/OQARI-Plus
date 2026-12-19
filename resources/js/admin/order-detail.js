import { isAwaitingStaticQris, orderChannelMeta } from './order-channels.js';

const statusLabels = {
    HOLD: 'Menunggu konfirmasi', PENDING: 'Pesanan Baru', CONFIRMED: 'Pesanan Baru',
    PREPARING: 'Diproses', READY: 'Siap Diambil', COMPLETED: 'Selesai', CANCELLED: 'Dibatalkan',
    VOIDED: 'Void', PARTIALLY_VOIDED: 'Sebagian Void',
};

export function orderDetailDialog({ canManagePayments, canManageOrders, canVoidOrders = false }) {
    return {
        order: null,
        pending: false,
        loading: false,
        error: '',
        printNotice: '',
        amount: '',
        reference: '',
        request: null,
        printerConnected: false,
        printerName: '',
        printerTransport: null,
        savedPrinterName: '',
        savedPrinterTransport: '',
        printerBusy: false,
        printerFlagCopied: false,
        printerUnsub: null,
        voidReasons: [],
        voidPanel: {
            open: false,
            mode: 'order',
            targetItem: null,
            quantity: 1,
            reasonCode: 'CUSTOMER_CANCEL',
            reasonNote: '',
            stockDisposition: 'restock',
            supervisorPin: '',
            idempotencyKey: '',
        },

        get channel() {
            return orderChannelMeta(this.order?.order_channel);
        },
        get statusLabel() {
            return statusLabels[this.order?.order_status] || 'Detail pesanan';
        },
        get awaitingPayment() {
            return isAwaitingStaticQris(this.order);
        },
        get paid() {
            return this.order?.payment_status === 'PAID';
        },
        get canVoidOrder() {
            return Boolean(this.order)
                && !['VOIDED', 'CANCELLED'].includes(String(this.order.order_status || '').toUpperCase());
        },
        get hasValidOrderId() {
            const id = Number(this.order?.id);
            return Number.isInteger(id) && id > 0;
        },
        get selectedVoidReason() {
            return this.voidReasons.find(r => r.code === this.voidPanel.reasonCode) || null;
        },
        get needsSupervisorPin() {
            return false;
        },
        get canConfirmPayment() {
            return canManagePayments && this.awaitingPayment && !this.pending
                && this.amount !== '' && Number(this.amount) === this.order.total;
        },
        get readyBatches() {
            if (!canManageOrders || !this.order || this.awaitingPayment
                || ['HOLD', 'COMPLETED', 'CANCELLED', 'VOIDED'].includes(this.order.order_status)) {
                return [];
            }
            const batches = [...new Set(this.order.items.map(item => item.batch_no))];
            return batches.filter(batch => this.order.items
                .filter(item => item.batch_no === batch).every(item => item.status === 'new')).sort((a, b) => a - b);
        },
        get methodLabel() {
            const method = this.order?.payment_method;
            if (method === 'OTHER' && this.channel.merchant) return 'Dibayar di aplikasi';
            return { CASH: 'Tunai', CARD: 'Kartu', OTHER: 'Nontunai' }[method] || method || '—';
        },

        syncPrinterState() {
            const printer = window.oqariEscPosPrinter;
            if (!printer) return;
            const status = printer.getStatus();
            this.printerConnected = Boolean(status?.connected);
            this.printerName = status?.deviceName || '';
            this.printerTransport = status?.transport || null;
            this.savedPrinterName = status?.settings?.deviceName || '';
            this.savedPrinterTransport = status?.settings?.preferredTransport || '';
            if (!this.printerUnsub && typeof printer.onStatusChange === 'function') {
                this.printerUnsub = printer.onStatusChange((next) => {
                    this.printerConnected = Boolean(next?.connected);
                    this.printerName = next?.deviceName || '';
                    this.printerTransport = next?.transport || null;
                    this.savedPrinterName = next?.settings?.deviceName || '';
                    this.savedPrinterTransport = next?.settings?.preferredTransport || '';
                });
            }
        },

        async open(order) {
            if (!order?.id || this.pending) return;
            this.order = null;
            this.error = '';
            this.printNotice = '';
            this.amount = '';
            this.reference = '';
            this.voidPanel.open = false;
            this.syncPrinterState();
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
            window.oqariEscPosPrinter?.reconnectKnownPrinter?.().then(() => this.syncPrinterState()).catch(() => {});
            await this.load(order.id);
        },
        close() {
            if (!this.pending) this.$refs.dialog.close();
        },
        cancelLoad() {
            this.request?.abort();
            this.loading = false;
        },

        async load(id) {
            this.cancelLoad();
            const controller = new AbortController();
            this.request = controller;
            this.loading = true;

            try {
                this.order = await this.send('/admin/api/orders/' + id + '/detail', null, controller.signal);
                if (this.awaitingPayment && this.order?.total !== undefined) {
                    this.amount = String(this.order.total);
                }
            } catch (error) {
                if (error.name !== 'AbortError') this.error = error.message;
            } finally {
                if (this.request === controller) this.loading = false;
            }
        },

        async send(path, data = null, signal) {
            const headers = { Accept: 'application/json' };
            const options = { headers, signal, cache: 'no-store' };
            if (data !== null) {
                headers['Content-Type'] = 'application/json';
                headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.content || '';
                options.method = 'POST';
                options.body = JSON.stringify(data);
            }
            const response = await window.oqariFetch(path, options);
            const result = await response.json().catch(() => null);
            if (!response.ok || response.redirected || !result) {
                const firstFieldError = result?.errors ? Object.values(result.errors).flat()[0] : null;
                throw new Error(firstFieldError || result?.message || 'Permintaan gagal diproses. Coba lagi.');
            }
            return result;
        },

        async confirmPayment() {
            if (!this.canConfirmPayment) return;
            const id = this.order.id;
            this.pending = true;
            this.error = '';
            try {
                await this.send('/admin/pos/static-qris/' + id + '/confirm', {
                    reference: this.reference.trim() || null,
                    received_amount: Number(this.amount),
                });
                this.order.payment_status = 'PAID';
                this.order.order_status = 'CONFIRMED';
                this.order.amount_paid = Number(this.amount);
                this.$dispatch('order-detail-updated');
                await this.load(id);
            } catch (error) {
                this.error = error.message;
            } finally {
                this.pending = false;
            }
        },

        async confirmBatch(batch) {
            if (this.pending || !this.readyBatches.includes(batch)) return;
            const id = this.order.id;
            this.pending = true;
            this.error = '';
            try {
                const result = await this.send('/admin/api/orders/' + id + '/batch-status', {
                    batch_no: batch, status: 'cooking', expected_status: 'new',
                });
                this.order.items.filter(item => item.batch_no === batch).forEach(item => {
                    item.status = result.batch_status;
                });
                this.order.order_status = result.order_status;
                this.$dispatch('order-detail-updated');
            } catch (error) {
                await this.load(id);
                this.error = error.message;
            } finally {
                this.pending = false;
            }
        },

        async connectOrderPrinterBluetooth() {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerBusy) return;
            this.printerBusy = true;
            this.error = '';
            this.printNotice = '';
            try {
                await printer.connectBluetooth();
                this.syncPrinterState();
                this.printNotice = 'Printer Bluetooth terhubung: ' + (this.printerName || 'Printer');
            } catch (err) {
                if (err?.name !== 'NotFoundError') {
                    this.error = err?.message || 'Gagal menghubungkan printer Bluetooth.';
                }
            } finally {
                this.printerBusy = false;
            }
        },

        async connectOrderPrinterUsb() {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerBusy) return;
            this.printerBusy = true;
            this.error = '';
            this.printNotice = '';
            try {
                await printer.connectUsb();
                this.syncPrinterState();
                this.printNotice = 'Printer USB terhubung: ' + (this.printerName || 'Printer');
            } catch (err) {
                if (err?.name !== 'NotFoundError') {
                    this.error = err?.message || 'Gagal menghubungkan printer USB.';
                }
            } finally {
                this.printerBusy = false;
            }
        },

        async reconnectSavedPrinterAndPrint() {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerBusy) return;
            if (this.savedPrinterTransport === 'usb') {
                await this.connectOrderPrinterUsb();
            } else {
                await this.connectOrderPrinterBluetooth();
            }
            if (this.printerConnected) {
                await this.printOrderReceipt();
            }
        },

        async copyChromeBluetoothFlag() {
            const flagUrl = 'chrome://flags/#enable-web-bluetooth-new-permissions-backend';
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(flagUrl);
                }
                this.printerFlagCopied = true;
                this.printNotice = 'Link disalin! Buka tab baru Chrome, tempel (Paste) di address bar, pilih Enabled lalu Relaunch.';
                setTimeout(() => {
                    this.printerFlagCopied = false;
                }, 5000);
            } catch {
                this.printNotice = 'Salin manual link: ' + flagUrl;
            }
        },

        async printOrderReceipt() {
            if (!this.hasValidOrderId || this.pending || this.loading) return;
            const orderId = Number(this.order.id);
            const printer = window.oqariEscPosPrinter;
            let status = printer?.getStatus?.();
            const width = status?.settings?.paperWidth || '58mm';

            if (printer && !status?.connected && status?.settings?.mode !== 'browser') {
                status = (await printer.reconnectKnownPrinter?.().catch(() => null)) || status;
                this.syncPrinterState();
            }

            if (printer && status?.connected && status.settings?.mode !== 'browser') {
                this.pending = true;
                this.error = '';
                this.printNotice = '';
                try {
                    const receiptData = await this.send('/admin/api/orders/' + orderId + '/receipt-data');
                    await printer.printReceipt(receiptData, { type: 'customer' });
                    this.printNotice = 'Struk berhasil dicetak langsung ke printer thermal!';
                    return;
                } catch (err) {
                    this.error = err?.message || 'Direct print gagal, membuka browser print...';
                } finally {
                    this.pending = false;
                }
            }

            if (typeof window.printReceiptSilently === 'function') {
                window.printReceiptSilently('/admin/api/orders/' + orderId + '/print?type=customer&width=' + width);
            } else {
                window.open(window.oqariBranchUrl('/admin/api/orders/' + orderId + '/print?type=customer&width=' + width), '_blank');
            }
        },

        remainingItemQty(item) {
            if (!item) return 0;
            return Math.max(0, Number(item.quantity || 0) - Number(item.voided_quantity || 0));
        },

        async loadVoidReasons() {
            if (this.voidReasons.length > 0) return;
            try {
                const res = await this.send('/admin/api/void-reasons');
                this.voidReasons = Array.isArray(res.reasons) ? res.reasons : [];
                if (this.voidReasons.length > 0 && !this.voidReasons.some(r => r.code === this.voidPanel.reasonCode)) {
                    this.voidPanel.reasonCode = this.voidReasons[0].code;
                    this.voidPanel.stockDisposition = this.voidReasons[0].default_stock_action || 'restock';
                }
            } catch (error) {
                this.error = error.message;
            }
        },

        async openVoidOrder() {
            if (!this.canVoidOrder || this.pending) return;
            this.error = '';
            this.voidPanel = {
                open: true,
                mode: 'order',
                targetItem: null,
                quantity: 1,
                reasonCode: this.voidReasons[0]?.code || 'CUSTOMER_CANCEL',
                reasonNote: '',
                stockDisposition: this.voidReasons[0]?.default_stock_action || 'restock',
                supervisorPin: '',
                idempotencyKey: (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : ('void-' + Date.now()),
            };
            await this.loadVoidReasons();
        },

        async openVoidItem(item) {
            const rem = this.remainingItemQty(item);
            if (!this.canVoidOrder || rem <= 0 || this.pending) return;
            this.error = '';
            this.voidPanel = {
                open: true,
                mode: 'item',
                targetItem: item,
                quantity: rem,
                reasonCode: this.voidReasons[0]?.code || 'CUSTOMER_CANCEL',
                reasonNote: '',
                stockDisposition: this.voidReasons[0]?.default_stock_action || 'restock',
                supervisorPin: '',
                idempotencyKey: (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : ('void-' + Date.now()),
            };
            await this.loadVoidReasons();
        },

        closeVoidPanel() {
            if (!this.pending) {
                this.voidPanel.open = false;
            }
        },

        onVoidReasonChange() {
            const reason = this.selectedVoidReason;
            if (reason?.default_stock_action) {
                this.voidPanel.stockDisposition = reason.default_stock_action;
            }
        },

        async submitVoid() {
            if (this.pending || !this.order) return;
            const id = this.order.id;
            this.pending = true;
            this.error = '';

            try {
                const isItem = this.voidPanel.mode === 'item' && this.voidPanel.targetItem;
                const path = isItem
                    ? `/admin/api/order-items/${this.voidPanel.targetItem.id}/void`
                    : `/admin/api/orders/${id}/void`;
                const payload = {
                    reason_code: this.voidPanel.reasonCode,
                    reason_note: this.voidPanel.reasonNote.trim() || null,
                    stock_disposition: this.voidPanel.stockDisposition,
                    supervisor_pin: this.voidPanel.supervisorPin.trim() || null,
                    idempotency_key: this.voidPanel.idempotencyKey,
                };
                if (isItem) {
                    payload.quantity = Number(this.voidPanel.quantity);
                }

                await this.send(path, payload);
                this.voidPanel.open = false;
                this.$dispatch('order-detail-updated');
                await this.load(id);
            } catch (error) {
                this.error = error.message;
            } finally {
                this.pending = false;
            }
        },

        money(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        },
        dateTime(value) {
            return value ? new Date(value).toLocaleString('id-ID', {
                day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
            }) : '';
        },
        itemOptions(item) {
            const modifiers = Array.isArray(item.modifiers) ? item.modifiers : [];
            return [item.variant, ...modifiers.map(modifier => modifier?.name)].filter(Boolean).join(' · ');
        },
    };
}
