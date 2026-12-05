const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { isAwaitingStaticQris, orderChannelMeta } = require('../../resources/js/admin/order-channels.js');

const source = fs.readFileSync(path.join(__dirname, '../../resources/js/admin/dashboard-app.js'), 'utf8')
    .replace(/^import .*order-channels\.js.*$/m, '')
    .replace(/^\s*export\s+function\s+createDashboardApp/m, 'function createDashboardApp');

function app(fetchImpl) {
    const context = vm.createContext({
        isAwaitingStaticQris,
        orderChannelMeta,
        fetch: fetchImpl,
        window: {
            oqariFetch: fetchImpl,
            OQARI_THEME: { primaryOptions: [], primary: '#641d35' },
            INITIAL_DATA: {
                permissions: ['manage-crew'],
                pages: [],
                user: {},
                categories: [],
                shop: {},
                stockUnits: {},
                shiftDefaults: { shiftDate: '2026-11-04', shiftTodayDate: '2026-11-04', shiftTimezone: 'Asia/Makassar' },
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
    const component = context.createDashboardApp();
    Object.assign(component, {
        can: () => true,
        shiftViewMode: 'list',
        shifts: [],
        shiftDate: '2026-11-04',
        addToast() {},
        $refs: { shiftDialog: { close() {}, showModal() {} } },
    });
    return component;
}

test('loads the selected period and employees and clears loading state', async () => {
    const component = app(async url => {
        assert.match(url, /date=2026-11-04/);
        return { ok: true, json: async () => ({ data: [{ id: 1, user_name: 'Kasir', position: 'Pagi' }], employees: [{ id: 1 }], timezone: 'Asia/Makassar' }) };
    });
    await component.fetchShifts();
    assert.equal(component.shifts.length, 1);
    assert.equal(component.shiftEmployees.length, 1);
    assert.equal(component.shiftsLoading, false);
    component.shiftSearch = 'KASIR';
    assert.equal(component.filteredShifts.length, 1);
});

test('shows a load failure instead of an empty schedule', async () => {
    const component = app(async () => ({ ok: false }));
    await component.fetchShifts();
    assert.ok(component.shiftsError);
    assert.equal(component.shiftsLoading, false);
});

test('preserves the form and exposes server validation errors', async () => {
    const component = app(async () => ({ ok: false, json: async () => ({ errors: { start_time: ['Jadwal bertabrakan.'] } }) }));
    let closed = false;
    component.$refs.shiftDialog.close = () => { closed = true; };
    await component.saveShift();
    assert.equal(component.shiftFormError, 'Jadwal bertabrakan.');
    assert.equal(component.shiftSaving, false);
    assert.equal(closed, false);
});

test('successful save selects the saved date and refreshes the list', async () => {
    const component = app(async (_, request) => {
        assert.equal(JSON.parse(request.body).id, 4);
        return { ok: true, json: async () => ({ success: true }) };
    });
    let closed = false;
    let refreshed = false;
    component.newShift = { id: 4, date: '2026-11-12' };
    component.$refs.shiftDialog.close = () => { closed = true; };
    component.fetchShifts = async () => { refreshed = true; };
    await component.saveShift();
    assert.equal(component.shiftDate, '2026-11-12');
    assert.equal(component.shiftSaving, false);
    assert.equal(closed, true);
    assert.equal(refreshed, true);
});
