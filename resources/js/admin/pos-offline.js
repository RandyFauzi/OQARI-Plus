const DB_NAME = 'oqari_pos_offline_v1';
const DB_VERSION = 1;
const STORE_SNAPSHOTS = 'snapshots';
const STORE_OUTBOX = 'outbox';

const memorySnapshots = new Map();
const memoryOutbox = new Map();

function hasIndexedDb() {
    return typeof indexedDB !== 'undefined';
}

function openDb() {
    if (!hasIndexedDb()) {
        return Promise.resolve(null);
    }

    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains(STORE_SNAPSHOTS)) {
                db.createObjectStore(STORE_SNAPSHOTS, { keyPath: 'scopeKey' });
            }
            if (!db.objectStoreNames.contains(STORE_OUTBOX)) {
                const outbox = db.createObjectStore(STORE_OUTBOX, { keyPath: 'request_id' });
                outbox.createIndex('scopeKey', 'scopeKey', { unique: false });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function withStore(storeName, mode, callback) {
    const db = await openDb();
    if (!db) {
        return callback(null);
    }

    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, mode);
        const store = tx.objectStore(storeName);
        let result;
        try {
            result = callback(store, (val) => { result = val; });
        } catch (err) {
            reject(err);
            return;
        }
        tx.oncomplete = () => resolve(result);
        tx.onerror = () => reject(tx.error);
        tx.onabort = () => reject(tx.error || new Error('IndexedDB transaction aborted'));
    });
}

export function buildScopeKey(shopId, branchId = null) {
    return `${shopId || 'default'}:${branchId || 'main'}`;
}

export function generateLocalReceiptNo(date = new Date()) {
    const hh = String(date.getHours()).padStart(2, '0');
    const mm = String(date.getMinutes()).padStart(2, '0');
    const suffix = Math.random().toString(36).slice(2, 6).toUpperCase();
    return `OFF-${hh}${mm}-${suffix}`;
}

export async function saveCatalogSnapshot(scopeKey, snapshot) {
    const record = {
        scopeKey,
        savedAt: new Date().toISOString(),
        ...snapshot,
    };

    if (!hasIndexedDb()) {
        memorySnapshots.set(scopeKey, record);
        return record;
    }

    await withStore(STORE_SNAPSHOTS, 'readwrite', (store) => {
        store.put(record);
    });

    return record;
}

export async function loadCatalogSnapshot(scopeKey) {
    if (!hasIndexedDb()) {
        return memorySnapshots.get(scopeKey) || null;
    }

    return withStore(STORE_SNAPSHOTS, 'readonly', (store, setResult) => {
        const req = store.get(scopeKey);
        req.onsuccess = () => setResult(req.result || null);
    });
}

export async function queueOfflineOrder(scopeKey, { requestId, payload, summary = {}, receipt = {} }) {
    const nowIso = new Date().toISOString();
    const record = {
        request_id: requestId,
        scopeKey,
        local_receipt_no: generateLocalReceiptNo(),
        client_created_at: nowIso,
        payload,
        summary,
        receipt,
        status: 'pending',
        attempts: 0,
        last_error: null,
    };

    if (!hasIndexedDb()) {
        memoryOutbox.set(requestId, record);
        return record;
    }

    await withStore(STORE_OUTBOX, 'readwrite', (store) => {
        store.put(record);
    });

    return record;
}

export async function updateOutboxOrder(record) {
    if (!hasIndexedDb()) {
        memoryOutbox.set(record.request_id, record);
        return record;
    }

    await withStore(STORE_OUTBOX, 'readwrite', (store) => {
        store.put(record);
    });

    return record;
}

export async function removeOutboxOrder(requestId) {
    if (!hasIndexedDb()) {
        memoryOutbox.delete(requestId);
        return;
    }

    await withStore(STORE_OUTBOX, 'readwrite', (store) => {
        store.delete(requestId);
    });
}

export async function listOutboxOrders(scopeKey) {
    let items = [];

    if (!hasIndexedDb()) {
        items = Array.from(memoryOutbox.values()).filter((item) => item.scopeKey === scopeKey);
    } else {
        items = await withStore(STORE_OUTBOX, 'readonly', (store, setResult) => {
            const index = store.index('scopeKey');
            const req = index.getAll(scopeKey);
            req.onsuccess = () => setResult(req.result || []);
        });
    }

    return items.sort((a, b) => String(a.client_created_at).localeCompare(String(b.client_created_at)));
}

export function isLikelyNetworkError(error) {
    if (typeof navigator !== 'undefined' && navigator.onLine === false) {
        return true;
    }
    if (!error) return false;
    if (error.name === 'TypeError' || error.name === 'AbortError') return true;
    const msg = String(error.message || '').toLowerCase();
    return msg.includes('failed to fetch') || msg.includes('networkerror') || msg.includes('network request failed') || msg.includes('load failed');
}

