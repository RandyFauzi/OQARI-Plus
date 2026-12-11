const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const vm = require('node:vm');

const source = readFileSync(join(__dirname, '../../resources/js/admin/escpos-printer.js'), 'utf8')
    .replace(/^export\s+/gm, '');

function createPrinter(storage = {}) {
    const mockLocalStorage = {
        getItem: (k) => (k in storage ? storage[k] : null),
        setItem: (k, v) => { storage[k] = String(v); },
    };
    const context = vm.createContext({
        window: {},
        localStorage: mockLocalStorage,
        Uint8Array,
        Array,
        Object,
        Number,
        String,
        JSON,
        Set,
        Promise,
        setTimeout,
        Date,
        Math,
        Error,
    });
    vm.runInContext(source, context);
    return context.window.oqariEscPosPrinter;
}

test('buildEscPosBytes generates 58mm ESC/POS bytes with cash drawer and auto-cut for CASH', () => {
    const printer = createPrinter();
    const bytes = printer.buildEscPosBytes({
        order_number: 'OQR-0013',
        created_at: '11/12/2026 10:20',
        cashier_name: 'Kasir Demo',
        customer_name: 'Walk-in',
        fulfillment_type: 'TAKEAWAY',
        payment_method: 'CASH',
        subtotal: 32000,
        grand_total: 32000,
        amount_paid: 50000,
        change_amount: 18000,
        shop: { name: 'BURGERKAT DEMO', receipt_footer: 'Terima kasih!' },
        items: [
            { name: 'Sultan', qty: 1, subtotal: 32000, modifiers: [{ name: 'Keju Saos' }], notes: 'Pedas' },
        ],
    }, { paperWidth: '58mm', autoCut: true, openDrawer: true, type: 'customer' });

    assert.equal(bytes[0], 0x1B);
    assert.equal(bytes[1], 0x40); // ESC @
    // Cash drawer kick ESC p 0 25 250
    assert.equal(bytes[2], 0x1B);
    assert.equal(bytes[3], 0x70);
    // Auto-cut GS V 66 0 at end
    assert.equal(bytes[bytes.length - 4], 0x1D);
    assert.equal(bytes[bytes.length - 3], 0x56);

    const ascii = Buffer.from(bytes).toString('latin1');
    assert.equal(ascii.includes('BURGERKAT DEMO'), true);
    assert.equal(ascii.includes('1x Sultan'), true);
    assert.equal(ascii.includes('32.000'), true);
    assert.equal(ascii.includes('Keju Saos'), true);
    assert.equal(ascii.includes('Pedas'), true);
    assert.equal(ascii.includes('Kembali'), true);
    assert.equal(ascii.includes('18.000'), true);
});

test('buildEscPosBytes omits cash drawer for QRIS and omits prices on kitchen ticket', () => {
    const printer = createPrinter();
    const bytes = printer.buildEscPosBytes({
        order_number: 'OQR-0014',
        payment_method: 'QRIS',
        grand_total: 25000,
        items: [{ name: 'Latte', qty: 2, subtotal: 50000, notes: 'Less ice' }],
    }, { paperWidth: '80mm', autoCut: false, openDrawer: true, type: 'kitchen' });

    // No cash drawer kick (0x1B 0x70) right after ESC @
    assert.notEqual(bytes[3], 0x70);
    const ascii = Buffer.from(bytes).toString('latin1');
    assert.equal(ascii.includes('TIKET DAPUR'), true);
    assert.equal(ascii.includes('2x Latte'), true);
    assert.equal(ascii.includes('Less ice'), true);
    assert.equal(ascii.includes('50.000'), false);
    assert.equal(ascii.includes('-'.repeat(48)), true);
});

test('saveSettings persists to localStorage and printReceipt invokes fallback when disconnected', async () => {
    const storage = {};
    const printer = createPrinter(storage);
    printer.saveSettings({ paperWidth: '80mm', autoPrint: true, openDrawer: true });

    const loaded = printer.loadSettings();
    assert.equal(loaded.paperWidth, '80mm');
    assert.equal(loaded.autoPrint, true);
    assert.equal(loaded.openDrawer, true);

    let fallbackWidth = null;
    const res = await printer.printReceipt({ items: [] }, {
        onFallback: (w) => { fallbackWidth = w; },
    });
    assert.equal(res.method, 'browser');
    assert.equal(fallbackWidth, '80mm');
});

test('buildEscPosBytes applies Font B for small and tall GS ! for large font_size', () => {
    const printer = createPrinter();
    const smallBytes = printer.buildEscPosBytes({
        shop: { name: 'TEST' },
        receipt_settings: { font_size: 'small' },
        items: [{ name: 'Kopi', qty: 1, subtotal: 10000 }],
    }, { paperWidth: '58mm', type: 'customer' });

    const smallBuf = Buffer.from(smallBytes);
    assert.equal(smallBuf.includes(Buffer.from([0x1B, 0x4D, 0x01])), true); // ESC M 1 (Font B)
    assert.equal(smallBuf.toString('latin1').includes('-'.repeat(42)), true);

    const largeBytes = printer.buildEscPosBytes({
        shop: { name: 'TEST' },
        receipt_settings: { font_size: 'large' },
        items: [{ name: 'Kopi', qty: 1, subtotal: 10000 }],
    }, { paperWidth: '58mm', type: 'customer' });

    const largeBuf = Buffer.from(largeBytes);
    assert.equal(largeBuf.includes(Buffer.from([0x1D, 0x21, 0x11])), true); // GS ! 0x11 double size title
    assert.equal(largeBuf.includes(Buffer.from([0x1D, 0x21, 0x01])), true); // GS ! 0x01 tall body
});
