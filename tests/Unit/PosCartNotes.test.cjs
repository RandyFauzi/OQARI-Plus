const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const vm = require('node:vm');
const { orderChannels, orderChannelMeta } = require('../../resources/js/admin/order-channels.js');

const source = readFileSync(join(__dirname, '../../resources/js/admin/pos-app.js'), 'utf8')
    .replace(/^import .*order-channels\.js.*$/m, '')
    .replace(/^export\s+function\s+posApp/m, 'function posApp');

function app() {
    const context = vm.createContext({
        window: { POS_INITIAL_DATA: { canManagePayments: true } },
        orderChannels,
        orderChannelMeta,
        document: {
            getElementById: () => ({ focus() {} }),
            querySelector: () => null,
        },
        URLSearchParams,
    });
    vm.runInContext(source, context);
    const state = context.posApp();
    state.$nextTick = callback => callback();
    return state;
}

const product = { id: 1, name: 'Latte', price: 25000 };

test('ordinary products can receive a note without variants and keep separate from new plain items', () => {
    const state = app();
    state.handleProductClick(product);
    state.cart[0].notes = 'Tanpa gula';
    state.handleProductClick(product);
    assert.equal(state.cart.length, 2);
    assert.equal(state.cart[0].notes, 'Tanpa gula');
    assert.equal(state.cart[1].notes, '');
});

test('splitting one item preserves quantity, totals, variant, and independent notes and modifiers', () => {
    const state = app();
    state.cart = [{ ...product, qty: 3, subtotal: 75000, variant_id: 4, notes: 'Tanpa gula', modifiers: [{ id: 9, name: 'Shot' }] }];
    state.splitItem(0);
    assert.equal(state.cart.length, 2);
    assert.equal(state.cart[0].qty, 2);
    assert.equal(state.cart[1].qty, 1);
    assert.equal(state.subtotal, 75000);
    assert.equal(state.cart[1].variant_id, 4);
    state.cart[1].notes = 'Es sedikit';
    state.cart[1].modifiers[0].name = 'Different';
    assert.equal(state.cart[0].notes, 'Tanpa gula');
    assert.equal(state.cart[0].modifiers[0].name, 'Shot');
    const payload = state.cartPayload();
    assert.equal(payload[0].notes, 'Tanpa gula');
    assert.equal(payload[1].notes, 'Es sedikit');
});

test('split respects single quantity, pending payment, and maximum cart size', () => {
    const state = app();
    state.cart = [{ ...product, qty: 1, subtotal: 25000 }];
    state.splitItem(0);
    assert.equal(state.cart.length, 1);
    state.cart[0].qty = 2;
    state.paymentPending = true;
    state.splitItem(0);
    assert.equal(state.cart[0].qty, 2);
    state.paymentPending = false;
    state.cart = Array.from({ length: 50 }, () => ({ ...product, qty: 2 }));
    state.splitItem(0);
    assert.equal(state.cart.length, 50);
    assert.equal(state.cart[0].qty, 2);
});

test('payload trims notes and clearing a note sends null', () => {
    const state = app();
    state.cart = [{ ...product, qty: 1, notes: '  Panas\nTanpa gula  ', modifiers: [] }];
    assert.equal(state.cartPayload()[0].notes, 'Panas\nTanpa gula');
    state.cart[0].notes = '   ';
    assert.equal(state.cartPayload()[0].notes, null);
});

test('changing merchant clears the previous reference and locks items to delivery', () => {
    const state = app();
    state.handleProductClick(product);
    state.selectedTable = 'A1';
    state.setOrderChannel('GOJEK');
    state.merchantOrderCode = 'GF-123';
    state.setOrderChannel('GOJEK');
    assert.equal(state.merchantOrderCode, 'GF-123');
    assert.equal(state.selectedTable, '');
    state.setOrderChannel('SHOPEE');
    assert.equal(state.merchantOrderCode, '');
    assert.equal(state.cartPayload()[0].serving_type, 'DELIVERY');
    state.merchantOrderCode = 'SF-345';
    state.clearCart();
    assert.equal(state.orderChannel, 'DINE_IN');
    assert.equal(state.fulfillmentType, 'DINE_IN');
    assert.equal(state.merchantOrderCode, '');
});

test('merchant checkout waits for an explicit payment choice and direct orders cannot select app payment', () => {
    const state = app();
    state.handleProductClick(product);
    state.setOrderChannel('GRAB');
    state.openPayment();
    assert.equal(state.canPay(), false);
    state.paymentModal.method = 'OTHER';
    assert.equal(state.canPay(), true);
    state.setOrderChannel('TAKEAWAY');
    assert.equal(state.canPay(), false);
    state.openPayment();
    assert.equal(state.paymentModal.method, 'CASH');
    assert.equal(state.canPay(), true);
});
