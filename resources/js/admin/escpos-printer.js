const STORAGE_KEY = 'oqari_pos_printer_settings_v1';
const BLE_CHUNK_SIZE = 100;
const BLE_CHUNK_DELAY_MS = 25;
const USB_CHUNK_SIZE = 256;

const KNOWN_BLE_PRINTER_SERVICES = [
    '000018f0-0000-1000-8000-00805f9b34fb',
    'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
    '49535343-fe7d-4ae5-8fa9-9fafd205e455',
    '0000ffe0-0000-1000-8000-00805f9b34fb',
    '0000ff00-0000-1000-8000-00805f9b34fb',
    'bef8d6c9-9c21-4c9e-b632-bd58c1009f9f',
    '6e400001-b5a3-f393-e0a9-e50e24dcca9e',
];

const DEFAULT_SETTINGS = {
    mode: 'auto', // 'auto' | 'bluetooth' | 'usb' | 'browser'
    paperWidth: '58mm', // '58mm' | '80mm'
    autoPrint: false,
    autoCut: true,
    openDrawer: false,
    deviceName: '',
};

let memorySettings = { ...DEFAULT_SETTINGS };

const connectionState = {
    transport: null, // 'bluetooth' | 'usb' | null
    deviceName: '',
    bleDevice: null,
    bleCharacteristic: null,
    usbDevice: null,
    usbInterfaceNumber: null,
    usbEndpointNumber: null,
};

let manualDisconnect = false;
let reconnectInFlight = null;
const bleDisconnectWired = typeof WeakSet !== 'undefined' ? new WeakSet() : null;

const listeners = new Set();

function notifyListeners() {
    const status = getStatus();
    listeners.forEach((fn) => {
        try {
            fn(status);
        } catch {
            // ignore listener errors
        }
    });
}

export function onStatusChange(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
}

export function loadSettings() {
    try {
        if (typeof localStorage !== 'undefined') {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                memorySettings = { ...DEFAULT_SETTINGS, ...parsed };
            }
        }
    } catch {
        // ignore storage errors
    }
    return { ...memorySettings };
}

export function saveSettings(partial = {}) {
    const next = { ...loadSettings(), ...partial };
    memorySettings = next;
    try {
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
        }
    } catch {
        // ignore storage errors
    }
    notifyListeners();
    return { ...next };
}

export function getStatus() {
    const settings = loadSettings();
    const bleConnected = Boolean(connectionState.bleDevice?.gatt?.connected && connectionState.bleCharacteristic);
    const usbConnected = Boolean(connectionState.usbDevice?.opened && connectionState.usbEndpointNumber !== null);

    let transport = null;
    if (bleConnected) transport = 'bluetooth';
    else if (usbConnected) transport = 'usb';

    return {
        connected: Boolean(transport),
        transport,
        deviceName: transport ? connectionState.deviceName : '',
        bleSupported: typeof navigator !== 'undefined' && Boolean(navigator.bluetooth),
        usbSupported: typeof navigator !== 'undefined' && Boolean(navigator.usb),
        settings,
    };
}

function sanitizeText(str) {
    return String(str ?? '')
        .replace(/[\u2018\u2019]/g, "'")
        .replace(/[\u201C\u201D]/g, '"')
        .replace(/[\u2013\u2014]/g, '-')
        .replace(/\u00A0/g, ' ')
        .replace(/[^\x20-\x7E\n]/g, ' ');
}

function encodeAscii(str) {
    const clean = sanitizeText(str);
    const bytes = new Uint8Array(clean.length);
    for (let i = 0; i < clean.length; i += 1) {
        bytes[i] = clean.charCodeAt(i) & 0x7f;
    }
    return bytes;
}

function concatBytes(parts) {
    const total = parts.reduce((sum, p) => sum + p.length, 0);
    const out = new Uint8Array(total);
    let offset = 0;
    for (const part of parts) {
        out.set(part, offset);
        offset += part.length;
    }
    return out;
}

