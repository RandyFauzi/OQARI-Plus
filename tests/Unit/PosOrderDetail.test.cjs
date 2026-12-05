const { test } = require('node:test');
const assert = require('node:assert/strict');
const { orderDetailDialog } = require('../../resources/js/admin/order-detail.js');
const { isAwaitingStaticQris } = require('../../resources/js/admin/order-channels.js');

test('static QRIS stays in payment review until the received amount and reference are confirmed', async () => {
    const state = orderDetailDialog({ canManagePayments: true, canManageOrders: true });
    state.order = {
        id: 12, total: 32000, payment_channel: 'qris_static', payment_status: 'UNPAID', order_status: 'HOLD',
        items: [{ batch_no: 1, status: 'new' }],
    };
    assert.equal(isAwaitingStaticQris(state.order), true);
    assert.deepEqual(state.readyBatches, []);
    state.reference = '  TX-12  ';
    state.amount = '31500';
    assert.equal(state.canConfirmPayment, false);
    state.amount = '32000';
    const calls = [];
    state.send = async (path, data) => {
        calls.push([path, data]);
        return { payment_status: 'PAID' };
    };
    state.$dispatch = () => {};
    state.load = async () => {};
    await state.confirmPayment();
    assert.deepEqual(calls, [['/admin/pos/static-qris/12/confirm', { reference: 'TX-12', received_amount: 32000 }]]);
    assert.equal(state.paid, true);
    assert.deepEqual(state.readyBatches, [1]);
});

test('the detail only confirms new batches and sends the expected status of each batch', async () => {
    const state = orderDetailDialog({ canManagePayments: false, canManageOrders: true });
    state.order = {
        id: 4, payment_status: 'PAID', order_status: 'CONFIRMED',
        items: [{ batch_no: 1, status: 'ready' }, { batch_no: 2, status: 'new' }, { batch_no: 3, status: 'new' }],
    };
    const calls = [];
    state.send = async (path, data) => {
        calls.push([path, data]);
        return { batch_status: 'cooking', order_status: 'PREPARING' };
    };
    state.$dispatch = () => {};
    await state.confirmBatch(1);
    await state.confirmBatch(2);
    assert.deepEqual(calls, [['/admin/api/orders/4/batch-status', { batch_no: 2, status: 'cooking', expected_status: 'new' }]]);
    assert.deepEqual(state.order.items.map(item => item.status), ['ready', 'cooking', 'new']);
    assert.deepEqual(state.readyBatches, [3]);
});
