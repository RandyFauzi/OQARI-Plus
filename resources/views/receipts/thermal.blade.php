<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Struk Pembayaran — {{ $receiptData->orderNumber }}</title>
@php
    $width = $paperWidth ?? ($shop->receipt_settings['paper_width'] ?? '58mm');
    $is80mm = ($width === '80mm');
    $receiptSettings = $shop->receipt_settings ?? [];
    $rawFontSize = $receiptSettings['font_size'] ?? 12;
    $fontSizePx = match ($rawFontSize) {
        'small' => 10,
        'normal', '', null => 12,
        'large' => 14,
        default => max(9, min(16, (int) $rawFontSize)),
    };
    $thermalFontSize = ($is80mm ? min(16, $fontSizePx + 1) : $fontSizePx).'px';
    $showLogo = $receiptSettings['show_logo'] ?? true;
    $showAddress = $receiptSettings['show_address'] ?? true;
    $showPhone = $receiptSettings['show_phone'] ?? true;
    $showSocial = $receiptSettings['show_social'] ?? true;
    $showWifi = !empty($receiptSettings['show_wifi']);
    $wifiSsid = $receiptSettings['wifi_ssid'] ?? '';
    $wifiPassword = $receiptSettings['wifi_password'] ?? '';
    $showQr = !empty($receiptSettings['show_qr']);
    $qrType = $receiptSettings['qr_type'] ?? 'menu';
    $customHeader = $receiptSettings['header_text'] ?? ($receiptData->shop['receipt_header'] ?? ($shop->receipt_header ?? null));
    $customFooter = $receiptSettings['footer_text'] ?? ($receiptData->shop['receipt_footer'] ?? ($shop->receipt_footer ?? null));
@endphp
<style>
@page { 
    margin: 0; 
    size: {{ $is80mm ? '80mm' : '58mm' }} auto; 
}
* {
    box-sizing: border-box;
}
body { 
    background-color: #f3f4f6; 
    margin: 0;
    padding: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    font-family: 'Courier New', Courier, monospace;
}
.action-bar {
    width: {{ $is80mm ? '80mm' : '58mm' }};
    max-width: 100%;
    margin-bottom: 12px;
    display: flex;
    gap: 8px;
}
.action-btn {
    flex: 1;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
    border: none;
    text-align: center;
    text-decoration: none;
}
.btn-print {
    background-color: #df5826;
    color: #fff;
}
.btn-close {
    background-color: #e5e7eb;
    color: #374151;
}
.btn-back {
    background-color: #1f2937;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.btn-back:hover {
    background-color: #111827;
}
.receipt {
    background-color: #fff;
    width: {{ $is80mm ? '80mm' : '58mm' }};
    max-width: 100%;
    padding: 4mm;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    font-size: {{ $thermalFontSize }}; 
    color: #000; 
    line-height: 1.25; 
}
h1, h2, h3, h4, p { margin: 0; padding: 0; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.font-bold { font-weight: bold; }
.divider { border-top: 1px dashed #000; margin: 6px 0; }
.double-divider { border-top: 2px dashed #000; margin: 8px 0; }
.flex-between { display: flex; justify-content: space-between; }
.mb-1 { margin-bottom: 3px; }
.mb-2 { margin-bottom: 6px; }
.mt-1 { margin-top: 3px; }
.mt-2 { margin-top: 6px; }

.items { width: 100%; border-collapse: collapse; }
.items td { padding: 3px 0; vertical-align: top; }
.items .qty { width: 14%; font-weight: bold; }
.items .name { width: 56%; }
.items .price { width: 30%; text-align: right; }

.wifi-box {
    border: 1px dashed #000;
    padding: 4px 6px;
    margin: 6px 0;
    text-align: center;
    font-size: 10.5px;
}

@media print { 
    @page { 
        margin: 0; 
        size: {{ $is80mm ? '80mm' : '58mm' }} auto; 
    }
    body { 
        background-color: #fff; 
        padding: 0; 
        display: block; 
    }
    .action-bar { display: none !important; }
    .receipt {
        width: 100%;
        max-width: {{ $is80mm ? '80mm' : '58mm' }};
        padding: 2mm 3mm;
        box-shadow: none;
        margin: 0;
    }
}
</style>
<x-shop-favicon :shop="$shop ?? null" />
<script>
    function handleExit() {
        try {
            window.close();
        } catch (e) {}

        setTimeout(function() {
            if (!window.closed) {
                const returnUrl = @json(request()->query('return_url') ?: request()->header('referer') ?: url('/admin/dashboard'));
                if (window.history.length > 1) {
                    window.history.back();
                } else if (returnUrl) {
                    window.location.href = returnUrl;
                } else {
                    window.location.href = '/admin/dashboard';
                }
            }
        }, 150);
    }

    function triggerPrintWhenReady() {
        var printed = false;
        var runPrint = function() {
            if (printed) return;
            printed = true;
            window.print();
        };
        var images = Array.prototype.slice.call(document.images || []);
        var pending = images.filter(function(img) { return !img.complete; });
        if (pending.length === 0) {
            setTimeout(runPrint, window.self === window.top ? 200 : 80);
            return;
        }
        var remaining = pending.length;
        var onImgDone = function() {
            remaining--;
            if (remaining <= 0) {
                setTimeout(runPrint, 80);
            }
        };
        pending.forEach(function(img) {
            img.addEventListener('load', onImgDone, { once: true });
            img.addEventListener('error', onImgDone, { once: true });
        });
        setTimeout(runPrint, 2500);
    }

    window.addEventListener('DOMContentLoaded', triggerPrintWhenReady);

    window.onafterprint = function() {
        if (window.self !== window.top) {
            try {
                window.parent.postMessage({ type: 'oqari-afterprint' }, window.location.origin);
            } catch (e) {}
            return;
        }
        setTimeout(function() {
            handleExit();
        }, 300);
    };

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            handleExit();
        }
    });
