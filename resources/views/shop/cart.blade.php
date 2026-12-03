<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - {{ $shop->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        html { background-color: #fdfbf7; }
        :root {
            --color-primary: var(--oq-primary);
            --color-secondary: var(--oq-primary-dark);
        }
    </style>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-theme-head :shop="$shop ?? null" />
</head>
<body data-page="cart" class="antialiased w-full max-w-[420px] mx-auto bg-gray-50 min-h-screen relative shadow-2xl pb-28 page-transition">
    <div class="oq-frieze fixed inset-x-0 top-0 z-[200] pointer-events-none" aria-hidden="true"></div>

    <header class="bg-white p-4 sticky top-0 z-30 shadow-sm flex items-center gap-4 border-b border-gray-100">
        <a href="#" onclick="goBackHome(event)" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="font-bold text-gray-800 text-lg">My Cart</h2>
    </header>
    
    <div class="p-4">
        
        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 mt-2">Daftar Pesanan</h3>
        <div id="cart-items-container"></div>

        <!-- Rincian Biaya -->
        <div id="summary-section" class="bg-white p-5 rounded-2xl border border-gray-200 mt-6 mb-4 shadow-sm hidden">
            <h3 class="font-bold text-gray-800 mb-3 border-b border-gray-100 pb-2">Order Summary</h3>
            <div class="flex justify-between text-sm text-gray-600 mb-2">
                <span>Subtotal</span>
                <span id="summary-subtotal" class="font-semibold text-gray-800">Rp 0</span>
            </div>
            <div class="flex justify-between text-sm text-gray-600 mb-2">
                <span>Pajak</span>
                <span id="summary-tax" class="font-semibold text-gray-800">Rp 0</span>
            </div>
            <div id="summary-discount-row" class="flex justify-between text-sm text-emerald-600 mb-2 hidden">
                <span id="summary-discount-label">Diskon Promo</span>
                <span id="summary-discount" class="font-semibold">-Rp 0</span>
            </div>
            <div class="flex justify-between items-center mt-3 pt-3 border-t border-dashed border-gray-200">
                <span class="font-bold text-gray-800">Total Tagihan</span>
                <span class="text-2xl font-extrabold text-primary" id="cart-detail-total">Rp 0</span>
            </div>
        </div>
    </div>

    <!-- CHECKOUT FOOTER -->
    <div class="fixed bottom-0 max-w-[420px] w-full bg-white border-t border-gray-100 p-4 shadow-[0_-4px_10px_-1px_rgba(0,0,0,0.05)] z-40 mx-auto left-0 right-0">
        <button id="btn-trigger-pay" type="button" onclick="openCustomerInfoModal()" @disabled(! $staticQrisAvailable) @unless($staticQrisAvailable) data-qris-unavailable aria-describedby="qris-unavailable" @endunless
                class="w-full bg-primary text-white py-3.5 rounded-xl font-bold text-base shadow-lg hover:shadow-xl flex items-center justify-center gap-2 active:scale-95 transition-all disabled:cursor-not-allowed disabled:opacity-50">
            <span id="btn-pay-text">Lanjut Pembayaran</span> <i class="fas fa-chevron-right text-xs opacity-80"></i>
        </button>
        @unless($staticQrisAvailable)
            <p id="qris-unavailable" class="mt-2 text-sm text-gray-700">QRIS belum tersedia di outlet ini. Silakan pesan dan bayar di kasir.</p>
        @endunless
    </div>

    <!-- CUSTOMER INFO MODAL (Bottom Sheet -> Center Modal) -->
    <div id="modal-customer-info" class="fixed inset-0 max-w-[420px] mx-auto z-50 hidden flex flex-col justify-end p-0">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeCustomerInfoModal()"></div>
        
        <div class="relative bg-white w-full rounded-t-3xl p-6 flex flex-col max-h-[90vh] overflow-hidden overflow-y-auto">
            <div class="w-12 h-1.5 bg-gray-300 rounded-full mx-auto mb-5"></div>
            
            <h3 class="font-bold text-xl text-gray-800 mb-6">{{ $shop->isPickupOnly() ? 'Informasi Pick Up & Pemesan' : 'Informasi Meja & Pemesan' }}</h3>

            @if($shop->isPickupOnly())
                <input type="hidden" id="pickup-only-mode" value="1">
                <input type="hidden" id="order-type" name="orderType" value="Takeaway">

                <div class="mb-5 flex items-center gap-3 rounded-2xl border border-primary/20 bg-primary/5 p-3.5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                        <i class="fas fa-bag-shopping text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-gray-900">Pick Up di Outlet</span>
                        <span class="block text-[11px] leading-snug text-gray-600">Ambil langsung pesananmu di outlet dalam ±15 menit tanpa perlu antre.</span>
                    </div>
                </div>

                <div class="space-y-4">
                    @if($shop->branches_enabled && ($activeBranches ?? collect())->isNotEmpty())
                        <div class="relative">
                            <label class="block text-xs font-bold text-gray-600 mb-2">Pilih Outlet Pengambilan <span class="text-red-500">*</span></label>
                            <input type="hidden" id="pickup-branch-slug" value="{{ $activeBranch?->slug }}">
                            @php
                                $isCustomDomainCart = request()->attributes->has('custom_domain_shop');
                            @endphp
                            <button type="button"
                                    id="pickup-outlet-trigger"
                                    onclick="togglePickupOutletDropdown()"
                                    class="w-full text-left rounded-2xl border border-gray-200 bg-white p-3.5 transition flex items-center justify-between gap-3 hover:border-primary/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                        <i class="fas fa-store text-xs"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p id="pickup-selected-name" class="text-xs font-bold text-gray-900 truncate">{{ $activeBranch?->name ?? 'Pilih Outlet' }}</p>
                                        <p id="pickup-selected-address" class="mt-0.5 text-[11px] text-gray-500 truncate">
                                            <i class="fas fa-location-dot mr-1 text-primary/70"></i><span>{{ $activeBranch?->address ?: 'Alamat outlet belum diatur' }}</span>
                                        </p>
                                    </div>
                                </div>
                                <i id="pickup-outlet-chevron" class="fas fa-chevron-down text-xs text-gray-400 transition-transform duration-200 shrink-0"></i>
                            </button>

                            <div id="pickup-outlet-dropdown" class="hidden mt-2 rounded-2xl border border-gray-200 bg-white shadow-xl p-1.5 space-y-1 max-h-56 overflow-y-auto">
                                @foreach($activeBranches as $branchOpt)
                                    @php
                                        $isSelectedOpt = $activeBranch && (int) $activeBranch->id === (int) $branchOpt->id;
                                        $optOrderUrl = $isCustomDomainCart
                                            ? route('custom-domain.branch.order.submit', ['branchSlug' => $branchOpt->slug])
                                            : route('shop.branch.order.submit', ['slug' => $shop->slug, 'branchSlug' => $branchOpt->slug]);
                                        $optVoucherUrl = $isCustomDomainCart
                                            ? route('custom-domain.branch.voucher.validate', ['branchSlug' => $branchOpt->slug])
                                            : route('shop.branch.voucher.validate', ['slug' => $shop->slug, 'branchSlug' => $branchOpt->slug]);
                                        $optStockCheckUrl = $isCustomDomainCart
                                            ? route('custom-domain.branch.stock-check', ['branchSlug' => $branchOpt->slug])
                                            : route('shop.branch.stock-check', ['slug' => $shop->slug, 'branchSlug' => $branchOpt->slug]);
                                        $optMenuUrl = $isCustomDomainCart
                                            ? route('custom-domain.branch.menu', ['branchSlug' => $branchOpt->slug])
                                            : route('shop.branch.menu', ['slug' => $shop->slug, 'branchSlug' => $branchOpt->slug]);
                                    @endphp
                                    <button type="button"
                                            onclick="selectPickupOutlet(this)"
                                            data-branch-slug="{{ $branchOpt->slug }}"
                                            data-branch-name="{{ $branchOpt->name }}"
                                            data-branch-address="{{ $branchOpt->address ?: 'Alamat outlet belum diatur' }}"
                                            data-order-url="{{ $optOrderUrl }}"
                                            data-voucher-url="{{ $optVoucherUrl }}"
                                            data-stock-check-url="{{ $optStockCheckUrl }}"
                                            data-menu-url="{{ $optMenuUrl }}"
                                            class="pickup-outlet-option w-full text-left rounded-xl p-2.5 transition flex items-center justify-between gap-3 {{ $isSelectedOpt ? 'bg-primary/10' : 'hover:bg-gray-50' }}">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isSelectedOpt ? 'bg-primary text-white' : 'bg-gray-100 text-gray-500' }}">
                                                <i class="fas fa-store text-[11px]"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold {{ $isSelectedOpt ? 'text-primary' : 'text-gray-900' }} truncate">{{ $branchOpt->name }}</p>
                                                <p class="mt-0.5 text-[11px] leading-snug text-gray-500">
                                                    <i class="fas fa-location-dot mr-1 text-primary/70"></i>{{ $branchOpt->address ?: 'Alamat outlet belum diatur' }}
                                                </p>
                                            </div>
                                        </div>
                                        <i class="fas fa-check text-xs text-primary shrink-0 pickup-outlet-check {{ $isSelectedOpt ? 'opacity-100' : 'opacity-0' }}"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- OQARI Out-of-Stock Alert Card -->
                        <div id="pickup-stock-alert" class="hidden rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 via-white to-amber-50/70 p-4 shadow-sm">
                            <div class="flex items-start gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                                    <i class="fas fa-circle-exclamation text-base"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-gray-900">Menu yang kamu pesan habis di outlet ini</p>
                                    <p class="mt-1 text-[11px] leading-relaxed text-gray-600" id="pickup-stock-alert-desc">
                                        Coba pilih outlet lain di atas atau cobain menu lain yang tersedia.
                                    </p>
                                    <ul id="pickup-stock-alert-items" class="mt-2 space-y-1"></ul>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <button type="button" onclick="const dd = document.getElementById('pickup-outlet-dropdown'); if (dd && dd.classList.contains('hidden')) togglePickupOutletDropdown(); document.getElementById('pickup-outlet-trigger')?.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                                                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-[11px] font-bold text-gray-800 shadow-2xs hover:bg-gray-50">
                                            <i class="fas fa-store text-primary text-[10px]"></i>
                                            <span>Pilih Outlet Lain</span>
                                        </button>
                                        <a id="pickup-stock-menu-link" href="{{ $isCustomDomainCart ? route('custom-domain.menu') : route('shop.menu', ['slug' => $shop->slug]) }}"
                                           class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-3 py-1.5 text-[11px] font-bold text-white shadow-xs hover:opacity-95">
                                            <i class="fas fa-utensils text-[10px]"></i>
                                            <span>Cobain Menu Lain</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-2">Lokasi Pengambilan</label>
                            <div class="rounded-2xl border border-gray-200 bg-gray-50 p-3.5 flex items-start gap-3">
                                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                                    <i class="fas fa-store text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-gray-900">{{ $shop->name }}</p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-gray-500">
                                        <i class="fas fa-location-dot mr-1 text-primary/70"></i>{{ $shop->address ?: 'Ambil langsung di outlet' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
            @else
                <!-- Selector Tipe Pesanan: Dine In vs Take Away -->
                <div class="mb-5">
                    <label class="block text-xs font-bold text-gray-600 mb-2">Tipe Pesanan <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2 p-1 bg-gray-100 rounded-2xl">
                        <button type="button" id="btn-type-dine-in" onclick="selectOrderType('Dine-in')"
                            class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl font-bold text-xs transition-all duration-200 bg-white text-gray-900 shadow-sm border border-gray-200/80">
                            <i class="fas fa-utensils text-primary"></i>
                            <span>Dine In (Di Tempat)</span>
                        </button>
                        <button type="button" id="btn-type-takeaway" onclick="selectOrderType('Takeaway')"
                            class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl font-bold text-xs transition-all duration-200 text-gray-500 hover:text-gray-800">
                            <i class="fas fa-bag-shopping"></i>
                            <span>Take Away (Bungkus)</span>
                        </button>
                    </div>
                    <input type="hidden" id="order-type" name="orderType" value="Dine-in">
                </div>

                <div class="space-y-4">
                    <div id="table-input-container">
                        <label for="customer-table" class="block text-xs font-bold text-gray-600 mb-1">Nomor Meja <span class="text-red-500">*</span></label>
                        <input type="text" id="customer-table" name="customer-table" autocomplete="off" placeholder="Ketik nomor meja" class="w-full bg-transparent border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-600 font-bold focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
                    </div>
            @endif

                <div id="takeaway-info-container" class="hidden p-3.5 rounded-xl bg-orange-50/80 border border-primary/20 text-xs text-gray-700 flex items-start gap-2.5">
                    <i class="fas fa-bag-shopping text-primary text-sm mt-0.5 shrink-0"></i>
                    <div>
                        <strong class="text-gray-900 block font-bold mb-0.5">Pesanan Take Away (Bungkus)</strong>
                        <span class="text-gray-500 leading-relaxed">Pesanan Anda akan dikemas rapi untuk dibawa pulang. Nomor meja tidak diperlukan.</span>
                    </div>
                </div>
                
                <div>
                    <label for="customer-name" class="block text-xs font-bold text-gray-600 mb-1">Nama Pemesan <span class="text-red-500">*</span></label>
                    <input type="text" id="customer-name" name="customer-name" autocomplete="name" placeholder="Masukkan nama Anda" class="w-full bg-transparent border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors" required>
                </div>
                <div>
                    <label for="customer-email" class="block text-xs font-bold text-gray-600 mb-1">Alamat Email <span class="text-gray-400 font-normal">(Opsional)</span></label>
                    <input type="email" id="customer-email" name="customer-email" autocomplete="email" placeholder="contoh@email.com" class="w-full bg-transparent border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
                </div>
                <div>
                    <label for="customer-phone" class="block text-xs font-bold text-gray-600 mb-1">No. WhatsApp <span class="text-gray-400 font-normal">(Opsional)</span></label>
                    <input type="tel" id="customer-phone" name="customer-phone" autocomplete="tel" placeholder="08123456789" class="w-full bg-transparent border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
                </div>
                <div>
                    <label for="customer-promo" class="block text-xs font-bold text-gray-600 mb-1">Kode Promo <span class="text-gray-400 font-normal">(Opsional)</span></label>
                    <div class="relative">
                        <input type="text" id="customer-promo" name="customer-promo" autocomplete="off" placeholder="Masukkan kode promo (opsional)" class="w-full bg-transparent border border-gray-300 rounded-xl px-4 py-3 text-sm uppercase font-semibold focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors pr-24">
                        <button type="button" id="btn-apply-promo" onclick="applyPromoCode()" class="absolute right-1.5 top-1.5 bottom-1.5 px-3 bg-primary/10 text-primary hover:bg-primary hover:text-white rounded-lg text-xs font-bold transition-all flex items-center justify-center">
                            Terapkan
                        </button>
                    </div>
                    <p id="promo-message" class="text-xs mt-1.5 hidden"></p>
                </div>
            </div>

            @if($staticQrisAvailable)
                <button type="button" onclick="reviewCheckout()" class="w-full bg-primary text-white py-4 rounded-xl font-bold text-lg mt-8 shadow-lg hover:shadow-xl active:scale-95 transition-all flex justify-center items-center gap-2">
                    Lanjut ke Pembayaran <i class="fas fa-chevron-right text-xs opacity-80" aria-hidden="true"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- PAYMENT METHOD MODAL -->
    <div id="modal-payment" class="fixed inset-0 max-w-[420px] mx-auto z-50 hidden flex flex-col justify-end p-0">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="cancelPayment()"></div>
        <div class="relative bg-white w-full rounded-t-3xl p-6 flex flex-col max-h-[90vh] overflow-hidden overflow-y-auto">
            <div class="w-12 h-1.5 bg-gray-200 rounded-full mx-auto mb-5"></div>
            
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="font-bold text-xl text-gray-800">Pembayaran QRIS</h3>
                    <p class="text-xs text-gray-500 mt-1 uppercase tracking-wider font-bold">{{ $shop->name }}</p>
                </div>
                <div class="bg-primary/10 text-primary px-3 py-1.5 rounded-lg text-sm font-bold border border-primary/20" id="pg-total">Rp 0</div>
            </div>
            
            <p class="mb-6 text-sm text-gray-700">Buat pesanan untuk melihat kode QRIS outlet dan nominal akhir. Kasir akan memverifikasi pembayaran Anda.</p>
            
            <button type="button" id="btn-pay" onclick="submitQrisOrder()" class="w-full bg-primary text-white py-4 rounded-2xl font-bold text-lg shadow-lg hover:shadow-xl active:scale-95 transition-all flex justify-center items-center gap-2">
                Buat pesanan
            </button>
        </div>
    </div>
    
    <div id="toast-container" class="fixed bottom-24 left-1/2 -translate-x-1/2 z-50 flex flex-col gap-2 w-full max-w-sm px-4 pointer-events-none"></div>

    @include('shop.scripts')
    
</body>
</html>
