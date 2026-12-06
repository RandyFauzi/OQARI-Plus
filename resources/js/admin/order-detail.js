import { isAwaitingStaticQris, orderChannelMeta } from './order-channels.js';

const statusLabels = {
    HOLD: 'Menunggu konfirmasi', PENDING: 'Pesanan Baru', CONFIRMED: 'Pesanan Baru',
    PREPARING: 'Diproses', READY: 'Siap Diambil', COMPLETED: 'Selesai', CANCELLED: 'Dibatalkan',
};

export function orderDetailDialog({ canManagePayments, canManageOrders }) {
    return {
        order: null,
        pending: false,
        loading: false,
        error: '',
        amount: '',
        reference: '',
        request: null,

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
        get canConfirmPayment() {
            return canManagePayments && this.awaitingPayment && !this.pending
                && this.amount !== '' && Number(this.amount) === this.order.total;
        },
        get readyBatches() {
            if (!canManageOrders || !this.order || this.awaitingPayment
                || ['HOLD', 'COMPLETED', 'CANCELLED'].includes(this.order.order_status)) {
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

        async open(order) {
            if (!order?.id || this.pending) return;
            this.order = null;
            this.error = '';
            this.amount = '';
            this.reference = '';
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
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
                throw new Error(result?.message || 'Detail pesanan belum bisa dimuat. Coba lagi.');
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