function formatNumber(amount) {
    const num = Math.round(Number(amount || 0));
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function wrapText(text, maxCols) {
    const clean = sanitizeText(text).trim();
    if (!clean) return [];
    const words = clean.split(/\s+/);
    const lines = [];
    let current = '';
    for (const word of words) {
        if (!current) {
            current = word;
        } else if (current.length + 1 + word.length <= maxCols) {
            current += ' ' + word;
        } else {
            lines.push(current);
            current = word;
        }
    }
    if (current) lines.push(current);
    return lines;
}

function padLine(left, right, cols) {
    const l = sanitizeText(left);
    const r = sanitizeText(right);
    const spaces = cols - l.length - r.length;
    if (spaces >= 1) {
        return l + ' '.repeat(spaces) + r;
    }
    const maxLeft = Math.max(4, cols - r.length - 1);
    return l.slice(0, maxLeft) + ' ' + r;
}

function delay(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

export function buildEscPosBytes(receiptData = {}, options = {}) {
    const settings = { ...loadSettings(), ...options };
    const shop = receiptData.shop || {};
    const receiptSettings = receiptData.receipt_settings || shop.receipt_settings || {};
    const rawFontSize = options.fontSize ?? receiptSettings.font_size ?? 12;
    let fontSize = 'normal';
    if (rawFontSize === 'small' || rawFontSize === 'large' || rawFontSize === 'normal') {
        fontSize = rawFontSize;
    } else {
        const px = Math.min(16, Math.max(9, Math.round(Number(rawFontSize) || 12)));
        fontSize = px <= 10 ? 'small' : (px >= 14 ? 'large' : 'normal');
    }
    const is80mm = settings.paperWidth === '80mm';
    const cols = fontSize === 'small' ? (is80mm ? 64 : 42) : (is80mm ? 48 : 32);
    const type = options.type === 'kitchen' ? 'kitchen' : 'customer';
    const divider = '-'.repeat(cols);

    const ESC = 0x1B;
    const GS = 0x1D;
    const LF = 0x0A;

    const CMD_INIT = new Uint8Array([ESC, 0x40]);
    const CMD_FONT_A = new Uint8Array([ESC, 0x4D, 0x00]);
    const CMD_FONT_B = new Uint8Array([ESC, 0x4D, 0x01]);
    const CMD_ALIGN_LEFT = new Uint8Array([ESC, 0x61, 0x00]);
    const CMD_ALIGN_CENTER = new Uint8Array([ESC, 0x61, 0x01]);
    const CMD_BOLD_ON = new Uint8Array([ESC, 0x45, 0x01]);
    const CMD_BOLD_OFF = new Uint8Array([ESC, 0x45, 0x00]);
    const CMD_SIZE_NORMAL = new Uint8Array([GS, 0x21, 0x00]);
    const CMD_SIZE_TALL = new Uint8Array([GS, 0x21, 0x01]);
    const CMD_SIZE_DOUBLE = new Uint8Array([GS, 0x21, 0x11]);
    const CMD_CUT = new Uint8Array([GS, 0x56, 0x42, 0x00]);
    const CMD_DRAWER = new Uint8Array([ESC, 0x70, 0x00, 0x19, 0xFA]);

    const CMD_BODY_FONT = fontSize === 'small' ? CMD_FONT_B : CMD_FONT_A;
    const CMD_BODY_SIZE = fontSize === 'large' ? CMD_SIZE_TALL : CMD_SIZE_NORMAL;

    const chunks = [CMD_INIT];
    const pushLine = (text = '') => {
        chunks.push(encodeAscii(text), new Uint8Array([LF]));
    };

    const paymentMethod = String(receiptData.payment_method || '').toUpperCase();
    if (settings.openDrawer && type === 'customer' && paymentMethod === 'CASH') {
        chunks.push(CMD_DRAWER);
    }

    const showLogo = receiptSettings.show_logo !== false;
    const showAddress = receiptSettings.show_address !== false;
    const showPhone = receiptSettings.show_phone !== false;

    chunks.push(CMD_ALIGN_CENTER, CMD_BODY_FONT);
    if (type === 'customer' && showLogo && options.logoBitmapBytes instanceof Uint8Array && options.logoBitmapBytes.length > 0) {
        chunks.push(options.logoBitmapBytes, new Uint8Array([LF]));
    }

    const titleSizeCmd = fontSize === 'large' ? CMD_SIZE_DOUBLE : CMD_SIZE_TALL;
    const titleCols = fontSize === 'large' ? Math.max(16, Math.floor(cols / 2)) : cols;
    chunks.push(CMD_BOLD_ON, titleSizeCmd);
    if (type === 'kitchen') {
        pushLine('TIKET DAPUR');
    } else {
        for (const line of wrapText((shop.name || 'OQARI POS').toUpperCase(), titleCols)) {
            pushLine(line);
        }
    }
    chunks.push(CMD_BODY_SIZE, CMD_BOLD_OFF);

    if (type === 'customer') {
        if (shop.slogan) {
            for (const line of wrapText(shop.slogan, cols)) pushLine(line);
        }
        if (showAddress && shop.address) {
            for (const line of wrapText(shop.address, cols)) pushLine(line);
        }
        if (showPhone && shop.phone) {
            pushLine('Telp/WA: ' + shop.phone);
        }
        if (shop.receipt_header) {
            for (const headerLine of String(shop.receipt_header).split(/\r?\n/)) {
                if (headerLine.trim()) {
                    for (const line of wrapText(headerLine, cols)) pushLine(line);
                }
            }
        }
    }

    chunks.push(CMD_ALIGN_LEFT);
    pushLine(divider);

    const orderNo = receiptData.order_number || receiptData.local_receipt_no || (receiptData.order_id ? '#' + receiptData.order_id : '-');
    if (cols >= 48 && receiptData.created_at) {
        pushLine(padLine('No: ' + orderNo, receiptData.created_at, cols));
    } else {
        pushLine('No   : ' + orderNo);
        if (receiptData.created_at) {
            pushLine('Tgl  : ' + receiptData.created_at);
        }
    }
    if (receiptData.merchant_label) {
        const mLine = receiptData.merchant_order_code
            ? `${receiptData.merchant_label} (${receiptData.merchant_order_code})`
            : receiptData.merchant_label;
        for (const line of wrapText(mLine, cols)) pushLine(line);
    }
    if (cols >= 48 && receiptData.customer_name && receiptData.cashier_name) {
        pushLine(padLine('Plg: ' + receiptData.customer_name, 'Kasir: ' + receiptData.cashier_name, cols));
    } else {
        if (receiptData.customer_name) {
            pushLine('Plg  : ' + receiptData.customer_name);
        }
        if (receiptData.cashier_name) {
            pushLine('Kasir: ' + receiptData.cashier_name);
        }
    }

    const fulfillment = String(receiptData.fulfillment_type || 'DINE_IN').toUpperCase();
    const fulfillmentLabel = fulfillment === 'TAKEAWAY'
        ? 'Takeaway (Bungkus)'
        : (fulfillment === 'DELIVERY' ? 'Delivery' : 'Dine-in');
    if (receiptData.table_name && fulfillment === 'DINE_IN') {
        pushLine(padLine('Tipe : ' + fulfillmentLabel, 'Meja: ' + receiptData.table_name, cols));
    } else {
        pushLine('Tipe : ' + fulfillmentLabel);
    }
    pushLine(divider);

    const items = Array.isArray(receiptData.items) ? receiptData.items : [];
    for (const item of items) {
        const qty = Number(item.qty ?? item.quantity ?? 1);
        const name = item.name || item.product_name || 'Item';
        const lineSubtotal = Number(item.subtotal ?? (Number(item.unit_price ?? item.price ?? 0) * qty));

        chunks.push(CMD_BOLD_ON);
        if (type === 'kitchen') {
            for (const l of wrapText(`${qty}x ${name}`, cols)) pushLine(l);
        } else {
            const left = `${qty}x ${name}`;
            const right = formatNumber(lineSubtotal);
            if (left.length + 1 + right.length <= cols) {
                pushLine(padLine(left, right, cols));
            } else {
                const wrapped = wrapText(left, cols);
                wrapped.forEach((l, idx) => {
                    if (idx === wrapped.length - 1) {
                        pushLine(padLine(l, right, cols));
                    } else {
                        pushLine(l);
                    }
                });
            }
        }
        chunks.push(CMD_BOLD_OFF);

        if (item.variant_name || item.variant) {
            for (const l of wrapText('  Var: ' + (item.variant_name || item.variant), cols)) pushLine(l);
        }
        const modifiers = Array.isArray(item.modifiers) ? item.modifiers : [];
        if (modifiers.length > 0) {
            const modText = modifiers.map((m) => (typeof m === 'string' ? m : m?.name)).filter(Boolean).join(', ');
            if (modText) {
                for (const l of wrapText('  + ' + modText, cols)) pushLine(l);
            }
        }
        if (item.notes) {
            for (const l of wrapText('  * ' + item.notes, cols)) pushLine(l);
        }
    }

    pushLine(divider);

    if (type === 'customer') {
        const subtotal = Number(receiptData.subtotal ?? receiptData.grand_total ?? 0);
        const discount = Number(receiptData.discount ?? receiptData.discount_amount ?? 0);
        const tax = Number(receiptData.tax ?? receiptData.tax_amount ?? 0);
        const service = Number(receiptData.service_charge ?? receiptData.service_charge_amount ?? 0);
        const grandTotal = Number(receiptData.grand_total ?? subtotal);
        const amountPaid = Number(receiptData.amount_paid ?? grandTotal);
        const change = Number(receiptData.change_amount ?? receiptData.change ?? Math.max(0, amountPaid - grandTotal));

        pushLine(padLine('Subtotal', formatNumber(subtotal), cols));
        if (discount > 0) {
            const discLabel = receiptData.discount_reason ? `Diskon (${receiptData.discount_reason})` : 'Diskon';
            pushLine(padLine(discLabel.slice(0, Math.max(10, cols - 12)), '-' + formatNumber(discount), cols));
        }
        if (service > 0) pushLine(padLine('Biaya Layanan', formatNumber(service), cols));
        if (tax > 0) pushLine(padLine('Pajak Resto', formatNumber(tax), cols));

        chunks.push(CMD_BOLD_ON);
        pushLine(padLine('TOTAL', 'Rp ' + formatNumber(grandTotal), cols));
        chunks.push(CMD_BOLD_OFF);

        pushLine(divider);
        const orderStatus = String(receiptData.order_status || '').toUpperCase();
        const payStatus = String(receiptData.payment_status || '').toUpperCase();
        if (payStatus === 'UNPAID' || orderStatus === 'HOLD') {
            chunks.push(CMD_ALIGN_CENTER, CMD_BOLD_ON);
            pushLine('*** TAGIHAN SEMENTARA ***');
            chunks.push(CMD_BOLD_OFF);
            pushLine('Belum Lunas - Bayar di Kasir');
            chunks.push(CMD_ALIGN_LEFT);
        } else {
            const payLabel = receiptData.merchant_label && paymentMethod === 'OTHER'
                ? 'Dibayar di aplikasi'
                : (paymentMethod || 'TUNAI');
            pushLine(padLine('Metode Bayar', payLabel, cols));
            if (amountPaid > 0) {
                pushLine(padLine('Bayar', 'Rp ' + formatNumber(amountPaid), cols));
            }
            if (change > 0) {
                chunks.push(CMD_BOLD_ON);
                pushLine(padLine('Kembali', 'Rp ' + formatNumber(change), cols));
                chunks.push(CMD_BOLD_OFF);
            }
        }

        pushLine(divider);

        if (receiptSettings.show_wifi && (receiptSettings.wifi_ssid || receiptSettings.wifi_password)) {
            chunks.push(CMD_ALIGN_CENTER, CMD_BOLD_ON);
            pushLine('WIFI CAFE');
            chunks.push(CMD_BOLD_OFF);
            if (receiptSettings.wifi_ssid) {
                for (const l of wrapText('SSID: ' + receiptSettings.wifi_ssid, cols)) pushLine(l);
            }
            if (receiptSettings.wifi_password) {
                for (const l of wrapText('Password: ' + receiptSettings.wifi_password, cols)) pushLine(l);
            }
            chunks.push(CMD_ALIGN_LEFT);
            pushLine(divider);
        }

        chunks.push(CMD_ALIGN_CENTER);
        const footer = shop.receipt_footer || 'Terima Kasih Telah Berkunjung!\nSilakan Datang Kembali';
        for (const fLine of String(footer).split(/\r?\n/)) {
            if (fLine.trim()) {
                for (const l of wrapText(fLine, cols)) pushLine(l);
            }
        }
        if (receiptSettings.show_social !== false && shop.instagram_link) {
            for (const l of wrapText('IG: ' + shop.instagram_link, cols)) pushLine(l);
        }
        pushLine('Powered by OQARI POS');
    } else {
        chunks.push(CMD_ALIGN_CENTER);
        pushLine('--- SEGERA PROSES ---');
    }

    chunks.push(CMD_SIZE_NORMAL, CMD_FONT_A, new Uint8Array([LF, LF, LF]));
    if (settings.autoCut) {
        chunks.push(CMD_CUT);
    }

    return concatBytes(chunks);
}

async function findWritableBleCharacteristic(server) {
    const services = await server.getPrimaryServices();
    for (const service of services) {
        const chars = await service.getCharacteristics();
        for (const ch of chars) {
            if (ch.properties?.writeWithoutResponse || ch.properties?.write) {
                return ch;
            }
        }
    }
    return null;
}

async function waitForBleAdvertisement(device, timeoutMs = 4000) {
    if (typeof device?.watchAdvertisements !== 'function') {
        return false;
    }
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    try {
        return await new Promise((resolve) => {
            let settled = false;
            const cleanup = (result) => {
                if (settled) return;
                settled = true;
                clearTimeout(timer);
                try {
                    device.removeEventListener?.('advertisementreceived', onAdv);
                } catch {}
                try {
                    controller?.abort();
                } catch {}
                resolve(result);
            };
            const onAdv = () => cleanup(true);
            const timer = setTimeout(() => cleanup(false), timeoutMs);
            device.addEventListener?.('advertisementreceived', onAdv, { once: true });
            Promise.resolve(device.watchAdvertisements(controller ? { signal: controller.signal } : undefined))
                .catch(() => cleanup(false));
        });
    } catch {
        return false;
    }
}

async function connectBleDevice(device, { useWatchFallback = false } = {}) {
    let server;
    try {
        server = await device.gatt.connect();
    } catch (err) {
        if (!useWatchFallback) {
            throw err;
        }
        await waitForBleAdvertisement(device, 4000);
        server = await device.gatt.connect();
    }

    const characteristic = await findWritableBleCharacteristic(server);
    if (!characteristic) {
        try {
            device.gatt.disconnect();
        } catch {}
        throw new Error('Printer terhubung tetapi tidak memiliki layanan cetak BLE GATT (kemungkinan Bluetooth Classic SPP). Silakan gunakan koneksi USB OTG (WebUSB) atau Browser Print.');
    }

    manualDisconnect = false;
    connectionState.bleDevice = device;
    connectionState.bleCharacteristic = characteristic;
    connectionState.transport = 'bluetooth';
    connectionState.deviceName = device.name || 'Bluetooth Printer';

    if (!bleDisconnectWired || !bleDisconnectWired.has(device)) {
        bleDisconnectWired?.add(device);
        device.addEventListener('gattserverdisconnected', () => {
            connectionState.bleCharacteristic = null;
            if (connectionState.transport === 'bluetooth') {
                connectionState.transport = null;
            }
            notifyListeners();
            if (!manualDisconnect && loadSettings().mode !== 'browser') {
                setTimeout(() => {
                    if (!manualDisconnect && !getStatus().connected) {
                        reconnectKnownPrinter().catch(() => {});
                    }
                }, 1500);
            }
        });
    }

    saveSettings({ deviceName: connectionState.deviceName, preferredTransport: 'bluetooth' });
    notifyListeners();
    return getStatus();
}

export async function connectBluetooth() {
    if (typeof navigator === 'undefined' || !navigator.bluetooth) {
        throw new Error('Browser ini tidak mendukung Web Bluetooth. Gunakan Google Chrome di Android/Desktop atau sambungkan via kabel USB OTG.');
    }

    let device;
    try {
        device = await navigator.bluetooth.requestDevice({
            acceptAllDevices: true,
            optionalServices: KNOWN_BLE_PRINTER_SERVICES,
        });
    } catch (err) {
        if (err?.name === 'NotFoundError') {
            throw new Error('Printer tidak dipilih atau tidak ditemukan di mode Bluetooth BLE. Jika printer Blueprint Anda hanya mendukung Bluetooth Classic (SPP), gunakan mode Kabel USB OTG (WebUSB) atau Browser Print.');
        }
        throw err;
    }

    return await connectBleDevice(device, { useWatchFallback: false });
}

async function openUsbDevice(device) {
    if (!device.opened) {
        await device.open();
    }
    if (device.configuration === null) {
        await device.selectConfiguration(1);
    }

    let claimedInterface = null;
    let outEndpoint = null;
    for (const iface of device.configuration.interfaces) {
        const alt = iface.alternate;
        const ep = alt.endpoints.find((e) => e.direction === 'out' && e.type === 'bulk')
            || alt.endpoints.find((e) => e.direction === 'out');
        if (ep) {
            await device.claimInterface(iface.interfaceNumber);
            claimedInterface = iface.interfaceNumber;
            outEndpoint = ep.endpointNumber;
            break;
        }
    }

    if (claimedInterface === null || outEndpoint === null) {
        try {
            await device.close();
        } catch {}
        throw new Error('Endpoint cetak USB tidak ditemukan pada perangkat ini.');
    }

    manualDisconnect = false;
    connectionState.usbDevice = device;
    connectionState.usbInterfaceNumber = claimedInterface;
    connectionState.usbEndpointNumber = outEndpoint;
    connectionState.transport = 'usb';
    connectionState.deviceName = device.productName || 'USB Thermal Printer';

    saveSettings({ deviceName: connectionState.deviceName, preferredTransport: 'usb' });
    notifyListeners();
    return getStatus();
}

export async function connectUsb() {
    if (typeof navigator === 'undefined' || !navigator.usb) {
        throw new Error('Browser ini tidak mendukung WebUSB. Pastikan menggunakan Chrome Android/Desktop lewat HTTPS.');
    }

    let device;
    try {
        device = await navigator.usb.requestDevice({ filters: [{ classCode: 7 }] });
    } catch (err) {
        if (err?.name === 'NotFoundError') {
            device = await navigator.usb.requestDevice({ filters: [] });
        } else {
            throw err;
        }
    }

    return await openUsbDevice(device);
}

export async function reconnectKnownPrinter() {
    const current = getStatus();
    if (current.connected) {
        return current;
    }
    if (manualDisconnect) {
        return current;
    }

    const settings = loadSettings();
    if (settings.mode === 'browser') {
        return current;
    }

    if (reconnectInFlight) {
        return await reconnectInFlight;
    }

    reconnectInFlight = (async () => {
        // 1. Try WebUSB previously-authorized devices (works silently across tabs/reloads)
        if (typeof navigator !== 'undefined' && navigator.usb?.getDevices && settings.preferredTransport !== 'bluetooth') {
            try {
                const devices = await navigator.usb.getDevices();
                const preferred = devices.find((d) => settings.deviceName && d.productName === settings.deviceName) || devices[0];
                if (preferred) {
                    return await openUsbDevice(preferred);
                }
            } catch {
                // ignore silent reconnect failure
            }
        }

        // 2. Try already-cached bleDevice in this tab first, then navigator.bluetooth.getDevices()
        if (connectionState.bleDevice?.gatt) {
            try {
                return await connectBleDevice(connectionState.bleDevice, { useWatchFallback: true });
            } catch {
                // fall through to getDevices
            }
        }

        if (typeof navigator !== 'undefined' && typeof navigator.bluetooth?.getDevices === 'function') {
            try {
                const bleDevices = await navigator.bluetooth.getDevices();
                const preferredBle = bleDevices.find((d) => settings.deviceName && d.name === settings.deviceName) || bleDevices[0];
                if (preferredBle?.gatt) {
                    return await connectBleDevice(preferredBle, { useWatchFallback: true });
                }
            } catch {
                // ignore silent reconnect failure
            }
        }

        // 3. Fallback to USB even if preferredTransport was bluetooth, if a USB printer is plugged in
        if (typeof navigator !== 'undefined' && navigator.usb?.getDevices && settings.preferredTransport === 'bluetooth') {
            try {
                const devices = await navigator.usb.getDevices();
                if (devices[0]) {
                    return await openUsbDevice(devices[0]);
                }
            } catch {
                // ignore
            }
        }

        return getStatus();
    })();

    try {
        return await reconnectInFlight;
    } finally {
        reconnectInFlight = null;
    }
}

export async function disconnect() {
    manualDisconnect = true;
    try {
        if (connectionState.bleDevice?.gatt?.connected) {
            connectionState.bleDevice.gatt.disconnect();
        }
    } catch {}
    try {
        if (connectionState.usbDevice?.opened) {
            await connectionState.usbDevice.close();
        }
    } catch {}

    connectionState.transport = null;
    connectionState.deviceName = '';
    connectionState.bleDevice = null;
    connectionState.bleCharacteristic = null;
    connectionState.usbDevice = null;
    connectionState.usbInterfaceNumber = null;
    connectionState.usbEndpointNumber = null;
    notifyListeners();
    return getStatus();
}

if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && !manualDisconnect && !getStatus().connected && loadSettings().deviceName) {
            reconnectKnownPrinter().catch(() => {});
        }
    });
}

