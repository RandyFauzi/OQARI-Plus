import { orderChannels, orderChannelMeta } from './order-channels.js';

export function posApp(customerScreen = null) {
    const initialSalesModes = (Array.isArray(window.POS_INITIAL_DATA?.salesModes) && window.POS_INITIAL_DATA.salesModes.length > 0)
        ? window.POS_INITIAL_DATA.salesModes
        : ['TAKEAWAY', 'DELIVERY'];
    const initialChannel = initialSalesModes.includes('DINE_IN')
        ? 'DINE_IN'
        : (initialSalesModes.includes('TAKEAWAY') ? 'TAKEAWAY' : 'GOJEK');
    const initialFulfillment = orderChannelMeta(initialChannel).fulfillment;

    return {
        ...(customerScreen && window.posCustomerBridge(customerScreen)),
        // State
        cart: [],
        showMobileCart: false,
        isCartMinimized: false,
        showPriceBreakdown: false,
        isQueueExpanded: true,
        activeCategory: null,
        search: '',
        salesModes: initialSalesModes,
        fulfillmentType: initialFulfillment,
        orderChannel: initialChannel,
        merchantOrderCode: '',
        customerName: '',
        selectedTable: '',
        heldOrders: (window.POS_INITIAL_DATA?.heldOrders) || [],
        activeOrders: (window.POS_INITIAL_DATA?.activeOrders) || [],
        recalledOrderId: null,
        paymentPending: false,
        staticQrisOrders: [],
        checkoutRequestId: null,
        toast: { show: false, message: '', type: 'success', timeout: null },

        // Modals
        modifierModal: {
            show: false, product: null, selectedVariant: null, selectedVariantId: null,
            selectedModifiers: [], qty: 1, notes: ''
        },
        paymentModal: { show: false, method: 'CASH', amountPaid: '' },
        successScreen: { show: false, total: 0, change: 0, orderId: null },
        openBillConfirmModal: { show: false },
        openBillSuccessModal: { show: false, orderId: null, table: '', total: 0, updated: false },
        tableSetupModal: { show: false, name: '', loading: false },

        quickCash: [10000, 20000, 50000, 100000],

        // Discount & Voucher state
        discountSettings: window.POS_INITIAL_DATA?.discountSettings ?? {
            is_enabled: true,
            allow_custom: true,
            presets: [
                { id: 'p1', name: '5%', type: 'percentage', value: 5 },
                { id: 'p2', name: '10%', type: 'percentage', value: 10 },
                { id: 'p3', name: '15%', type: 'percentage', value: 15 },
                { id: 'p4', name: '20%', type: 'percentage', value: 20 },
                { id: 'p5', name: 'Rp 5.000', type: 'fixed', value: 5000 },
                { id: 'p6', name: 'Rp 10.000', type: 'fixed', value: 10000 },
            ],
        },
        discount: {
            type: null,
            value: 0,
            amount: 0,
            reason: '',
            code: null,
            maxDiscount: null
        },
        discountModal: {
            show: false,
            tab: 'preset',
            manualType: 'percentage',
            manualValue: '',
            manualReason: '',
            voucherCode: '',
            voucherLoading: false,
            voucherError: '',
            isEditingPresets: false,
            newPresetName: '',
            newPresetType: 'percentage',
            newPresetValue: '',
            isSavingPreset: false
        },

        incomingCount: 0,
        lastKnownOrderIds: [],

        tablesCount: window.POS_INITIAL_DATA?.tablesCount || 0,
        canManagePayments: window.POS_INITIAL_DATA?.canManagePayments === true,
        salesModes: window.POS_INITIAL_DATA?.salesModes ?? ['DINE_IN', 'TAKEAWAY', 'DELIVERY'],
        paymentOptions: [
            { value: 'CASH', label: 'Tunai', icon: 'fa-money-bill-wave' },
            { value: 'QRIS', label: 'QRIS', icon: 'fa-qrcode' },
            { value: 'CARD', label: 'Kartu', icon: 'fa-credit-card' },
        ],

        // Offline Mode State
        isOnline: typeof navigator !== 'undefined' ? navigator.onLine !== false : true,
        offlineQueue: [],
        offlineSyncing: false,
        offlineNeedsReauth: false,
        offlineQueueModal: { show: false },

        // Direct Thermal Printer State
        printerModal: { show: false, busy: false, error: '', flagCopied: false },
        printerStatus: {
            connected: false,
            transport: null,
            deviceName: '',
            bleSupported: false,
            usbSupported: false,
            settings: { mode: 'auto', paperWidth: '58mm', autoPrint: false, autoCut: true, openDrawer: false, deviceName: '', preferredTransport: '' },
        },

        initPrinterSupport() {
            const printer = window.oqariEscPosPrinter;
            if (!printer) return;
            this.printerStatus = printer.getStatus();
            printer.onStatusChange((next) => {
                this.printerStatus = next;
            });
            printer.reconnectKnownPrinter?.()
                .then((next) => {
                    if (next) this.printerStatus = next;
                })
                .catch(() => {});
        },

        async connectBluetoothPrinter() {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerModal.busy) return;
            this.printerModal.busy = true;
            this.printerModal.error = '';
            try {
                this.printerStatus = await printer.connectBluetooth();
                this.notify(`Printer Bluetooth terhubung: ${this.printerStatus.deviceName}`, 'success');
            } catch (err) {
                this.printerModal.error = err?.message || 'Gagal menghubungkan printer Bluetooth.';
            } finally {
                this.printerModal.busy = false;
            }
        },

        async connectUsbPrinter() {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerModal.busy) return;
            this.printerModal.busy = true;
            this.printerModal.error = '';
            try {
                this.printerStatus = await printer.connectUsb();
                this.notify(`Printer USB terhubung: ${this.printerStatus.deviceName}`, 'success');
            } catch (err) {
                if (err?.name !== 'NotFoundError') {
                    this.printerModal.error = err?.message || 'Gagal menghubungkan printer USB.';
                }
            } finally {
                this.printerModal.busy = false;
            }
        },

        async disconnectPrinter() {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerModal.busy) return;
            this.printerModal.busy = true;
            this.printerModal.error = '';
            try {
                this.printerStatus = await printer.disconnect();
                this.notify('Koneksi printer diputus.', 'info');
            } finally {
                this.printerModal.busy = false;
            }
        },

        updatePrinterSettings(partial) {
            const printer = window.oqariEscPosPrinter;
            if (!printer) return;
            printer.saveSettings(partial);
            this.printerStatus = printer.getStatus();
        },

        async testDirectPrint() {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerModal.busy) return;
            this.printerModal.busy = true;
            this.printerModal.error = '';
            try {
                await printer.testPrint(window.POS_INITIAL_DATA?.shopInfo || {});
                this.notify('Test print struk berhasil dikirim ke printer thermal!', 'success');
            } catch (err) {
                this.printerModal.error = err?.message || 'Gagal mengirim test print.';
            } finally {
                this.printerModal.busy = false;
            }
        },

        async reconnectAndPrintReceipt(type = 'customer') {
            const printer = window.oqariEscPosPrinter;
            if (!printer || this.printerModal.busy) return;
            this.printerModal.busy = true;
            try {
                const preferred = this.printerStatus?.settings?.preferredTransport;
                if (preferred === 'usb') {
                    this.printerStatus = await printer.connectUsb();
                } else {
                    this.printerStatus = await printer.connectBluetooth();
                }
                await this.printReceipt(type);
            } catch (err) {
                if (err?.name !== 'NotFoundError') {
                    this.notify(err?.message || 'Gagal menyambungkan printer.', 'error');
                }
            } finally {
                this.printerModal.busy = false;
            }
        },

        async copyChromeBluetoothFlag() {
            const flagUrl = 'chrome://flags/#enable-web-bluetooth-new-permissions-backend';
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(flagUrl);
                }
                this.printerModal.flagCopied = true;
                this.notify('Link disalin! Buka tab baru Chrome, tempel (Paste) di address bar, pilih Enabled lalu Relaunch.', 'info');
                setTimeout(() => {
                    this.printerModal.flagCopied = false;
                }, 5000);
            } catch {
                this.notify('Salin manual link: ' + flagUrl, 'info');
            }
        },

        offlineScopeKey() {
            return window.oqariPosOffline?.buildScopeKey(
                window.POS_INITIAL_DATA?.shopId,
                window.POS_INITIAL_DATA?.branchId,
            ) || 'default:main';
        },

        async initOfflineSupport() {
            const offline = window.oqariPosOffline;
            if (!offline) return;

            const scopeKey = this.offlineScopeKey();
            if (window.POS_INITIAL_DATA?.shopInfo) {
                offline.saveCatalogSnapshot(scopeKey, {
                    shopInfo: window.POS_INITIAL_DATA.shopInfo,
                    discountSettings: this.discountSettings,
                    salesModes: this.salesModes,
                }).catch(() => {});
            }

            await this.refreshOfflineQueue();

            window.addEventListener('online', () => {
                this.isOnline = true;
                this.notify('Koneksi internet kembali! Menyinkronkan transaksi offline...', 'info');
                this.syncOfflineQueue();
            });
            window.addEventListener('offline', () => {
                this.isOnline = false;
                this.notify('Koneksi terputus — Mode Offline aktif. Transaksi tetap dapat diproses.', 'info');
            });

            if (this.isOnline && this.offlineQueue.length > 0) {
                this.syncOfflineQueue();
            }

            setInterval(() => {
                if (this.isOnline && !this.offlineSyncing && this.offlineQueue.length > 0) {
                    this.syncOfflineQueue();
                }
            }, 30000);
        },

        async refreshOfflineQueue() {
            const offline = window.oqariPosOffline;
            if (!offline) return;
            this.offlineQueue = await offline.listOutboxOrders(this.offlineScopeKey());
            const offlineEntries = this.offlineQueue.map((item) => ({
                id: `offline-${item.request_id}`,
                order_number: item.local_receipt_no,
                customer_name: item.summary?.customer_name || 'Walk-in',
                table: item.summary?.table || 'Takeaway',
                total: item.summary?.total || 0,
                status: 'Offline (Menunggu Sync)',
                order_status: 'PENDING',
                channel: 'CASHIER',
                is_offline: true,
            }));
            const onlineOnly = (this.activeOrders || []).filter((o) => !o.is_offline);
            this.activeOrders = [...offlineEntries, ...onlineOnly];
        },

        async syncOfflineQueue() {
            const offline = window.oqariPosOffline;
            if (!offline || this.offlineSyncing || !this.isOnline) return;
            this.offlineSyncing = true;
            this.offlineNeedsReauth = false;

            const syncUrl = window.POS_INITIAL_DATA?.routes?.syncOfflineOrder || '/admin/pos/orders/sync-offline';
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';

            try {
                const res = await offline.syncOutboxOrders(this.offlineScopeKey(), async (orderPayload) => {
                    const response = await window.oqariFetch(syncUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify(orderPayload),
                    });

                    if (response.status === 401 || response.status === 419) {
                        return { status: response.status, ok: false };
                    }

                    const json = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const message = json.errors ? Object.values(json.errors).flat().join(' ') : (json.message || 'Gagal sinkronisasi.');
                        return { status: response.status, ok: false, message };
                    }
                    return { ok: true, ...json };
                });

                await this.refreshOfflineQueue();

                if (res.pausedForAuth) {
                    this.offlineNeedsReauth = true;
                    this.notify('Sesi login berakhir. Silakan login ulang untuk menyinkronkan antrean offline.', 'error');
                } else if (res.synced > 0) {
                    this.notify(`${res.synced} transaksi offline berhasil disinkronkan ke server.`, 'success');
                    this.fetchIncoming();
                }
            } finally {
                this.offlineSyncing = false;
            }
        },

        init() {
            this.initCustomerDisplaySync();
            this.initOfflineSupport();
            this.initPrinterSupport();
            this.fetchIncoming();
            setInterval(() => { if (this.isOnline) this.fetchIncoming(); }, 5000);
            if (window.POS_INITIAL_DATA?.canManagePayments && window.POS_INITIAL_DATA?.staticQrisReady) {
                this.fetchStaticQrisOrders();
                setInterval(() => { if (this.isOnline) this.fetchStaticQrisOrders(); }, 10000);
            }

            // Auto-recall order from URL query (?recall=12&pay=1)
            const urlParams = new URLSearchParams(window.location.search);
            const recallId = urlParams.get('recall');
            const autoPay = urlParams.get('pay');
            if (recallId) {
                this.$nextTick(() => {
                    this.recallOrder(parseInt(recallId));
                    if (autoPay === '1') {
                        setTimeout(() => this.openPayment(), 500);
                    }
                });
            }
        },

        async fetchStaticQrisOrders() {
            try {
                const response = await window.oqariFetch('/admin/pos/static-qris', { headers: { Accept: 'application/json' } });
                if (response.ok) this.staticQrisOrders = await response.json();
            } catch {
                // The next refresh will retry.
            }
        },

        normalizeLiveOrder(o) {
            const tableName = o.table && typeof o.table === 'object'
                ? (o.table.name || '')
                : (typeof o.table === 'string' ? o.table : '');

            const tableDigits = tableName ? tableName.replace(/\D/g, '') : (o.table_number || '');

            let formattedTime = o.time || '--:--';
            if ((!o.time || o.time === '--:--') && o.created_at) {
                const dt = new Date(o.created_at);
                if (!isNaN(dt.getTime())) {
                    formattedTime = dt.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');
                }
            }

            const isOpenBill = Boolean(o.is_held || (o.payment_status && o.payment_status.toUpperCase() === 'UNPAID') || (o.order_status && o.order_status.toUpperCase() === 'HOLD') || (o.status && o.status.toUpperCase() === 'HOLD'));

            return {
                id: o.id,
                table: tableName || (o.fulfillment_type === 'TAKEAWAY' ? 'Takeaway' : (o.fulfillment_type === 'DELIVERY' ? 'Delivery' : 'Tanpa Meja')),
                table_number: tableDigits,
                customer_name: o.customer_name || o.customer || 'Walk-in Customer',
                total: Number(o.total ?? o.grand_total ?? o.total_price ?? 0),
                status: o.status || o.order_status || 'CONFIRMED',
                order_status: o.order_status || o.status || 'CONFIRMED',
                payment_status: o.payment_status || (isOpenBill ? 'UNPAID' : 'PAID'),
                is_open_bill: isOpenBill,
                fulfillment_type: o.fulfillment_type || 'DINE_IN',
                order_channel: (o.order_channel || o.fulfillment_type || 'DINE_IN').toUpperCase(),
                channel_label: o.channel_label || null,
                channel_code: o.channel_code || null,
                merchant_order_code: o.merchant_order_code || null,
                payment_method: o.payment_method || 'CASH',
                items_count: Number(o.items_count ?? (Array.isArray(o.items) ? o.items.reduce((s, i) => s + Number(i.qty ?? i.quantity ?? 1), 0) : 0)),
                time: formattedTime,
                items: Array.isArray(o.items) ? o.items.map(i => ({
                    name: i.name || i.product_name || i.product?.name || 'Menu',
                    qty: Number(i.qty ?? i.quantity ?? 1),
                    status: i.status || null,
                })) : [],
            };
        },

        async fetchIncoming() {
            try {
                const res = await window.oqariFetch('/admin/api/orders/live?t=' + new Date().getTime(), {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const dbOrders = await res.json();

                if (Array.isArray(dbOrders)) {
                    const normalized = dbOrders.map(o => this.normalizeLiveOrder(o));
                    this.activeOrders = normalized.filter(o =>
                        o.status !== 'Selesai' && o.order_status !== 'COMPLETED' && o.order_status !== 'CANCELLED' && o.order_status !== 'HOLD'
                    );
                    const newIncoming = normalized.filter(o =>
                        o.status === 'Masuk' || o.order_status === 'CONFIRMED' || o.status === 'CONFIRMED'
                    );
                    this.incomingCount = newIncoming.length;
                    this.lastKnownOrderIds = newIncoming.map(o => o.id);
                }
            } catch (e) {
                // silent
            }
        },

        // ── Queue Formatting Helpers (Figma Frame 1597884462) ──
        get queueOrders() {
            const seen = new Set();
            const merged = [];
            const normalize = (order, extra = {}) => {
                const items = Array.isArray(order.items) ? order.items : [];
                const computedCount = items.reduce((sum, item) => sum + Number(item.qty ?? item.quantity ?? 1), 0);
                const rawCount = Number(order.items_count ?? 0);
                return {
                    ...order,
                    ...extra,
                    items_count: rawCount > 0 ? rawCount : computedCount,
                };
            };
            for (const qris of (this.staticQrisOrders || [])) {
                if (qris?.id && !seen.has(qris.id)) {
                    seen.add(qris.id);
                    merged.push(normalize(qris, { awaiting_qris: true }));
                }
            }
            for (const order of (this.activeOrders || [])) {
                if (order?.id && !seen.has(order.id)) {
                    seen.add(order.id);
                    merged.push(normalize(order));
                }
            }
            return merged;
        },
        get visibleQueueOrders() {
            return this.queueOrders.slice(0, 3);
        },
        openOrderDetail(order) {
            if (!order || !order.id) return;
            this.$dispatch('open-order-detail', order);
        },
        isOrderDelivery(order) {
            if (!order) return false;
            const rawTable = order.table && typeof order.table === 'object' ? (order.table.name || '') : String(order.table || '');
            const fType = String(order.fulfillment_type || order.type || '').toUpperCase();
            return fType === 'DELIVERY' || rawTable.toLowerCase() === 'delivery' || order.type === 'Delivery';
        },
        isOrderTakeaway(order) {
            if (!order) return false;
            const rawTable = order.table && typeof order.table === 'object' ? (order.table.name || '') : String(order.table || '');
            const fType = String(order.fulfillment_type || order.type || '').toUpperCase();
            return fType === 'TAKEAWAY' || rawTable.toLowerCase() === 'takeaway' || rawTable.toUpperCase() === 'TA' || order.type === 'Takeaway';
        },
        getOrderTableLabel(order) {
            if (!order) return '';
            const rawTable = order.table && typeof order.table === 'object' ? (order.table.name || '') : String(order.table || '');
            const digits = String(order.table_number || rawTable).replace(/\D/g, '');
            if (digits) {
                return `Meja ${digits.padStart(2, '0')}`;
            }
            if (rawTable && !['tanpa meja', 'delivery', 'takeaway', '-', 'ta'].includes(rawTable.toLowerCase())) {
                return rawTable.toLowerCase().startsWith('meja') ? rawTable : `Meja ${rawTable}`;
            }
            return '';
        },
        formatTableBadge(order, idx) {
            return this.getOrderQueueBadge(order, idx).text;
        },
        getOrderQueueBadge(order, idx) {
            if (this.isOrderDelivery(order)) {
                return { icon: 'fas fa-motorcycle', text: 'DL' };
            }
            return { icon: 'fas fa-store', text: 'DO' };
        },
        getOrderQueueTitle(order) {
            if (!order) return 'Pelanggan';
            const cust = String(order.customer_name || '').trim();
            const isGenericCust = !cust || cust.toLowerCase() === 'walk-in customer' || cust.toLowerCase() === 'pelanggan';
            const source = this.orderChannelInfo(order);
            if (source.merchant) return isGenericCust ? source.label : cust;

            const rawTable = order.table && typeof order.table === 'object' ? (order.table.name || '') : String(order.table || '');
            const fType = String(order.fulfillment_type || '').toUpperCase();
            const isDelivery = fType === 'DELIVERY' || rawTable.toLowerCase() === 'delivery';
            const isTakeaway = fType === 'TAKEAWAY' || rawTable.toLowerCase() === 'takeaway';
            const isTanpaMeja = !rawTable || rawTable.toLowerCase() === 'tanpa meja';
            const hasTable = Boolean(order.table_number || (!isDelivery && !isTakeaway && !isTanpaMeja && rawTable));

            if (hasTable) {
                if (!isGenericCust) return cust;
                const digits = String(order.table_number || rawTable).replace(/\D/g, '');
                return digits ? `Meja ${digits.padStart(2, '0')}` : (rawTable || 'Meja');
            }
            if (isDelivery) {
                return !isGenericCust ? `${cust} (Delivery)` : 'Delivery';
            }
            if (isTakeaway) {
                return !isGenericCust ? `${cust} (Takeaway)` : 'Takeaway';
            }
            return isGenericCust ? 'Walk-in Customer' : cust;
        },
        getOrderStatusInfo(order) {
            if (!order) return { label: 'Pesanan Baru', classes: 'bg-[#e0f2fe] border border-[#bae6fd] text-[#0369a1]' };

            if (Array.isArray(order.items) && order.items.length > 1) {
                const itemStatuses = new Set(order.items.map(i => (i.status || '').toUpperCase()).filter(Boolean));
                if (itemStatuses.size > 1) {
                    return {
                        label: `${itemStatuses.size} Status`,
                        classes: 'bg-[#fff4ed] border border-[#fed7aa] text-[#ea580c]'
                    };
                }
            }

            const st = (order.status || order.order_status || '').toUpperCase();
            if (['READY', 'SIAP'].includes(st)) {
                return {
                    label: 'Siap Disajikan',
                    classes: 'bg-[#ecfdf5] border border-[#a7f3d0] text-[#059669]'
                };
            }
            if (['PREPARING', 'IN PROGRESS', 'DIPROSES', 'MEMASAK'].includes(st)) {
                return {
                    label: 'Sedang Dimasak',
                    classes: 'bg-[#f3e8ff] border border-[#e9d5ff] text-[#7e22ce]'
                };
            }
            if (['COMPLETED', 'SELESAI'].includes(st)) {
                return {
                    label: 'Selesai',
                    classes: 'bg-[#f3f4f6] border border-[#e5e7eb] text-[#4b5563]'
                };
            }
            if (['CANCELLED', 'BATAL', 'DIBATALKAN'].includes(st)) {
                return {
                    label: 'Dibatalkan',
                    classes: 'bg-red-50 border border-red-200 text-red-600'
                };
            }

            return {
                label: 'Pesanan Baru',
                classes: 'bg-[#e0f2fe] border border-[#bae6fd] text-[#0369a1]'
            };
        },

        // ── Computed ──────────────────────────
        get subtotal() {
            return this.cart.reduce((s, i) => s + i.subtotal, 0);
        },
        get discountAmount() {
            if (!this.discount || (!this.discount.type && !this.discount.amount)) return 0;
            const sub = this.subtotal;
            if (sub <= 0) return 0;
            if (this.discount.amount && !this.discount.type) {
                return Math.min(sub, Number(this.discount.amount));
            }
            let calculated = 0;
            if (this.discount.type === 'percentage') {
                calculated = (sub * Number(this.discount.value || 0)) / 100;
                if (this.discount.maxDiscount && Number(this.discount.maxDiscount) > 0) {
                    calculated = Math.min(calculated, Number(this.discount.maxDiscount));
                }
            } else {
                calculated = Number(this.discount.value || 0);
            }
            return Math.min(sub, Math.max(0, calculated));
        },
        get grandTotal() {
            return Math.max(0, this.subtotal - this.discountAmount);
        },
        get modalTotal() {
            if (!this.modifierModal.product) return 0;
            let base = this.productChannelPrice(this.modifierModal.product);
            if (this.modifierModal.selectedVariant) base += Number(this.modifierModal.selectedVariant.price_adjustment || 0);
            this.modifierModal.selectedModifiers.forEach(m => base += this.modifierChannelPrice(m));
            return base;
        },
        get smartQuickCash() {
            const tot = Number(this.grandTotal) || 0;
            if (tot <= 0) return [10000, 20000, 50000, 100000];
            const options = new Set();
            const stepCeils = [
                Math.ceil(tot / 10000) * 10000,
                Math.ceil(tot / 20000) * 20000,
                Math.ceil(tot / 50000) * 50000,
                Math.ceil(tot / 100000) * 100000,
            ];
            stepCeils.forEach(val => {
                if (val > tot) options.add(val);
            });
            [50000, 100000, 150000, 200000, 300000, 500000].forEach(val => {
                if (val > tot && options.size < 5) options.add(val);
            });
            return Array.from(options).sort((a, b) => a - b).slice(0, 4);
        },

        // ── Filters ───────────────────────────
        matchesFilter(catId, name, soldCount = 0, isBestSeller = false) {
            let catMatch = true;
            if (this.activeCategory === 'best_seller') {
                catMatch = Boolean(isBestSeller) || Number(soldCount) > 0;
            } else if (this.activeCategory !== null) {
                catMatch = catId === this.activeCategory;
            }
            const searchMatch = this.search === '' || name.toLowerCase().includes(this.search.toLowerCase());
            return catMatch && searchMatch;
        },

        // ── Modifier Modal ───────────────────
        handleProductClick(product, servingType = 'DINE_IN') {
            if (product.is_sold_out) {
                this.addToast('Menu "' + product.name + '" sedang Sold Out (Habis).', 'error');
                return;
            }
            const defaultServing = this.allowsDineIn ? 'DINE_IN' : 'TAKEAWAY';
            const requestedServing = (!this.allowsDineIn && servingType === 'DINE_IN') ? 'TAKEAWAY' : (servingType || defaultServing);
            const effectiveServingType = (this.fulfillmentType === 'DELIVERY') ? 'DELIVERY' : requestedServing;
            const hasVariants = product.variants && product.variants.length > 0;
            const hasModifiers = product.modifier_groups && product.modifier_groups.length > 0;

            if (hasVariants || hasModifiers) {
                this.openModifier(product, effectiveServingType);
            } else {
                this.addToCartDirectly(product, effectiveServingType);
            }
        },
        addToCartDirectly(p, servingType = 'DINE_IN') {
            const unitPrice = this.productChannelPrice(p);
            const existing = this.cart.find(c => c.id === p.id && !c.variant_id && (!c.modifiers || c.modifiers.length === 0) && !c.notes && (c.serving_type || 'DINE_IN') === servingType);
            if (existing) {
                existing.qty++;
                existing.price = unitPrice;
                existing.subtotal = existing.price * existing.qty;
            } else {
                this.cart.push({
                    id: p.id, name: p.name,
                    image: p.image_url || null,
                    variant_id: null, variant: null,
                    modifiers: [], notes: '', showNotes: false, qty: 1, 
                    price: unitPrice,
                    base_effective_price: Number(p.effective_price !== undefined ? p.effective_price : p.price),
                    is_merchant_price_active: Boolean(p.is_merchant_price_active),
                    merchant_prices: p.merchant_prices || {},
                    extras_total: 0,
                    regular_price: Number(p.price),
                    has_discount: Boolean(p.has_active_discount) && !this.hasMerchantPriceOverride(p),
                    discount_percentage: p.discount_percentage || null,
                    subtotal: unitPrice,
                    serving_type: servingType,
                });
            }
        },
        openModifier(product, servingType = 'DINE_IN') {
            const initialMods = [];
            (product.modifier_groups || []).forEach(group => {
                if ((group.selection_type === 'SINGLE' || group.max_selections === 1) && (group.modifiers || []).length > 0) {
                    initialMods.push(group.modifiers[0]);
                }
            });

            this.modifierModal = {
                show: true, product, selectedVariant: null, selectedVariantId: null,
                selectedModifiers: initialMods, qty: 1, notes: '', servingType: servingType,
            };
            if (product.variants?.length === 1) this.selectVariant(product.variants[0]);
        },
        selectVariant(v) { this.modifierModal.selectedVariant = v; },
        isModifierSelected(id) { return this.modifierModal.selectedModifiers.some(m => m.id === id); },
        selectModifierRadio(group, mod) {
            const groupModIds = (group.modifiers || []).map(m => m.id);
            this.modifierModal.selectedModifiers = this.modifierModal.selectedModifiers.filter(m => !groupModIds.includes(m.id));
            this.modifierModal.selectedModifiers.push(mod);
        },
        toggleModifier(mod) {
            const idx = this.modifierModal.selectedModifiers.findIndex(m => m.id === mod.id);
            idx === -1 ? this.modifierModal.selectedModifiers.push(mod) : this.modifierModal.selectedModifiers.splice(idx, 1);
        },
        get allowsDineIn() {
            return this.salesModes.includes('DINE_IN');
        },
        get defaultOrderChannel() {
            return this.allowsDineIn ? 'DINE_IN' : (this.salesModes.includes('TAKEAWAY') ? 'TAKEAWAY' : 'GOJEK');
        },
        isChannelEnabled(channel) {
            const key = String(channel || '').toUpperCase();
            if (key === 'DINE_IN') return this.salesModes.includes('DINE_IN');
            if (key === 'TAKEAWAY') return this.salesModes.includes('TAKEAWAY');
            return this.salesModes.includes('DELIVERY');
        },
        hasMerchantPriceOverride(product, channel = this.orderChannel) {
            if (!product || !product.is_merchant_price_active) return false;
            const key = String(channel || '').toUpperCase();
            const mp = product.merchant_prices && typeof product.merchant_prices === 'object' ? product.merchant_prices : {};
            return Number(mp[key] || 0) > 0;
        },
        productChannelPrice(product, channel = this.orderChannel) {
            if (!product) return 0;
            if (this.hasMerchantPriceOverride(product, channel)) {
                return Number(product.merchant_prices[String(channel || '').toUpperCase()]);
            }
            return Number(product.effective_price !== undefined ? product.effective_price : (product.base_effective_price ?? product.price ?? 0));
        },
        modifierChannelPrice(mod, channel = this.orderChannel) {
            if (!mod) return 0;
            const key = String(channel || '').toUpperCase();
            if (mod.is_merchant_price_active && mod.resolved_merchant_prices && Number(mod.resolved_merchant_prices[key] || 0) > 0) {
                return Number(mod.resolved_merchant_prices[key]);
            }
            return Number(mod.price_adjustment || 0);
        },
        setOrderChannel(channel) {
            const next = String(channel).toUpperCase();
            if (!Object.hasOwn(orderChannels, next) || !this.isChannelEnabled(next) || this.orderChannel === next) return;

            this.orderChannel = next;
            this.fulfillmentType = this.channelMeta(next).fulfillment;
            this.merchantOrderCode = '';
            if (this.fulfillmentType !== 'DINE_IN') {
                this.selectedTable = '';
            }
            this.cart.forEach(item => {
                item.serving_type = this.fulfillmentType;
                const base = this.productChannelPrice(item, next);
                let extras = Number(item.variant_price_adjustment || 0);
                if (Array.isArray(item.modifiers) && item.modifiers.length > 0) {
                    item.modifiers.forEach(m => { extras += this.modifierChannelPrice(m, next); });
                    item.extras_total = extras;
                } else {
                    extras = Number(item.extras_total || 0);
                }
                item.price = base + extras;
                item.has_discount = Boolean(item.regular_price && base < item.regular_price) && !this.hasMerchantPriceOverride(item, next);
                item.subtotal = item.price * item.qty;
            });
        },
        channelMeta(channel) {
            return orderChannelMeta(channel || this.orderChannel);
        },
        orderChannelInfo(order) {
            return orderChannelMeta(order?.order_channel || order?.fulfillment_type || 'DINE_IN');
        },
        get isMerchantOrder() {
            return this.channelMeta().merchant === true;
        },
        get visiblePaymentOptions() {
            return this.isMerchantOrder
                ? [...this.paymentOptions, { value: 'OTHER', label: 'Dibayar di aplikasi', icon: 'fa-mobile-screen-button' }]
                : this.paymentOptions;
        },
        toggleServingType(idx) {
            if (!this.cart[idx] || this.fulfillmentType === 'DELIVERY' || !this.allowsDineIn) return;
            this.cart[idx].serving_type = (this.cart[idx].serving_type === 'TAKEAWAY') ? 'DINE_IN' : 'TAKEAWAY';
        },

        cancelRecallOrder() {
            this.recalledOrderId = null;
            this.clearCart();
            this.notify('Batal edit. Kembali ke transaksi baru.', 'info');
        },

        addToCart() {
            const p = this.modifierModal.product;
            const qty = this.modifierModal.qty;
            const variant = this.modifierModal.selectedVariant;
            const mods = [...this.modifierModal.selectedModifiers];
            const notes = this.modifierModal.notes.trim();
            const price = this.modalTotal;
            const baseChannelPrice = this.productChannelPrice(p);
            const extrasTotal = Math.max(0, price - baseChannelPrice);
            const servingType = this.modifierModal.servingType || this.fulfillmentType || this.channelMeta(this.defaultOrderChannel).fulfillment;

            this.cart.push({
                id: p.id, name: p.name,
                image: p.image_url || null,
                variant_id: variant?.id ?? null,
                variant: variant?.name ?? null,
                variant_price_adjustment: Number(variant?.price_adjustment || 0),
                modifiers: mods,
                notes, showNotes: Boolean(notes), qty, price,
                base_effective_price: Number(p.effective_price !== undefined ? p.effective_price : p.price),
                is_merchant_price_active: Boolean(p.is_merchant_price_active),
                merchant_prices: p.merchant_prices || {},
                extras_total: extrasTotal,
                regular_price: Number(p.price),
                has_discount: Boolean(p.has_active_discount) && !this.hasMerchantPriceOverride(p),
                discount_percentage: p.discount_percentage || null,
                subtotal: price * qty,
                serving_type: servingType,
            });

            this.modifierModal.show = false;
        },

        // ── Cart ──────────────────────────────
        changeQty(idx, delta) {
            this.cart[idx].qty = Math.max(1, this.cart[idx].qty + delta);
            this.cart[idx].subtotal = this.cart[idx].price * this.cart[idx].qty;
        },
        splitItem(idx) {
            const item = this.cart[idx];
            if (this.paymentPending || !item || item.qty <= 1 || this.cart.length >= 50) return;
            item.qty--;
            item.subtotal = item.price * item.qty;
            this.cart.splice(idx + 1, 0, {...item, line_key: null, modifiers: (item.modifiers ?? []).map(modifier => ({...modifier})), qty: 1, subtotal: item.price, showNotes: true});
            this.$nextTick(() => document.getElementById('item-notes-' + (idx + 1))?.focus());
        },
        removeItem(idx) { this.cart.splice(idx, 1); },
        clearCart() {
            this.cart = [];
            this.recalledOrderId = null;
            this.checkoutRequestId = null;
            this.customerName = '';
            this.selectedTable = '';
            this.merchantOrderCode = '';
            this.orderChannel = this.defaultOrderChannel;
            this.fulfillmentType = this.channelMeta(this.defaultOrderChannel).fulfillment;
            this.discount = {
                type: null,
                value: 0,
                amount: 0,
                reason: '',
                code: null,
                maxDiscount: null
            };
        },

        // ── Discount & Voucher Actions ───────────
        openDiscountModal() {
            if (this.cart.length === 0) {
                this.notify('Pilih menu terlebih dahulu untuk menerapkan diskon', 'error');
                return;
            }
            this.discountModal.voucherError = '';
            this.discountModal.voucherLoading = false;
            this.discountModal.show = true;
        },
        applyPresetDiscount(preset) {
            this.discount = {
                type: preset.type,
                value: Number(preset.value),
                amount: 0,
                reason: preset.name,
                code: null,
                maxDiscount: null
            };
            this.discountModal.show = false;
            this.notify(`Diskon ${preset.name} berhasil diterapkan!`, 'success');
        },
        applyQuickDiscount(type, value, name) {
            this.discount = {
                type: type,
                value: Number(value),
                amount: 0,
                reason: name,
                code: null,
                maxDiscount: null
            };
            this.discountModal.show = false;
            this.notify(`Diskon ${name} berhasil diterapkan!`, 'success');
        },
        applyManualDiscount() {
            const val = Number(this.discountModal.manualValue);
            if (!val || val <= 0) {
                this.notify('Masukkan nilai diskon yang valid', 'error');
                return;
            }
            if (this.discountModal.manualType === 'percentage' && val > 100) {
                this.notify('Persentase diskon maksimal 100%', 'error');
                return;
            }
            const defaultReason = this.discountModal.manualType === 'percentage'
                ? `Diskon ${val}%`
                : `Potongan Rp ${this.formatRp(val)}`;
            this.discount = {
                type: this.discountModal.manualType,
                value: val,
                amount: 0,
                reason: (this.discountModal.manualReason || '').trim() || defaultReason,
                code: null,
                maxDiscount: null
            };
            this.discountModal.show = false;
            this.notify('Diskon manual berhasil diterapkan!', 'success');
        },
        async applyVoucherCode() {
            const code = (this.discountModal.voucherCode || '').trim();
            if (!code) {
                this.discountModal.voucherError = 'Silakan ketik kode voucher.';
                return;
            }
            this.discountModal.voucherLoading = true;
            this.discountModal.voucherError = '';
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch((window.POS_INITIAL_DATA?.routes?.validateVoucher || '/admin/pos/vouchers/validate'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({
                        code: code,
                        subtotal: this.subtotal
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.discount = {
                        type: data.voucher.discount_type,
                        value: Number(data.voucher.discount_value),
                        amount: Number(data.discount_amount),
                        reason: data.voucher.name,
                        code: data.voucher.code,
                        maxDiscount: data.voucher.max_discount
                    };
                    this.discountModal.show = false;
                    this.discountModal.voucherCode = '';
                    this.notify(`Voucher "${data.voucher.code}" berhasil diterapkan!`, 'success');
                } else {
                    this.discountModal.voucherError = data.message || 'Kode voucher tidak valid.';
                }
            } catch (e) {
                this.discountModal.voucherError = 'Gagal memeriksa voucher. Silakan coba lagi.';
            } finally {
                this.discountModal.voucherLoading = false;
            }
        },
        async saveNewPosDiscountPreset() {
            const name = (this.discountModal.newPresetName || '').trim();
            const val = Number(this.discountModal.newPresetValue);
            const type = this.discountModal.newPresetType || 'percentage';
            if (!name) {
                this.notify('Nama shortcut wajib diisi', 'error');
                return;
            }
            if (isNaN(val) || val <= 0) {
                this.notify('Nilai diskon harus lebih dari 0', 'error');
                return;
            }
            if (type === 'percentage' && val > 100) {
                this.notify('Persentase maksimal 100%', 'error');
                return;
            }

            this.discountModal.isSavingPreset = true;
            try {
                const currentPresets = Array.isArray(this.discountSettings?.presets) ? [...this.discountSettings.presets] : [];
                currentPresets.push({
                    id: 'pos_p_' + Date.now(),
                    name: name,
                    type: type,
                    value: val
                });

                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch((window.POS_INITIAL_DATA?.routes?.saveDiscountSettings || '/admin/pos/discount-settings'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({
                        presets: currentPresets
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.discountSettings.presets = data.discount_settings.presets;
                    this.discountModal.newPresetName = '';
                    this.discountModal.newPresetValue = '';
                    this.notify('Shortcut diskon baru berhasil disimpan!', 'success');
                } else {
                    this.notify(data.message || 'Gagal menyimpan shortcut', 'error');
                }
            } catch (err) {
                this.notify('Koneksi gagal saat menyimpan shortcut', 'error');
            } finally {
                this.discountModal.isSavingPreset = false;
            }
        },

        async deletePosDiscountPreset(index) {
            if (!confirm('Hapus shortcut diskon ini?')) return;
            const currentPresets = Array.isArray(this.discountSettings?.presets) ? [...this.discountSettings.presets] : [];
            currentPresets.splice(index, 1);

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch((window.POS_INITIAL_DATA?.routes?.saveDiscountSettings || '/admin/pos/discount-settings'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({
                        presets: currentPresets
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.discountSettings.presets = data.discount_settings.presets;
                    this.notify('Shortcut diskon berhasil dihapus!', 'success');
                }
            } catch (err) {
                this.notify('Gagal menghapus shortcut', 'error');
            }
        },

        removeDiscount() {
            this.discount = {
                type: null,
                value: 0,
                amount: 0,
                reason: '',
                code: null,
                maxDiscount: null
            };
            this.notify('Diskon / voucher dihapus', 'info');
        },

        // ── Open Bill (Hold / Recall) ─────────────────────
        confirmOpenBill() {
            if (this.cart.length === 0) {
                this.notify('Keranjang belanja masih kosong', 'error');
                return;
            }
            this.openBillConfirmModal.show = true;
        },

        closeOpenBillSuccessModal() {
            this.openBillSuccessModal.show = false;
            this.openBillConfirmModal.show = false;
        },

        async executeHoldCart() {
            this.openBillConfirmModal.show = false;
            await this.holdCart();
        },

        async holdCart() {
            if (this.cart.length === 0 || this.paymentPending) return;
            this.paymentPending = true;
            const payload = {
                items: this.cartPayload(),
                table: this.fulfillmentType === 'DINE_IN' ? (this.selectedTable || null) : null,
                fulfillment_type: this.fulfillmentType || 'DINE_IN',
                order_channel: this.orderChannel || 'DINE_IN',
                merchant_order_code: (this.merchantOrderCode || '').trim() || null,
                customer_name: (this.customerName || '').trim() || null,
                recalled_order_id: this.recalledOrderId || null,
                voucher_code: this.discount.code || null,
                discount_type: this.discount.type || null,
                discount_value: this.discount.value || 0,
                discount_amount: this.discountAmount,
                discount_reason: this.discount.reason || null,
            };
            try {
                const res = await this.post((window.POS_INITIAL_DATA?.routes?.holdOrder || '/admin/pos/orders/hold'), payload);
                if (res.success) {
                    if (res.updated) {
                        this.heldOrders = this.heldOrders.map(o => o.id === res.order_id ? {
                            id: res.order_id,
                            total: res.total,
                            customer_name: res.customer_name,
                            table: res.table,
                            time: res.time,
                            items_count: res.items_count,
                        } : o);
                        this.notify(`Open Bill #${res.order_id} (${res.table}) berhasil diperbarui!`, 'success');
                    } else {
                        this.heldOrders.unshift({
                            id: res.order_id,
                            total: res.total,
                            customer_name: res.customer_name,
                            table: res.table,
                            time: res.time,
                            items_count: res.items_count,
                        });
                        this.notify(`Open Bill #${res.order_id} (${res.table}) berhasil disimpan!`, 'success');
                    }

                    this.openBillSuccessModal = {
                        show: true,
                        orderId: res.order_id,
                        table: res.table,
                        total: res.total,
                        updated: Boolean(res.updated),
                    };

                    this.recalledOrderId = null;
                    this.clearCart();
                }
            } catch (e) { this.notify(e.message || 'Gagal menyimpan Open Bill', 'error'); }
            finally { this.paymentPending = false; }
        },

        isValidOrderId(orderId) {
            const id = Number(orderId);
            return Number.isInteger(id) && id > 0;
        },

        canPrintSuccessReceipt() {
            return (this.successScreen.isOffline && Boolean(this.successScreen.offlineReceipt))
                || this.isValidOrderId(this.successScreen.orderId);
        },

        printKitchenTicket(orderId) {
            if (!this.isValidOrderId(orderId)) return;
            this.printReceiptSilently(`/admin/api/orders/${Number(orderId)}/print?type=kitchen`);
        },

        printTempBill(orderId) {
            if (!this.isValidOrderId(orderId)) return;
            this.printReceiptSilently(`/admin/api/orders/${Number(orderId)}/print?type=customer`);
        },

        async cancelHeldBill(orderId) {
            if (!confirm(`Batalkan Open Bill #${orderId}?`)) return;
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await window.oqariFetch(`/admin/pos/orders/${orderId}/hold`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': token || '',
                        'Accept': 'application/json',
                    }
                }).then(r => r.json());

                if (res.success) {
                    this.heldOrders = this.heldOrders.filter(o => o.id !== orderId);
                    if (this.recalledOrderId === orderId) {
                        this.recalledOrderId = null;
                        this.clearCart();
                    }
                    this.notify('Open Bill berhasil dibatalkan', 'success');
                } else {
                    this.notify(res.error || 'Gagal membatalkan Open Bill', 'error');
                }
            } catch (e) {
                this.notify('Gagal membatalkan Open Bill', 'error');
            }
        },

        async recallOrder(orderId) {
            try {
                const res = await this.post(`/admin/pos/orders/${orderId}/recall`, {});
                if (res.success) {
                    this.clearCart();
                    this.customerName = res.order.customer_name || '';
                    const savedChannel = String(res.order.order_channel || '').toUpperCase();
                    const merchant = orderChannelMeta(savedChannel).merchant;
                    this.fulfillmentType = merchant ? 'DELIVERY' : (res.order.fulfillment_type || 'DINE_IN');
                    this.orderChannel = merchant ? savedChannel : this.fulfillmentType;
                    this.selectedTable = this.fulfillmentType === 'DINE_IN' ? (res.order.table || '') : '';
                    this.merchantOrderCode = merchant ? (res.order.merchant_order_code || '') : '';
                    if (res.order.discount_amount > 0 || res.order.voucher_code) {
                        this.discount = {
                            type: null,
                            value: 0,
                            amount: Number(res.order.discount_amount || 0),
                            reason: res.order.discount_reason || '',
                            code: res.order.voucher_code || null,
                            maxDiscount: null
                        };
                    }
                    res.order.items.forEach(i => {
                        this.cart.push({
                            id: i.id, name: i.name,
                            image: i.image || null,
                            variant_id: i.variant_id, variant: i.variant,
                            modifiers: Array.isArray(i.modifiers) ? i.modifiers : [], notes: i.notes || '',
                            showNotes: Boolean(i.notes),
                            qty: i.qty, price: i.price, subtotal: i.subtotal,
                            serving_type: this.fulfillmentType === 'DELIVERY' ? 'DELIVERY' : (i.serving_type || 'DINE_IN'),
                        });
                    });
                    this.recalledOrderId = orderId;
                    this.heldOrders = this.heldOrders.filter(o => o.id !== orderId);
                    this.notify(`Open Bill #${orderId} (${res.order.table || 'Walk-in'}) dibuka`, 'success');
                }
            } catch (e) { this.notify('Gagal recall order', 'error'); }
        },

        // ── Payment ───────────────────────────
        formatCashInput(e) {
            const input = e.target;
            const oldVal = input.value;
            const oldCursor = input.selectionStart || 0;
            const digitsBefore = oldVal.slice(0, oldCursor).replace(/\D/g, '').length;
            const clean = oldVal.replace(/\D/g, '');
            const num = clean ? parseInt(clean, 10) : 0;
            this.paymentModal.amountPaid = clean ? num : '';
            const formatted = num > 0 ? num.toLocaleString('id-ID') : '';
            input.value = formatted;
            let newCursor = 0, count = 0;
            for (let i = 0; i < formatted.length; i++) {
                if (/\d/.test(formatted[i])) count++;
                if (count === digitsBefore) { newCursor = i + 1; break; }
            }
            if (count < digitsBefore) newCursor = formatted.length;
            input.setSelectionRange(newCursor, newCursor);
        },
        formatDiscountInput(e) {
            const input = e.target;
            if (this.discountModal.manualType === 'percentage') {
                const clean = input.value.replace(/[^\d.]/g, '');
                let num = clean ? parseFloat(clean) : 0;
                if (num > 100) num = 100;
                this.discountModal.manualValue = clean ? num : '';
                input.value = this.discountModal.manualValue;
            } else {
                const oldVal = input.value;
                const oldCursor = input.selectionStart || 0;
                const digitsBefore = oldVal.slice(0, oldCursor).replace(/\D/g, '').length;
                const clean = oldVal.replace(/\D/g, '');
                const num = clean ? parseInt(clean, 10) : 0;
                this.discountModal.manualValue = clean ? Math.min(num, this.subtotal) : '';
                const formatted = this.discountModal.manualValue ? Number(this.discountModal.manualValue).toLocaleString('id-ID') : '';
                input.value = formatted;
                let newCursor = 0, count = 0;
                for (let i = 0; i < formatted.length; i++) {
                    if (/\d/.test(formatted[i])) count++;
                    if (count === digitsBefore) { newCursor = i + 1; break; }
                }
                if (count < digitsBefore) newCursor = formatted.length;
                input.setSelectionRange(newCursor, newCursor);
            }
        },
        openPayment() {
            if (this.cart.length === 0 || this.paymentPending || !this.canManagePayments) return;
            this.paymentModal = {
                show: true,
                method: this.isMerchantOrder ? null : 'CASH',
                amountPaid: this.grandTotal,
            };
        },
        canPay() {
            if (!this.visiblePaymentOptions.some(({ value }) => value === this.paymentModal.method)) return false;
            if (this.paymentModal.method === 'CASH') return Number(this.paymentModal.amountPaid) >= this.grandTotal;
            return true;
        },
        async confirmPayment() {
            if (this.paymentPending || !this.canPay()) return;
            this.paymentPending = true;
            this.checkoutRequestId ??= window.newRequestId();
            const amountPaid = this.paymentModal.method === 'CASH' ? Number(this.paymentModal.amountPaid) : this.grandTotal;
            const payload = {
                request_id: this.checkoutRequestId,
                recalled_order_id: this.recalledOrderId,
                items: this.cartPayload(),
                payment_method: this.paymentModal.method,
                amount_paid: amountPaid,
                fulfillment_type: this.fulfillmentType,
                order_channel: this.orderChannel || 'DINE_IN',
                merchant_order_code: (this.merchantOrderCode || '').trim() || null,
                customer_name: (this.customerName || '').trim() || null,
                table: this.fulfillmentType === 'DINE_IN' ? (this.selectedTable || null) : null,
                voucher_code: this.discount.code || null,
                discount_type: this.discount.type || null,
                discount_value: this.discount.value || 0,
                discount_amount: this.discountAmount,
                discount_reason: this.discount.reason || null,
            };

            const queueLocally = async () => {
                const offline = window.oqariPosOffline;
                if (!offline) {
                    throw new Error('Mode offline belum siap di browser ini.');
                }
                if (this.recalledOrderId) {
                    throw new Error('Pembayaran Open Bill lama memerlukan koneksi internet.');
                }
                const { outletAccount, operatorTicket, crewExpiresAt } = window.POS_INITIAL_DATA ?? {};
                if (outletAccount && operatorTicket && (!crewExpiresAt || Date.now() >= crewExpiresAt * 1000)) {
                    throw new Error('Sesi Crew berakhir. Sambungkan internet dan masuk kembali.');
                }
                const merchantLabel = this.isMerchantOrder ? this.channelMeta().label : null;
                const change = Math.max(0, amountPaid - this.grandTotal);
                const receiptSnapshot = {
                    items: this.cart.map((i) => ({
                        name: i.name,
                        variant: i.variant_name || null,
                        modifiers: i.modifiers || [],
                        notes: i.notes || null,
                        qty: i.qty,
                        unit_price: Math.round((Number(i.subtotal || 0)) / Math.max(1, Number(i.qty || 1))),
                        subtotal: Number(i.subtotal || 0),
                    })),
                    subtotal: this.subtotal,
                    discount_amount: this.discountAmount,
                    grand_total: this.grandTotal,
                    payment_method: this.paymentModal.method,
                    payment_label: merchantLabel && payload.payment_method === 'OTHER' ? 'Dibayar di aplikasi' : null,
                    merchant_label: merchantLabel,
                    merchant_order_code: payload.merchant_order_code,
                    amount_paid: amountPaid,
                    change,
                    customer_name: payload.customer_name,
                    table: payload.table,
                    created_at: new Date().toISOString(),
                };
                const queued = await offline.queueOfflineOrder(this.offlineScopeKey(), {
                    requestId: this.checkoutRequestId,
                    payload: {
                        ...payload,
                        register_session_id: window.POS_INITIAL_DATA?.registerSessionId ?? null,
                        operator_ticket: window.POS_INITIAL_DATA?.operatorTicket ?? null,
                    },
                    summary: {
                        customer_name: payload.customer_name || 'Walk-in',
                        table: payload.table || (payload.fulfillment_type === 'TAKEAWAY' ? 'Takeaway' : 'Tanpa Meja'),
                        total: this.grandTotal,
                        payment_method: payload.payment_method,
                        items_count: this.cart.reduce((s, i) => s + Number(i.qty || 1), 0),
                    },
                    receipt: receiptSnapshot,
                });
                await this.refreshOfflineQueue();
                this.paymentModal.show = false;
                this.successScreen = {
                    show: true,
                    total: this.grandTotal,
                    change,
                    orderId: null,
                    isOffline: true,
                    localReceiptNo: queued.local_receipt_no,
                    offlineReceipt: { ...receiptSnapshot, local_receipt_no: queued.local_receipt_no },
                };
                this.notify(`Transaksi disimpan offline (${queued.local_receipt_no}). Akan sinkron otomatis saat online.`, 'info');
                if (this.printerStatus?.settings?.autoPrint) {
                    this.printReceipt('customer');
                }
            };

            try {
                if (!this.isOnline) {
                    await queueLocally();
                    return;
                }
                const res = await this.post((window.POS_INITIAL_DATA?.routes?.submitOrder || '/admin/pos/orders'), payload);
                if (res.success) {
                    this.recordCustomerPayment(res, amountPaid);
                    this.paymentModal.show = false;
                    this.successScreen = { show: true, total: res.total, change: res.change ?? 0, orderId: res.order_id, isOffline: false };
                    this.fetchIncoming();
                    if (this.printerStatus?.settings?.autoPrint) {
                        this.printReceipt('customer');
                    }
                }
            } catch (e) {
                if (window.oqariPosOffline?.isLikelyNetworkError(e) && !this.recalledOrderId) {
                    this.isOnline = false;
                    try {
                        await queueLocally();
                        return;
                    } catch (queueErr) {
                        this.notify(queueErr.message || 'Gagal menyimpan transaksi offline', 'error');
                        return;
                    }
                }
                this.notify(e.message || 'Gagal memproses pembayaran', 'error');
            }
            finally { this.paymentPending = false; }
        },

        // ── Success / New Order ───────────────
        async printReceipt(type = 'customer') {
            if (this.successScreen.isOffline && this.successScreen.offlineReceipt) {
                await this.printOfflineReceipt(this.successScreen.offlineReceipt, type);
                return;
            }
            if (!this.isValidOrderId(this.successScreen.orderId)) return;
            const orderId = Number(this.successScreen.orderId);

            const printer = window.oqariEscPosPrinter;
            let status = printer?.getStatus?.();
            const width = status?.settings?.paperWidth || '58mm';

            if (printer && !status?.connected && status?.settings?.mode !== 'browser') {
                status = (await printer.reconnectKnownPrinter?.().catch(() => null)) || status;
            }

            if (printer && status?.connected && status.settings?.mode !== 'browser') {
                try {
                    const res = await window.oqariFetch(`/admin/api/orders/${orderId}/receipt-data`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (res.ok) {
                        const data = await res.json();
                        await printer.printReceipt(data, { type });
                        this.notify('Struk berhasil dicetak ke printer thermal!', 'success');
                        return;
                    }
                } catch (err) {
                    this.notify(err?.message || 'Direct print gagal, beralih ke Browser Print.', 'error');
                }
            }

            this.printReceiptSilently(`/admin/api/orders/${orderId}/print?type=${type}&width=${width}`);
        },
        async printOfflineReceipt(receipt, type = 'customer') {
            if (!receipt) return;
            const printer = window.oqariEscPosPrinter;
            let status = printer?.getStatus?.();
            if (printer && !status?.connected && status?.settings?.mode !== 'browser') {
                status = (await printer.reconnectKnownPrinter?.().catch(() => null)) || status;
            }
            if (printer && status?.connected && status.settings?.mode !== 'browser') {
                try {
                    await printer.printReceipt({
                        ...receipt,
                        shop: window.POS_INITIAL_DATA?.shopInfo || {},
                    }, { type });
                    this.notify('Struk offline berhasil dicetak ke printer thermal!', 'success');
                    return;
                } catch (err) {
                    this.notify(err?.message || 'Direct print offline gagal, beralih ke Browser Print.', 'error');
                }
            }

            const offline = window.oqariPosOffline;
            if (!offline) return;
            const html = offline.buildOfflineReceiptHtml(receipt, window.POS_INITIAL_DATA?.shopInfo || {}, type);
            const iframe = this.ensureReceiptIframe();
            iframe.removeAttribute('src');
            iframe.srcdoc = html;
            iframe.onload = () => {
                try {
                    iframe.contentWindow?.focus();
                    iframe.contentWindow?.print();
                } catch {}
            };
        },
        async printAll() {
            if (this.successScreen.isOffline && this.successScreen.offlineReceipt) {
                await this.printOfflineReceipt(this.successScreen.offlineReceipt, 'customer');
                setTimeout(() => {
                    this.printOfflineReceipt(this.successScreen.offlineReceipt, 'kitchen');
                }, 800);
                return;
            }
            if (!this.isValidOrderId(this.successScreen.orderId)) return;
            const orderId = Number(this.successScreen.orderId);
            const printer = window.oqariEscPosPrinter;
            let status = printer?.getStatus?.();
            const width = status?.settings?.paperWidth || '58mm';

            if (printer && !status?.connected && status?.settings?.mode !== 'browser') {
                status = (await printer.reconnectKnownPrinter?.().catch(() => null)) || status;
            }

            if (printer && status?.connected && status.settings?.mode !== 'browser') {
                await this.printReceipt('customer');
                await this.printReceipt('kitchen');
                return;
            }

            this.printReceiptSilently(`/admin/api/orders/${orderId}/print?type=customer&width=${width}`);
            this.printReceiptSilently(`/admin/api/orders/${orderId}/print?type=kitchen&width=${width}`);
        },
        ensureReceiptIframe() {
            let iframe = document.getElementById('receipt-print-iframe');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'receipt-print-iframe';
                iframe.style.position = 'fixed';
                iframe.style.right = '0';
                iframe.style.bottom = '0';
                iframe.style.width = '1px';
                iframe.style.height = '1px';
                iframe.style.opacity = '0.01';
                iframe.style.border = '0';
                iframe.style.pointerEvents = 'none';
                iframe.style.zIndex = '-9999';
                document.body.appendChild(iframe);
            }
            return iframe;
        },
        printReceiptSilently(url) {
            const targetUrl = window.oqariBranchUrl(url);
            if (!window.__oqariPrintQueue) {
                window.__oqariPrintQueue = [];
                window.__oqariPrintActive = false;
                window.__oqariPrintTimer = null;
                window.addEventListener('message', (event) => {
                    if (event.origin === window.location.origin && event.data?.type === 'oqari-afterprint') {
                        this.finishCurrentPrint();
                    }
                });
            }
            window.__oqariPrintQueue.push(targetUrl);
            this.processPrintQueue();
        },
        processPrintQueue() {
            if (window.__oqariPrintActive || !window.__oqariPrintQueue?.length) return;
            window.__oqariPrintActive = true;
            const nextUrl = window.__oqariPrintQueue.shift();
            const iframe = this.ensureReceiptIframe();
            iframe.removeAttribute('srcdoc');
            iframe.src = nextUrl;
            clearTimeout(window.__oqariPrintTimer);
            window.__oqariPrintTimer = setTimeout(() => {
                this.finishCurrentPrint();
            }, 15000);
        },
        finishCurrentPrint() {
            clearTimeout(window.__oqariPrintTimer);
            window.__oqariPrintActive = false;
            if (window.__oqariPrintQueue?.length) {
                setTimeout(() => this.processPrintQueue(), 250);
            }
        },
        newOrder() {
            this.successScreen = { show: false, total: 0, change: 0, orderId: null, isOffline: false };
            this.clearCart();
        },

        // ── Keyboard Shortcuts ────────────────
        handleKey(e) {
            if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
            if (this.openBillConfirmModal.show) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.executeHoldCart();
                    return;
                }
                if (e.key === 'Escape') {
                    e.preventDefault();
                    this.openBillConfirmModal.show = false;
                    return;
                }
            }
            if (this.successScreen.show && (e.key === 'Enter' || e.key === 'Escape' || e.key === ' ')) {
                e.preventDefault();
                this.newOrder();
                return;
            }
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                this.$refs.searchInput?.focus();
                return;
            }
            switch (e.key) {
                case 'F1': e.preventDefault(); this.$refs.searchInput?.focus(); break;
                case 'F2': e.preventDefault(); this.confirmOpenBill(); break;
                case 'F3': e.preventDefault(); if (this.cart.length > 0 && this.discountSettings?.is_enabled) this.openDiscountModal(); break;
                case 'F4': e.preventDefault(); if (this.cart.length > 0) this.openPayment(); break;
                case 'F5': e.preventDefault(); if (this.paymentModal.show) { this.paymentModal.method='CASH'; this.$nextTick(() => this.$refs.cashInput?.focus()); } break;
                case 'F6': e.preventDefault(); if (this.paymentModal.show) this.paymentModal.method='QRIS'; break;
                case 'F7': e.preventDefault(); if (this.successScreen.show) this.printReceipt('customer'); break;
                case 'F8': e.preventDefault(); if (this.successScreen.show) this.printReceipt('kitchen'); break;
                case 'Escape': this.modifierModal.show = false; this.paymentModal.show = false; this.openBillConfirmModal.show = false; this.openBillSuccessModal.show = false; this.discountModal.show = false; break;
            }
        },

        // ── Helpers ───────────────────────────
        cartPayload() {
            return this.cart.map(i => ({
                id: i.id, qty: i.qty,
                variant_id: i.variant_id,
                modifiers: (i.modifiers ?? []).map(m => typeof m === 'object' && m !== null ? m.id : parseInt(m)).filter(m => !isNaN(m) && m > 0),
                notes: (i.notes || '').trim() || null,
                serving_type: i.serving_type || 'DINE_IN',
            }));
        },
        async post(url, data) {
            const res = await window.oqariFetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify(data),
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.errors ? Object.values(json.errors).flat().join(' ') : json.message || 'Permintaan gagal. Silakan coba lagi.');
            return json;
        },
        async submitTableSetup() {
            if (!this.tableSetupModal.name) return;
            this.tableSetupModal.loading = true;
            try {
                const res = await window.oqariFetch('/admin/api/table', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ name: this.tableSetupModal.name })
                });
                const data = await res.json();
                if (data.success) {
                    this.tablesCount++;
                    const select = document.getElementById('pos-table-select');
                    if (select) {
                        const opt = document.createElement('option');
                        opt.value = this.tableSetupModal.name;
                        opt.textContent = this.tableSetupModal.name;
                        select.appendChild(opt);
                    }
                    this.selectedTable = this.tableSetupModal.name;
                    this.tableSetupModal.show = false;
                    this.tableSetupModal.name = '';
                    this.notify('Meja berhasil dibuat!', 'success');
                } else {
                    this.notify(data.message || 'Gagal membuat meja', 'error');
                }
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan', 'error');
            } finally {
                this.tableSetupModal.loading = false;
            }
        },

        formatRp(n) { return Number(n ?? 0).toLocaleString('id-ID'); },
        notify(msg, type = 'success') {
            if (this.toast.timeout) clearTimeout(this.toast.timeout);
            this.toast.message = msg;
            this.toast.type = type;
            this.toast.show = true;
            this.toast.timeout = setTimeout(() => {
                this.toast.show = false;
            }, 3500);
        },
    };
}

if (typeof window !== 'undefined') {
    window.posApp = posApp;
}
