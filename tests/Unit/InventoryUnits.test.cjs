const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const vm = require('node:vm');
const { isAwaitingStaticQris, orderChannelMeta } = require('../../resources/js/admin/order-channels.js');

const source = readFileSync(join(__dirname, '../../resources/js/admin/dashboard-app.js'), 'utf8')
    .replace(/^import .*order-channels\.js.*$/m, '')
    .replace(/^\s*export\s+function\s+createDashboardApp/m, 'function createDashboardApp');

function app() {
    const requests = [];
    const fakeFetch = (url, options) => {
        requests.push({ url, options });
        return new Promise(() => {});
    };
    const context = vm.createContext({
        isAwaitingStaticQris,
        orderChannelMeta,
        fetch: fakeFetch,
        window: {
            oqariFetch: fakeFetch,
            OQARI_THEME: { primaryOptions: [], primary: '#641d35' },
            INITIAL_DATA: {
                permissions: ['manage-inventory'],
                pages: [],
                user: {},
                categories: [],
                shop: {},
                stockUnits: { pcs: 'Pcs', dus: 'Dus', botol: 'Botol', pack: 'Pack' },
                shiftDefaults: {},
                routes: {},
            },
            location: { search: '' },
            innerWidth: 1200,
        },
        document: {
            addEventListener() {},
            querySelector: () => null,
        },
        localStorage: { getItem: () => null },
        URLSearchParams,
    });
    vm.runInContext(source, context);
    const state = context.createDashboardApp();
    state.addToast = () => {};
    state.adjustForm = { raw_material_id: 1, type: 'adjustment', amount: '0' };
    return { state, requests };
}

test('stock balances retain six decimal places when needed and packaging labels are consistent', () => {
    const { state } = app();
    assert.equal(state.formatStock('10.000001'), '10,000001');
    assert.equal(state.formatStock('10.000000'), '10');
    for (const [unit, label] of Object.entries(state.stockUnits)) {
        assert.equal(state.stockUnitLabel(unit), label);
    }
    assert.equal(state.stockUnitLabel('karung'), 'karung');
});

test('zero stock opname is submitted but zero restock and waste are blocked', () => {
    const { state, requests } = app();
    state.submitStockAdjustment();
    assert.equal(requests.length, 1);
    for (const type of ['in', 'waste']) {
        state.adjustForm.type = type;
        state.submitStockAdjustment();
    }
    assert.equal(requests.length, 1);
});

test('empty, negative, and nonnumeric adjustments do not send requests', () => {
    const { state, requests } = app();
    for (const amount of ['', -1, 'invalid']) {
        state.adjustForm.amount = amount;
        state.submitStockAdjustment();
    }
    assert.equal(requests.length, 0);
});