</script>
</head>
<body>

<div class="action-bar">
    <button type="button" onclick="window.print()" class="action-btn btn-print">Cetak Ulang</button>
    <button type="button" onclick="handleExit()" class="action-btn btn-close" title="Tutup jendela atau tekan Esc">Tutup (Esc)</button>
    <a href="{{ request()->query('return_url') ?: request()->header('referer') ?: url('/admin/dashboard') }}" class="action-btn btn-back">Kembali</a>
</div>

<div class="receipt">
    {{-- Shop Header --}}
    <div class="text-center mb-1">
        @if($showLogo && $receiptData->shop['logo_url'])
            <img src="{{ $receiptData->shop['logo_url'] }}" style="max-width: 44px; max-height: 44px; margin-bottom: 4px; border-radius: 4px; filter: grayscale(100%);">
        @endif
        <h3 class="font-bold" style="font-size: 14px; text-transform: uppercase;">{{ $receiptData->shop['name'] }}</h3>
        @if(!empty($receiptData->shop['slogan']))
            <p style="font-size: 9.5px; margin-top: 1px;">{{ $receiptData->shop['slogan'] }}</p>
        @endif
        @if($showAddress && !empty($receiptData->shop['address']))
            <p style="font-size: 9.5px; margin-top: 2px;">{{ $receiptData->shop['address'] }}</p>
        @endif
        @if($showPhone && !empty($receiptData->shop['phone']))
            <p style="font-size: 9.5px;">Telp/WA: {{ $receiptData->shop['phone'] }}</p>
        @endif
        @if(!empty($customHeader))
            <div style="font-size: 9.5px; margin-top: 3px; white-space: pre-line;">{{ $customHeader }}</div>
        @endif
    </div>

    <div class="divider"></div>

    {{-- Order Metadata --}}
    @if($is80mm)
        <div class="flex-between text-[11px] mb-1">
            <span>No: {{ $receiptData->orderNumber }}</span>
            <span>{{ $receiptData->date }}</span>
        </div>
        @if($receiptData->merchantLabel)
            <div class="font-bold mb-1">{{ $receiptData->merchantLabel }}{{ $receiptData->merchantOrderCode ? ' · '.$receiptData->merchantOrderCode : '' }}</div>
        @endif
        <div class="flex-between text-[11px] mb-1">
            <span>Plg: {{ $receiptData->customer['name'] ?? 'Walk-in Customer' }}</span>
            @if(!empty($receiptData->cashierName))
                <span>Kasir: {{ $receiptData->cashierName }}</span>
            @endif
        </div>
    @else
        <div class="text-[11px] mb-1" style="line-height: 1.35;">
            <div>No: <span class="font-bold">{{ $receiptData->orderNumber }}</span></div>
            <div>Tgl: {{ $receiptData->date }}</div>
            @if($receiptData->merchantLabel)
                <div class="font-bold">{{ $receiptData->merchantLabel }}{{ $receiptData->merchantOrderCode ? ' · '.$receiptData->merchantOrderCode : '' }}</div>
            @endif
            <div>Plg: {{ $receiptData->customer['name'] ?? 'Walk-in Customer' }}</div>
            @if(!empty($receiptData->cashierName))
                <div>Kasir: {{ $receiptData->cashierName }}</div>
            @endif
        </div>
    @endif

    {{-- Items Table with Dine In / Takeaway Separation Check --}}
    @php
        $isDelivery = strtoupper($receiptData->fulfillmentType ?? '') === 'DELIVERY';
        $hasDineIn = !$isDelivery && collect($receiptData->items)->contains(fn($i) => strtoupper($i['serving_type'] ?? '') === 'DINE_IN');
        $hasTakeaway = !$isDelivery && collect($receiptData->items)->contains(fn($i) => strtoupper($i['serving_type'] ?? '') === 'TAKEAWAY');
        $isMixed = $hasDineIn && $hasTakeaway;
    @endphp

    <div class="flex-between text-[11px] mb-1">
        <span>Tipe: {{ $isMixed ? 'Dine In / Takeaway' : (strtoupper($receiptData->fulfillmentType ?? '') === 'TAKEAWAY' ? 'Takeaway (Bungkus)' : ($isDelivery ? 'Delivery' : 'Dine-in')) }}</span>
        @if($receiptData->tableName && strtoupper($receiptData->fulfillmentType ?? '') !== 'TAKEAWAY' && !$isDelivery)
            <span class="font-bold">Meja: {{ $receiptData->tableName }}</span>
        @endif
    </div>

    <div class="divider"></div>

    @if($isMixed)
        @if($hasDineIn)
            <div style="font-weight: bold; font-size: 10.5px; padding: 3px 0; border-bottom: 1px dashed #000; margin-top: 4px; display: flex; justify-content: space-between;">
                <span>[ 🍽️ DINE IN / MAKAN DI TEMPAT ]</span>
            </div>
            <table class="items mb-1 mt-1">
                @foreach(collect($receiptData->items)->filter(fn($i) => strtoupper($i['serving_type'] ?? '') !== 'TAKEAWAY') as $item)
                    <tr>
                        <td class="qty">{{ $item['quantity'] }}x</td>
                        <td class="name">
                            <span class="font-bold">{{ $item['name'] }}</span>
                            @if(!empty($item['variant']))
                                <br><small>({{ $item['variant'] }})</small>
                            @endif
                            @php
                                $modifierText = (!empty($item['modifiers']) && is_array($item['modifiers'])) ? collect($item['modifiers'])->pluck('name')->filter()->join(', ') : '';
                                $noteText = trim((string) ($item['notes'] ?? ''));
                            @endphp
                            @if($modifierText !== '')
                                <br><small>+ {{ $modifierText }}</small>
                            @endif
                            @if($noteText !== '' && mb_strtolower($noteText) !== mb_strtolower($modifierText))
                                <br><small style="font-style: italic;">* {{ $noteText }}</small>
                            @endif
                        </td>
                        <td class="price">{{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if($hasTakeaway)
            <div style="font-weight: bold; font-size: 10.5px; padding: 3px 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; margin-top: 6px; display: flex; justify-content: space-between;">
                <span>[ 🛍️ TAKEAWAY / BUNGKUS ]</span>
            </div>
            <table class="items mb-1 mt-1">
                @foreach(collect($receiptData->items)->filter(fn($i) => strtoupper($i['serving_type'] ?? '') === 'TAKEAWAY') as $item)
                    <tr>
                        <td class="qty">{{ $item['quantity'] }}x</td>
                        <td class="name">
                            <span class="font-bold">{{ $item['name'] }}</span>
                            @if(!empty($item['variant']))
                                <br><small>({{ $item['variant'] }})</small>
                            @endif
                            @php
                                $modifierText = (!empty($item['modifiers']) && is_array($item['modifiers'])) ? collect($item['modifiers'])->pluck('name')->filter()->join(', ') : '';
                                $noteText = trim((string) ($item['notes'] ?? ''));
                            @endphp
                            @if($modifierText !== '')
                                <br><small>+ {{ $modifierText }}</small>
                            @endif
                            @if($noteText !== '' && mb_strtolower($noteText) !== mb_strtolower($modifierText))
                                <br><small style="font-style: italic;">* {{ $noteText }}</small>
                            @endif
                        </td>
                        <td class="price">{{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @else
        @if($hasTakeaway)
            <div style="font-weight: bold; font-size: 10.5px; padding: 2px 0; border-bottom: 1px dashed #000; margin-bottom: 4px;">
                <span>[ 🛍️ TAKEAWAY / BUNGKUS ]</span>
            </div>
        @endif
        <table class="items mb-1 mt-1">
            @foreach($receiptData->items as $item)
                <tr>
                    <td class="qty">{{ $item['quantity'] }}x</td>
                    <td class="name">
                        <span class="font-bold">{{ $item['name'] }}</span>
                        @if(!empty($item['variant']))
                            <br><small>({{ $item['variant'] }})</small>
                        @endif
                        @php
                            $modifierText = (!empty($item['modifiers']) && is_array($item['modifiers'])) ? collect($item['modifiers'])->pluck('name')->filter()->join(', ') : '';
                            $noteText = trim((string) ($item['notes'] ?? ''));
                        @endphp
                        @if($modifierText !== '')
                            <br><small>+ {{ $modifierText }}</small>
                        @endif
                        @if($noteText !== '' && mb_strtolower($noteText) !== mb_strtolower($modifierText))
                            <br><small style="font-style: italic;">* {{ $noteText }}</small>
                        @endif
                    </td>
                    <td class="price">{{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <div class="divider"></div>

    {{-- Financial Totals --}}
    <div class="flex-between mb-1">
        <span>Subtotal</span>
        <span>{{ number_format($receiptData->subtotal, 0, ',', '.') }}</span>
    </div>

    @if($receiptData->discount > 0)
        <div class="flex-between mb-1">
            <span>Diskon{{ $receiptData->discountReason ? ' ('.$receiptData->discountReason.')' : '' }}</span>
            <span>-{{ number_format($receiptData->discount, 0, ',', '.') }}</span>
        </div>
    @endif

    @if($receiptData->serviceCharge > 0)
        <div class="flex-between mb-1">
            <span>Biaya Layanan</span>
            <span>{{ number_format($receiptData->serviceCharge, 0, ',', '.') }}</span>
        </div>
    @endif

    @if($receiptData->tax > 0)
        <div class="flex-between mb-1">
            <span>Pajak Resto</span>
            <span>{{ number_format($receiptData->tax, 0, ',', '.') }}</span>
        </div>
    @endif

    <div class="double-divider"></div>

    <div class="flex-between font-bold mb-1" style="font-size: {{ $is80mm ? '15px' : '13px' }};">
        <span>TOTAL</span>
        <span>Rp {{ number_format($receiptData->grandTotal, 0, ',', '.') }}</span>
    </div>

    <div class="divider"></div>

    {{-- Payment Info --}}
    @if(strtoupper($receiptData->paymentStatus ?? '') === 'UNPAID' || strtoupper($receiptData->orderStatus ?? '') === 'HOLD')
        <div class="text-center font-bold my-2 p-1.5" style="border: 1px dashed #000; font-size: 11px; background-color: #f9fafb;">
            *** TAGIHAN SEMENTARA (OPEN BILL) ***<br>
            <span style="font-size: 9.5px; font-weight: normal;">Belum Lunas &middot; Silakan Bayar di Kasir</span>
        </div>
    @else
        <div class="flex-between mb-1 text-[11px]">
            <span>Metode Bayar:</span>
            <span class="font-bold uppercase">{{ $receiptData->merchantLabel && $receiptData->paymentMethod === 'OTHER' ? 'Dibayar di aplikasi' : ($receiptData->paymentMethod ?? 'TUNAI') }}</span>
        </div>

        @if($receiptData->amountPaid > 0)
            <div class="flex-between mb-1 text-[11px]">
                <span>Bayar:</span>
                <span>Rp {{ number_format($receiptData->amountPaid, 0, ',', '.') }}</span>
            </div>
        @endif

        @if($receiptData->change > 0)
            <div class="flex-between mb-1 text-[11px] font-bold">
                <span>Kembali:</span>
                <span>Rp {{ number_format($receiptData->change, 0, ',', '.') }}</span>
            </div>
        @endif
    @endif

    <div class="divider"></div>

    {{-- WiFi Box if enabled --}}
    @if($showWifi && (!empty($wifiSsid) || !empty($wifiPassword)))
        <div class="wifi-box">
            <strong>WIFI CAFE</strong><br>
            @if(!empty($wifiSsid)) SSID: {{ $wifiSsid }} @endif
            @if(!empty($wifiPassword)) | Password: {{ $wifiPassword }} @endif
        </div>
    @endif

    {{-- Custom Footer & Thank You Message --}}
    <div class="text-center mt-2" style="font-size: 9.5px;">
        @if(!empty($customFooter))
            <p style="white-space: pre-line; margin-bottom: 3px;">{{ $customFooter }}</p>
        @else
            <p>Terima Kasih Atas Kunjungan Anda!</p>
            <p>Silakan Datang Kembali</p>
        @endif

        @if($showSocial && !empty($shop->instagram_link))
            <p style="margin-top: 3px;">IG: {{ $shop->instagram_link }}</p>
        @endif
        
        <p style="margin-top: 4px; font-size: 8.5px; opacity: 0.85;">Powered by OQARI POS</p>
    </div>
</div>

</body>
</html>