export async function syncOutboxOrders(scopeKey, sendFn, { onProgress } = {}) {
    const queue = await listOutboxOrders(scopeKey);
    const result = {
        synced: 0,
        failed: 0,
        remaining: queue.length,
        pausedForAuth: false,
        networkInterrupted: false,
        syncedOrders: [],
    };

    for (const item of queue) {
        const syncingRecord = { ...item, status: 'syncing', attempts: (item.attempts || 0) + 1 };
        await updateOutboxOrder(syncingRecord);
        if (onProgress) onProgress(syncingRecord);

        try {
            const response = await sendFn({
                ...item.payload,
                request_id: item.request_id,
                offline_created_at: item.client_created_at,
                local_receipt_no: item.local_receipt_no,
                is_offline_sync: true,
            });

            if (response && response.status === 401 || response?.status === 419) {
                await updateOutboxOrder({ ...syncingRecord, status: 'pending', last_error: 'Sesi berakhir. Silakan login ulang.' });
                result.pausedForAuth = true;
                break;
            }

            if (response && response.ok === false) {
                const errorMsg = response.message || 'Gagal sinkronisasi pesanan.';
                await updateOutboxOrder({ ...syncingRecord, status: 'failed', last_error: errorMsg });
                result.failed += 1;
                continue;
            }

            await removeOutboxOrder(item.request_id);
            result.synced += 1;
            result.remaining -= 1;
            result.syncedOrders.push({
                request_id: item.request_id,
                local_receipt_no: item.local_receipt_no,
                server_order_id: response?.order_id ?? null,
            });
        } catch (err) {
            if (err?.status === 401 || err?.status === 419) {
                await updateOutboxOrder({ ...syncingRecord, status: 'pending', last_error: 'Sesi berakhir. Silakan login ulang.' });
                result.pausedForAuth = true;
                break;
            }
            if (isLikelyNetworkError(err)) {
                await updateOutboxOrder({ ...syncingRecord, status: 'pending', last_error: null });
                result.networkInterrupted = true;
                break;
            }
            await updateOutboxOrder({ ...syncingRecord, status: 'failed', last_error: err?.message || 'Validasi gagal di server.' });
            result.failed += 1;
        }
    }

    return result;
}

export function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function buildOfflineReceiptHtml(receipt, shopInfo = {}, type = 'customer') {
    const formatRp = (val) => 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
    const items = Array.isArray(receipt.items) ? receipt.items : [];
    const createdAt = receipt.created_at ? new Date(receipt.created_at) : new Date();
    const dateStr = createdAt.toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
    });

    const rowsHtml = items.map((item) => {
        const mods = Array.isArray(item.modifiers) && item.modifiers.length
            ? `<div class="meta">+ ${item.modifiers.map((m) => escapeHtml(typeof m === 'object' ? m.name : m)).join(', ')}</div>`
            : '';
        const variant = item.variant ? ` (${escapeHtml(item.variant)})` : '';
        const notes = item.notes ? `<div class="meta">Catatan: ${escapeHtml(item.notes)}</div>` : '';
        const priceLine = type === 'kitchen'
            ? ''
            : `<div class="line"><span>${item.qty} x ${formatRp(item.unit_price)}</span><span>${formatRp(item.subtotal)}</span></div>`;

        return `<div class="item">
            <div class="item-name">${item.qty}x ${escapeHtml(item.name)}${variant}</div>
            ${mods}${notes}${priceLine}
        </div>`;
    }).join('');

    const totalsHtml = type === 'kitchen' ? '' : `
        <hr>
        <div class="line"><span>Subtotal</span><span>${formatRp(receipt.subtotal)}</span></div>
        ${Number(receipt.discount_amount || 0) > 0 ? `<div class="line"><span>Diskon</span><span>-${formatRp(receipt.discount_amount)}</span></div>` : ''}
        <div class="line total"><span>TOTAL</span><span>${formatRp(receipt.grand_total)}</span></div>
        <div class="line"><span>Bayar (${escapeHtml(receipt.payment_label || receipt.payment_method || 'CASH')})</span><span>${formatRp(receipt.amount_paid)}</span></div>
        <div class="line"><span>Kembali</span><span>${formatRp(receipt.change)}</span></div>
    `;

    return `<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Struk Offline ${escapeHtml(receipt.local_receipt_no)}</title>
    <style>
        @page { margin: 4mm; size: 58mm auto; }
        body { font-family: monospace; font-size: 12px; width: 54mm; margin: 0 auto; color: #111; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .meta { font-size: 10px; color: #444; }
        .item { margin: 6px 0; }
        .item-name { font-weight: bold; }
        .line { display: flex; justify-content: space-between; gap: 8px; }
        .total { font-weight: bold; font-size: 13px; margin-top: 4px; }
        hr { border: 0; border-top: 1px dashed #666; margin: 8px 0; }
    </style></head><body>
        <div class="center">
            <div class="bold" style="font-size:14px;">${escapeHtml(shopInfo.name || 'OQARI CAFE')}</div>
            ${shopInfo.address ? `<div class="meta">${escapeHtml(shopInfo.address)}</div>` : ''}
            <div class="meta">${type === 'kitchen' ? 'TIKET DAPUR (OFFLINE)' : 'STRUK OFFLINE'}</div>
        </div>
        <hr>
        <div>No: <strong>${escapeHtml(receipt.local_receipt_no || 'OFFLINE')}</strong></div>
        <div>Tgl: ${escapeHtml(dateStr)}</div>
        ${receipt.customer_name ? `<div>Pelanggan: ${escapeHtml(receipt.customer_name)}</div>` : ''}
        ${receipt.merchant_label ? `<div>Kanal: ${escapeHtml(receipt.merchant_label)}${receipt.merchant_order_code ? ` · ${escapeHtml(receipt.merchant_order_code)}` : ''}</div>` : ''}
        ${receipt.table ? `<div>Meja: ${escapeHtml(receipt.table)}</div>` : ''}
        <hr>
        ${rowsHtml}
        ${totalsHtml}
        <hr>
        <div class="center meta">${escapeHtml(shopInfo.receipt_footer || 'Terima kasih! (Menunggu sinkronisasi)')}</div>
    </body></html>`;
}

if (typeof window !== 'undefined') {
    window.oqariPosOffline = {
        buildScopeKey,
        saveCatalogSnapshot,
        loadCatalogSnapshot,
        queueOfflineOrder,
        updateOutboxOrder,
        removeOutboxOrder,
        listOutboxOrders,
        isLikelyNetworkError,
        syncOutboxOrders,
        buildOfflineReceiptHtml,
    };
}
