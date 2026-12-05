const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { isAwaitingStaticQris, orderChannelMeta } = require('../../resources/js/admin/order-channels.js');

const source = fs.readFileSync(path.join(__dirname, '../../resources/js/admin/dashboard-app.js'), 'utf8')
    .replace(/^import .*order-channels\.js.*$/m, '')
    .replace(/^\s*export\s+function\s+createDashboardApp/m, 'function createDashboardApp');

function dashboard(permissions) {
    let factory;
    const context = {
        isAwaitingStaticQris,
        orderChannelMeta,
        window: {
            OQARI_THEME: { primaryOptions: [], primary: '#641d35' },
            INITIAL_DATA: {
                permissions,
                pages: permissions.includes('manage-inventory') ? [{ id: 'inventory', name: 'Bahan & Stok', url: '/admin/inventory' }] : [],
                user: {},
                categories: [],
                shop: {},
                stockUnits: {},
                shiftDefaults: {},
                routes: {},
            },
            location: { search: '' },
            innerWidth: 1200,
        },
        document: {
            addEventListener: (event, callback) => callback(),
            querySelector: () => null,
        },
        Alpine: { data: (name, callback) => { factory = callback; } },
        localStorage: { getItem: () => null },
        URLSearchParams,
    };
    vm.runInNewContext(source, context);
    return factory();
}

test('inventory-only user sees inventory navigation without other modules', () => {
    const app = dashboard(['manage-inventory']);
    assert.deepEqual(Array.from(app.tabs, tab => tab.id), ['inventory']);
    assert.equal(app.can('manage-users'), false);
});

test('active orders can be filtered by merchant and searched by merchant reference', () => {
    const app = dashboard(['view-orders']);
    app.orders = [
        { id: 1, order_channel: 'GOJEK', merchant_order_code: 'GF-8812', fulfillment_type: 'DELIVERY' },
        { id: 2, order_channel: 'SHOPEE', merchant_order_code: 'SF-1122', fulfillment_type: 'DELIVERY' },
        { id: 3, order_channel: 'DELIVERY', fulfillment_type: 'DELIVERY' },
    ];
    app.orderFulfillmentFilter = 'DELIVERY';
    assert.equal(app.filteredOrders.length, 3);
    app.orderFulfillmentFilter = 'GOJEK';
    assert.equal(app.filteredOrders[0].id, 1);
    assert.equal(app.filteredOrders.length, 1);
    app.orderFulfillmentFilter = 'all';
    app.searchQuery = 'sf-1122';
    assert.equal(app.filteredOrders[0].id, 2);
    assert.equal(app.filteredOrders.length, 1);
});

test('restricted dashboard skips calls to forbidden APIs', async () => {
    const app = dashboard(['manage-inventory']);
    await app.loadMenu();
    await app.initAnalytics();
    await app.fetchLiveOrders();
    await app.fetchShifts();
    await app.fetchLogs();
    assert.equal(app.isLoadingMenus, false);
    assert.equal(app.isLoadingAnalytics, false);
});