async function writeBleBytes(bytes) {
    if (connectionState.bleDevice && !connectionState.bleDevice.gatt.connected) {
        const server = await connectionState.bleDevice.gatt.connect();
        connectionState.bleCharacteristic = await findWritableBleCharacteristic(server);
    }
    const ch = connectionState.bleCharacteristic;
    if (!ch) {
        throw new Error('Koneksi printer Bluetooth terputus. Silakan hubungkan ulang.');
    }

    for (let offset = 0; offset < bytes.length; offset += BLE_CHUNK_SIZE) {
        const chunk = bytes.slice(offset, offset + BLE_CHUNK_SIZE);
        if (ch.properties?.writeWithoutResponse && typeof ch.writeValueWithoutResponse === 'function') {
            await ch.writeValueWithoutResponse(chunk);
        } else {
            await ch.writeValueWithResponse(chunk);
        }
        await delay(BLE_CHUNK_DELAY_MS);
    }
}

async function writeUsbBytes(bytes) {
    const dev = connectionState.usbDevice;
    const ep = connectionState.usbEndpointNumber;
    if (!dev?.opened || ep === null) {
        throw new Error('Koneksi printer USB terputus.');
    }
    for (let offset = 0; offset < bytes.length; offset += USB_CHUNK_SIZE) {
        const chunk = bytes.slice(offset, offset + USB_CHUNK_SIZE);
        await dev.transferOut(ep, chunk);
    }
}

