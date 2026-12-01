const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const vm = require('node:vm');

const source = readFileSync(join(__dirname, '../../resources/js/admin/pos-offline.js'), 'utf8')
    .replace(/^export\s+/gm, '');

function createOffline() {
    const context = vm.createContext({
        window: {},
        Date,
        Math,
        Error,
        Promise,
        Number,
        String,
        Array,
        Object,
        JSON,
    });
    vm.runInContext(source, context);
    return context.window.oqariPosOffline;
}

test('outbox isolates queued orders per shopId and branchId scope', async () => {
    const offline = createOffline();
    const scopeA = offline.buildScopeKey(10, 1);
    const scopeB = offline.buildScopeKey(10, 2);

    assert.equal(scopeA, '10:1');
    assert.equal(scopeB, '10:2');
    assert.equal(offline.buildScopeKey(10, null), '10:main');

    await offline.queueOfflineOrder(scopeA, {
        requestId: 'req-a1',
        payload: { items: [{ id: 1, qty: 1 }] },
        summary: { total: 25000 },
    });
    await offline.queueOfflineOrder(scopeB, {
        requestId: 'req-b1',
        payload: { items: [{ id: 2, qty: 1 }] },
        summary: { total: 30000 },
    });

    const listA = await offline.listOutboxOrders(scopeA);
    const listB = await offline.listOutboxOrders(scopeB);

    assert.equal(listA.length, 1);
    assert.equal(listA[0].request_id, 'req-a1');
    assert.equal(listB.length, 1);
    assert.equal(listB[0].request_id, 'req-b1');
});

test('syncOutboxOrders processes FIFO and removes synced orders', async () => {
    const offline = createOffline();
    const scope = offline.buildScopeKey(1, null);

    await offline.queueOfflineOrder(scope, { requestId: 'req-1', payload: { seq: 1 } });
    await new Promise(r => setTimeout(r, 5));
    await offline.queueOfflineOrder(scope, { requestId: 'req-2', payload: { seq: 2 } });

    const sent = [];
    const result = await offline.syncOutboxOrders(scope, async (payload) => {
        sent.push(payload.seq);
        return { ok: true };
    });

    assert.deepEqual(sent, [1, 2]);
    assert.equal(result.synced, 2);
    assert.equal(result.failed, 0);
    assert.equal(result.pausedForAuth, false);
    assert.equal((await offline.listOutboxOrders(scope)).length, 0);
});

test('syncOutboxOrders pauses and preserves queue on 401 or 419', async () => {
    const offline = createOffline();
    const scope = offline.buildScopeKey(2, null);

    await offline.queueOfflineOrder(scope, { requestId: 'req-auth-1', payload: { seq: 1 } });
    await offline.queueOfflineOrder(scope, { requestId: 'req-auth-2', payload: { seq: 2 } });

    const result = await offline.syncOutboxOrders(scope, async () => {
        const err = new Error('Unauthenticated');
        err.status = 401;
        throw err;
    });

    assert.equal(result.synced, 0);
    assert.equal(result.pausedForAuth, true);
    assert.equal((await offline.listOutboxOrders(scope)).length, 2);
});

test('syncOutboxOrders marks 422 item failed without blocking subsequent orders', async () => {
    const offline = createOffline();
    const scope = offline.buildScopeKey(3, null);

    await offline.queueOfflineOrder(scope, { requestId: 'req-bad', payload: { seq: 1 } });
    await new Promise(r => setTimeout(r, 5));
    await offline.queueOfflineOrder(scope, { requestId: 'req-good', payload: { seq: 2 } });

    const result = await offline.syncOutboxOrders(scope, async (payload) => {
        if (payload.seq === 1) {
            const err = new Error('Invalid voucher');
            err.status = 422;
            throw err;
        }
        return { ok: true };
    });

    assert.equal(result.synced, 1);
    assert.equal(result.failed, 1);

    const remaining = await offline.listOutboxOrders(scope);
    assert.equal(remaining.length, 1);
    assert.equal(remaining[0].request_id, 'req-bad');
    assert.equal(remaining[0].status, 'failed');
    assert.equal(remaining[0].last_error, 'Invalid voucher');
});

test('buildOfflineReceiptHtml escapes HTML special characters in customer, shop, and notes', () => {
    const offline = createOffline();
    const html = offline.buildOfflineReceiptHtml(
        {
            local_receipt_no: 'OFF-123',
            customer_name: '<script>alert(1)</script>',
            payment_method: 'CASH',
            grand_total: 25000,
            amount_paid: 50000,
            change_amount: 25000,
            items: [
                {
                    name: 'Kopi <b>Susu</b>',
                    qty: 1,
                    subtotal: 25000,
                    notes: '<img src=x onerror=alert(2)>',
                },
            ],
        },
        {
            name: 'Toko <Test>',
            address: 'Jl. "Merdeka" & No. 1',
            receipt_footer: 'Terima kasih <3',
        },
        'customer'
    );

    assert.equal(html.includes('<script>'), false);
    assert.equal(html.includes('<img src=x'), false);
    assert.equal(html.includes('&lt;script&gt;alert(1)&lt;/script&gt;'), true);
    assert.equal(html.includes('&lt;img src=x onerror=alert(2)&gt;'), true);
    assert.equal(html.includes('Toko &lt;Test&gt;'), true);
});