export async function printRaw(bytes) {
    const status = getStatus();
    if (status.transport === 'bluetooth') {
        await writeBleBytes(bytes);
        return { method: 'bluetooth' };
    }
    if (status.transport === 'usb') {
        await writeUsbBytes(bytes);
        return { method: 'usb' };
    }
    throw new Error('Printer thermal belum terhubung.');
}

const logoBitmapCache = new Map();

export async function prepareLogoBitmap(logoUrl, paperWidth = '58mm') {
    if (!logoUrl || typeof document === 'undefined' || typeof Image === 'undefined') {
        return null;
    }

    const maxWidthPx = paperWidth === '80mm' ? 224 : 160; // multiple of 8
    const cacheKey = `${logoUrl}|${maxWidthPx}`;
    if (logoBitmapCache.has(cacheKey)) {
        return logoBitmapCache.get(cacheKey);
    }

    try {
        const img = await new Promise((resolve, reject) => {
            const el = new Image();
            el.crossOrigin = 'anonymous';
            el.onload = () => resolve(el);
            el.onerror = () => reject(new Error('Logo load failed'));
            el.src = logoUrl;
        });

        const srcW = img.naturalWidth || img.width;
        const srcH = img.naturalHeight || img.height;
        if (!srcW || !srcH) return null;

        const maxHeightPx = 120;
        const scale = Math.min(maxWidthPx / srcW, maxHeightPx / srcH, 1);
        const rawW = Math.max(8, Math.round(srcW * scale));
        const widthPx = Math.max(8, Math.ceil(rawW / 8) * 8);
        const heightPx = Math.max(8, Math.round(srcH * scale));

        const canvas = document.createElement('canvas');
        canvas.width = widthPx;
        canvas.height = heightPx;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        if (!ctx) return null;

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, widthPx, heightPx);
        const drawX = Math.floor((widthPx - rawW) / 2);
        ctx.drawImage(img, drawX, 0, rawW, heightPx);

        const imgData = ctx.getImageData(0, 0, widthPx, heightPx).data;
        const widthBytes = widthPx / 8;
        const raster = new Uint8Array(8 + widthBytes * heightPx);
        // GS v 0 m xL xH yL yH
        raster[0] = 0x1D;
        raster[1] = 0x76;
        raster[2] = 0x30;
        raster[3] = 0x00;
        raster[4] = widthBytes & 0xff;
        raster[5] = (widthBytes >> 8) & 0xff;
        raster[6] = heightPx & 0xff;
        raster[7] = (heightPx >> 8) & 0xff;

        let offset = 8;
        for (let y = 0; y < heightPx; y += 1) {
            for (let xb = 0; xb < widthBytes; xb += 1) {
                let byte = 0;
                for (let bit = 0; bit < 8; bit += 1) {
                    const x = xb * 8 + bit;
                    const idx = (y * widthPx + x) * 4;
                    const r = imgData[idx];
                    const g = imgData[idx + 1];
                    const b = imgData[idx + 2];
                    const a = imgData[idx + 3];
                    const lum = 0.299 * r + 0.587 * g + 0.114 * b;
                    if (a > 128 && lum < 165) {
                        byte |= (0x80 >> bit);
                    }
                }
                raster[offset++] = byte;
            }
        }

        logoBitmapCache.set(cacheKey, raster);
        return raster;
    } catch {
        return null;
    }
}

export async function printReceipt(receiptData, options = {}) {
    const settings = loadSettings();
    const status = getStatus();

    if (settings.mode !== 'browser' && status.connected) {
        const type = options.type || 'customer';
        const shop = receiptData?.shop || {};
        const receiptSettings = receiptData?.receipt_settings || shop.receipt_settings || {};
        let logoBitmapBytes = options.logoBitmapBytes || null;
        if (!logoBitmapBytes && type === 'customer' && receiptSettings.show_logo !== false && shop.logo_url) {
            logoBitmapBytes = await prepareLogoBitmap(shop.logo_url, settings.paperWidth);
        }
        const bytes = buildEscPosBytes(receiptData, { ...settings, ...options, logoBitmapBytes });
        return await printRaw(bytes);
    }

    if (typeof options.onFallback === 'function') {
        options.onFallback(settings.paperWidth);
        return { method: 'browser' };
    }

    throw new Error('Printer Bluetooth/USB belum terhubung.');
}

export async function testPrint(shopInfo = {}) {
    const settings = loadSettings();
    const receiptSettings = shopInfo.receipt_settings || {};
    let logoBitmapBytes = null;
    if (receiptSettings.show_logo !== false && shopInfo.logo_url) {
        logoBitmapBytes = await prepareLogoBitmap(shopInfo.logo_url, settings.paperWidth);
    }

    const sample = {
        order_number: 'TEST-0001',
        created_at: new Date().toLocaleString('id-ID'),
        cashier_name: 'Kasir POS',
        customer_name: 'Test Print',
        fulfillment_type: 'TAKEAWAY',
        payment_method: 'CASH',
        subtotal: 25000,
        grand_total: 25000,
        amount_paid: 50000,
        change_amount: 25000,
        shop: {
            name: shopInfo.name || 'OQARI POS',
            slogan: shopInfo.slogan || '',
            address: shopInfo.address || '',
            phone: shopInfo.phone || '',
            instagram_link: shopInfo.instagram_link || '',
            logo_url: shopInfo.logo_url || '',
            receipt_header: shopInfo.receipt_header || '',
            receipt_footer: shopInfo.receipt_footer || 'Koneksi Direct Thermal Printer Berhasil!',
        },
        receipt_settings: receiptSettings,
        items: [
            { name: 'Menu Uji Cetak', qty: 1, subtotal: 25000, notes: 'Tanpa dialog Print Spooler' },
        ],
    };

    const bytes = buildEscPosBytes(sample, { type: 'customer', logoBitmapBytes });
    return await printRaw(bytes);
}

if (typeof window !== 'undefined') {
    window.oqariEscPosPrinter = {
        loadSettings,
        saveSettings,
        getStatus,
        onStatusChange,
        buildEscPosBytes,
        connectBluetooth,
        connectUsb,
        reconnectKnownPrinter,
        disconnect,
        printRaw,
        printReceipt,
        testPrint,
    };
}
