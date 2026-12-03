<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $shop->name }}</title>
    
    <!-- Favicon -->
    
    <!-- Styles & Scripts (Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    @php
        $font = $shop->font_family ?? 'poppins';
        $titleFont = $shop->title_font_family ?? $font;

        $fontMap = [
            'poppins' => ['family' => "'Poppins', sans-serif", 'gfont' => 'Poppins:wght@400;500;600;700;800;900'],
            'playfair' => ['family' => "'Playfair Display', serif", 'gfont' => 'Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,600'],
            'nunito' => ['family' => "'Nunito', sans-serif", 'gfont' => 'Nunito:wght@400;500;600;700;800;900'],
            'jakarta' => ['family' => "'Plus Jakarta Sans', sans-serif", 'gfont' => 'Plus+Jakarta+Sans:wght@400;500;600;700;800'],
            'lora' => ['family' => "'Lora', serif", 'gfont' => 'Lora:ital,wght@0,400;0,500;0,600;0,700;1,400'],
            'cinzel' => ['family' => "'Cinzel', serif", 'gfont' => 'Cinzel:wght@500;600;700;800;900'],
            'montserrat' => ['family' => "'Montserrat', sans-serif", 'gfont' => 'Montserrat:wght@400;500;600;700;800;900'],
            'oswald' => ['family' => "'Oswald', sans-serif", 'gfont' => 'Oswald:wght@400;500;600;700'],
            'caveat' => ['family' => "'Caveat', cursive", 'gfont' => 'Caveat:wght@500;600;700'],
            'quicksand' => ['family' => "'Quicksand', sans-serif", 'gfont' => 'Quicksand:wght@400;500;600;700'],
            'cormorant' => ['family' => "'Cormorant Garamond', serif", 'gfont' => 'Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,600'],
            'inter' => ['family' => "'Inter', sans-serif", 'gfont' => 'Inter:wght@400;500;600;700;800'],
        ];

        $bodyFontCfg = $fontMap[$font] ?? $fontMap['poppins'];
        $titleFontCfg = $fontMap[$titleFont] ?? $fontMap['poppins'];
        $fontFamily = $bodyFontCfg['family'];
        $titleFontFamily = $titleFontCfg['family'];

        $gFonts = array_unique([$bodyFontCfg['gfont'], $titleFontCfg['gfont']]);
        foreach ($gFonts as $gf) {
            echo '<link href="https://fonts.googleapis.com/css2?family='.$gf.'&display=swap" rel="stylesheet">';
        }

        $bgType = $shop->background_type ?? 'pattern';
        $bgPattern = $shop->background_pattern ?? 'dots';
        $bgColor = $shop->background_color ?: '#fdfbf7';
        $bgOverlay = ($shop->background_overlay_opacity ?? 85) / 100;
        $bgImageUrl = $shop->background_image_url ?? null;

        $patternStyles = [
            'dots' => 'background-color: '.$bgColor.'; background-image: radial-gradient(circle, #cbd5e1 1.5px, transparent 1.5px); background-size: 16px 16px;',
            'grid' => 'background-color: '.$bgColor.'; background-image: linear-gradient(to right, rgba(0,0,0,0.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(0,0,0,0.06) 1px, transparent 1px); background-size: 16px 16px;',
            'cafe' => 'background-color: '.$bgColor.'; background-image: radial-gradient(#8d6e63 1.5px, transparent 1.5px), radial-gradient(#bcaaa4 1px, transparent 1px); background-size: 20px 20px, 10px 10px; background-position: 0 0, 10px 10px;',
            'waves' => 'background-color: '.$bgColor.'; background-image: repeating-radial-gradient(circle at 0 0, transparent 0, '.$bgColor.' 10px), repeating-linear-gradient(#f1f5f955, #e2e8f055);',
            'stripes' => 'background-color: '.$bgColor.'; background-image: repeating-linear-gradient(45deg, transparent, transparent 8px, rgba(0, 0, 0, 0.04) 8px, rgba(0, 0, 0, 0.04) 16px);',
            'moroccan' => 'background-color: '.$bgColor.'; background-image: radial-gradient(#00000010 2px, transparent 2px), radial-gradient(#00000010 2px, transparent 2px); background-size: 16px 16px; background-position: 0 0, 8px 8px;',
        ];

        if ($bgType === 'solid') {
            $bodyBgStyle = 'background-color: '.$bgColor.';';
        } elseif ($bgType === 'image' && $bgImageUrl) {
            $bodyBgStyle = 'background-image: url(\''.e($bgImageUrl).'\'); background-size: cover; background-position: center; background-attachment: fixed;';
        } else {
            $bodyBgStyle = $patternStyles[$bgPattern] ?? $patternStyles['dots'];
        }
    @endphp

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    
    <style>
        html { background-color: #fdfbf7; }
        :root {
            --color-primary: var(--oq-primary, {{ $shop->primary_color ?? '#1e5a7a' }});
            --color-secondary: var(--oq-primary-dark, {{ $shop->primary_color ?? '#1e5a7a' }});
        }
        body { font-family: {!! $fontFamily !!}; }
        .hide-scroll::-webkit-scrollbar { display: none; }
        .page-transition { transition: all 0.3s ease; }
    </style>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-theme-head :shop="$shop ?? null" />
</head>
<body data-page="home" class="antialiased w-full max-w-[420px] mx-auto min-h-screen relative shadow-2xl overflow-x-hidden pb-24 page-transition" style="{!! $bodyBgStyle !!}">
    
    @if($bgType === 'image' && $bgImageUrl)
    <!-- Image Background Dimming Layer -->
    <div class="fixed inset-0 max-w-[420px] mx-auto pointer-events-none z-0" style="background-color: rgba(253, 251, 247, {{ $bgOverlay }});"></div>
    @endif

    <div class="oq-frieze fixed inset-x-0 top-0 z-[200] pointer-events-none" aria-hidden="true"></div>

    @php
        $shopOpen = $shop ? $shop->isOpenNow() : true;
        $allowPreorder = $shop ? ($shop->normalized_operating_hours['allow_preorder'] ?? false) : false;
    @endphp

    @if(!$shopOpen && !$allowPreorder)
    <!-- TOKO TUTUP OVERLAY -->
    <div class="fixed inset-0 max-w-[420px] mx-auto bg-white/80 backdrop-blur-sm z-[200] flex flex-col items-center justify-center p-6 text-center">
        <i class="fas fa-store-slash text-6xl text-gray-400 mb-4"></i>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Toko Sedang Tutup</h2>
        <p class="text-gray-500 font-medium">Mohon maaf, toko kami saat ini sedang di luar jam operasional.</p>
        <button onclick="window.location.reload()" class="mt-6 bg-primary text-white px-6 py-3 rounded-full font-bold shadow-md hover:bg-opacity-90">Cek Lagi Nanti</button>
    </div>
    @elseif(!$shopOpen && $allowPreorder)
    <div class="sticky top-0 z-[150] bg-amber-500 text-white text-xs font-semibold px-4 py-2 text-center flex items-center justify-center gap-2 shadow-sm">
        <i class="fas fa-clock"></i> Toko di luar jam operasional. Pesanan Anda diterima sebagai Pre-Order.
    </div>
    @endif

    <!-- SPLASH SCREEN -->
    <div id="splash-screen" class="fixed inset-0 max-w-[420px] mx-auto bg-white z-[100] flex flex-col items-center justify-center transition-opacity duration-500">
        <div class="w-28 h-28 flex items-center justify-center p-2 mb-4 animate-bounce">
            <img src="{{ $shop->logo_url ? $shop->logo_url : asset('logo-oqari.webp') }}" alt="Logo" class="w-full h-full object-contain">
        </div>
        <h1 class="text-primary text-3xl font-extrabold tracking-widest uppercase" style="font-family: {!! $titleFontFamily !!};">{{ $shop->name }}</h1>
        <p class="text-gray-500 text-sm mt-1 font-medium tracking-wider uppercase">{{ $shop->slogan ?? 'COFFEE & EATERY' }}</p>
    </div>
    <script>
        // Guaranteed splash screen dismissal
        setTimeout(function() {
            var s = document.getElementById('splash-screen');
            if (s) {
                s.style.opacity = '0';
                s.style.pointerEvents = 'none';
                setTimeout(function() { if (s && s.parentNode) s.parentNode.removeChild(s); }, 500);
            }
        }, 800);
    </script>

    <!-- Header APP (Logo + Search Bar) - Sticky -->
    <div id="sticky-header" class="sticky top-0 z-40 bg-white/95 backdrop-blur-md transition-shadow duration-300">
        <div class="pt-4 pb-2 px-4">
            <div class="flex items-center justify-between gap-2 px-1 pb-2">
                <div class="flex items-center gap-2 min-w-0">
                    <img src="{{ $shop->logo_url ? $shop->logo_url : asset('logo-oqari.webp') }}" alt="{{ $shop->name }} Logo" class="h-10 w-10 shrink-0 object-contain drop-shadow-sm rounded-lg">
                    <div class="flex flex-col min-w-0">
                        <span class="truncate font-extrabold text-[15px] leading-tight tracking-tight text-primary uppercase" style="font-family: {!! $titleFontFamily !!};">{{ $shop->name }}</span>
                        <span class="truncate text-[8px] font-bold text-gray-500 tracking-[0.2em] mt-0.5 uppercase">{{ $shop->slogan ?? 'COFFEE & EATERY' }}</span>
                    </div>
                </div>
                @if($shop->branches_enabled && ($activeBranches ?? collect())->count() > 1 && !empty($activeBranch))
                    <button type="button"
                            onclick="document.getElementById('modal-branch-selector').classList.remove('hidden')"
                            class="shrink-0 inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-800 shadow-xs hover:border-primary/40 transition max-w-[45%]">
                        <i class="fas fa-store text-primary text-[10px] shrink-0"></i>
                        <span class="truncate">{{ $activeBranch->name }}</span>
                        <i class="fas fa-chevron-down text-[9px] text-gray-400 shrink-0"></i>
                    </button>
                @endif
            </div>

            <!-- Location & Search Bar -->
            <div class="pb-3 w-full">
                <div class="bg-white rounded-full p-1.5 flex items-center shadow-[0_2px_8px_-3px_rgba(0,0,0,0.1)] border border-gray-200 focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary/30 transition-all duration-300">
                    @if($shop->isPickupOnly())
                        <div class="flex items-center gap-2 pl-2 pr-3 border-r border-gray-200 {{ ($shop->branches_enabled && ($activeBranches ?? collect())->count() > 1) ? 'cursor-pointer hover:bg-gray-50' : '' }} transition rounded-l-full py-1.5 shrink-0 max-w-[55%]"
                             @if($shop->branches_enabled && ($activeBranches ?? collect())->count() > 1) onclick="document.getElementById('modal-branch-selector').classList.remove('hidden')" @endif>
                            <div class="w-7 h-7 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                                <i class="fas fa-bag-shopping text-primary text-[11px]"></i>
                            </div>
                            <div class="flex flex-col leading-tight min-w-0">
                                <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider truncate">Pick Up di Outlet</span>
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1 truncate">
                                    {{ $activeBranch?->name ?? $shop->name }}
                                    @if($shop->branches_enabled && ($activeBranches ?? collect())->count() > 1)
                                        <i class="fas fa-chevron-down text-[8px] text-gray-400 ml-0.5"></i>
                                    @endif
                                </span>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-2 pl-2 pr-3 border-r border-gray-200 cursor-pointer hover:bg-gray-50 transition rounded-l-full py-1.5 shrink-0 max-w-[55%]" onclick="document.getElementById('modal-table-selector').classList.remove('hidden')">
                            <div class="w-7 h-7 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                                <i class="fas fa-map-marker-alt text-primary text-[11px]"></i>
                            </div>
                            <div class="flex flex-col leading-tight min-w-0">
                                <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider truncate">Deliver To / Meja</span>
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1 truncate" id="header-table-number">
                                    {{ $table ?? '(...)' }}
                                    <i class="fas fa-chevron-down text-[8px] text-gray-400 ml-0.5"></i>
                                </span>
                            </div>
                        </div>
                    @endif
                    <div class="flex-1 flex items-center px-3 relative">
                        <i class="fas fa-search text-gray-400 text-sm absolute left-3"></i>
                        <input type="text" id="search-menu" placeholder="Cari menu favoritmu..." class="w-full bg-transparent text-sm font-medium focus:outline-none focus:ring-0 border-0 border-transparent p-0 pl-6 text-gray-800 placeholder-gray-400 shadow-none h-auto">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        function updateStickyCategoryPosition() {
            const header = document.getElementById('sticky-header');
            const catBar = document.getElementById('sticky-categories');
            if (header && catBar) {
                catBar.style.top = header.offsetHeight + 'px';
            }
        }
        window.addEventListener('DOMContentLoaded', updateStickyCategoryPosition);
        window.addEventListener('load', updateStickyCategoryPosition);
        window.addEventListener('resize', updateStickyCategoryPosition);
        window.addEventListener('scroll', function () {
            const header = document.getElementById('sticky-header');
            if (!header) return;
            if (window.scrollY > 10) {
                header.classList.add('shadow-md');
            } else {
                header.classList.remove('shadow-md');
            }
            updateStickyCategoryPosition();
        }, { passive: true });
    </script>

    @if(!empty($shop->banners) && count($shop->banners) > 0 && ($shop->is_banner_active ?? true))
    <!-- Promo Carousel Section -->
    <div id="promo-carousel-section" class="px-4 mb-5 relative z-10">
        <div class="relative bg-primary rounded-[20px] overflow-hidden shadow-lg h-52 group">
            <!-- Carousel Images Container -->
            <div id="carousel-container" class="w-full h-full flex overflow-x-auto snap-x snap-mandatory hide-scroll relative z-0">
                <!-- JS Inject Here -->
            </div>
            
            <!-- Carousel Dots -->
            <div class="absolute bottom-3 w-full flex justify-center gap-1.5 z-10" id="carousel-dots">
                <!-- Injected by JS -->
            </div>
        </div>
    </div>
    @endif

    <!-- Best Seller Highlights Shelf -->
    <div id="bestseller-shelf-container" class="hidden px-4 mb-4 relative z-10">
        <!-- Injected by main.js if products are marked is_best_seller -->
    </div>

    <!-- Categories Square Grid -->
    <div id="sticky-categories" class="sticky z-30 bg-white/95 backdrop-blur-md pt-2.5 pb-2.5 border-b border-gray-100 shadow-sm transition-all duration-150">
        <div id="category-container" class="flex overflow-x-auto px-4 gap-3 hide-scroll scroll-smooth">
             <!-- Injected by JS -->
        </div>
    </div>

    <!-- Menu List -->
    <div class="px-4 mt-5 flex justify-between items-center mb-1 relative z-10">
        <h2 class="font-extrabold text-xl text-gray-800" id="menu-list-title">Semua Menu</h2>
        <span class="text-xs font-bold text-primary cursor-pointer hover:underline hidden" id="menu-view-all-btn" onclick="handleCategoryClick('all')">Lihat Semua &rarr;</span>
    </div>
    <main class="p-4 grid grid-cols-2 gap-4 relative z-10" id="menu-container">
        <!-- Injected by JS -->
    </main>

    <!-- CART BAR FLOATING -->
    <div id="cart-bar" class="fixed bottom-0 w-full max-w-[420px] bg-primary text-white p-4 flex justify-between items-center rounded-t-3xl shadow-[0_-10px_20px_rgba(0,0,0,0.1)] transform translate-y-full opacity-0 transition-all duration-300 z-40 mx-auto left-0 right-0">
        <div class="flex flex-col">
            <span class="text-xs text-white/70">Total Pesanan</span>
            <span class="font-bold text-lg" id="cart-total">Rp 0</span>
        </div>
        @php
            $isCustomDomain = request()->attributes->has('custom_domain_shop');
            $cartUrl = $isCustomDomain
                ? (($shop->branches_enabled && ! empty($activeBranch))
                    ? route('custom-domain.branch.cart', ['branchSlug' => $activeBranch->slug, 't' => request()->query('t')])
                    : route('custom-domain.cart', ['t' => request()->query('t')]))
                : (($shop->branches_enabled && ! empty($activeBranch))
                    ? route('shop.branch.cart', ['slug' => $shop->slug, 'branchSlug' => $activeBranch->slug, 't' => request()->query('t')])
                    : route('shop.cart', ['slug' => $shop->slug, 't' => request()->query('t')]));
        @endphp
        <button onclick="window.location.href='{{ $cartUrl }}'" class="bg-white text-primary px-6 py-2 rounded-full font-bold shadow-md hover:bg-gray-100 flex items-center gap-2">
            <i class="fas fa-shopping-cart"></i>
            <span id="cart-count" class="bg-accent text-white text-xs px-2 py-0.5 rounded-full">0</span>
        </button>
    </div>

    <!-- ITEM DETAIL MODAL (BOTTOM SHEET / CENTER MODAL) -->
    @if($shop->branches_enabled && ($activeBranches ?? collect())->count() > 1 && !empty($activeBranch))
        @php
            $isCustomDomainForBranchModal = request()->attributes->has('custom_domain_shop');
        @endphp
        <div id="modal-branch-selector" class="fixed inset-0 max-w-[420px] mx-auto z-[70] hidden flex flex-col justify-end p-0">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="document.getElementById('modal-branch-selector').classList.add('hidden')"></div>
            <div class="relative bg-white w-full rounded-t-3xl p-5 pb-7 shadow-2xl space-y-3 max-h-[80vh] overflow-y-auto">
                <div class="w-12 h-1.5 bg-gray-200 rounded-full mx-auto mb-2"></div>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Pilih Outlet</h3>
                        <p class="text-xs text-gray-500">Pastikan outlet sesuai lokasi Anda sebelum memesan.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-branch-selector').classList.add('hidden')" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center hover:bg-gray-200">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
                <div class="space-y-2 pt-1">
                    @foreach($activeBranches as $branchOption)
                        @php
                            $branchOptionUrl = $isCustomDomainForBranchModal
                                ? route('custom-domain.branch.menu', ['branchSlug' => $branchOption->slug])
                                : route('shop.branch.menu', ['slug' => $shop->slug, 'branchSlug' => $branchOption->slug]);
                            $isSelectedBranch = (int) $branchOption->id === (int) $activeBranch->id;
                        @endphp
                        <a href="{{ $branchOptionUrl }}"
                           class="flex items-center justify-between gap-3 rounded-2xl border p-3.5 transition {{ $isSelectedBranch ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-primary/40 hover:bg-gray-50' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $isSelectedBranch ? 'bg-primary text-white' : 'bg-gray-100 text-gray-500' }}">
                                    <i class="fas fa-store text-sm"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-gray-900 truncate">{{ $branchOption->name }}</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $branchOption->address ?: 'Outlet aktif' }}</p>
                                </div>
                            </div>
                            @if($isSelectedBranch)
                                <span class="shrink-0 rounded-full bg-primary text-white text-[10px] font-bold px-2.5 py-0.5">Dipilih</span>
                            @else
                                <i class="fas fa-chevron-right text-xs text-gray-400 shrink-0"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div id="modal-item-detail" class="fixed inset-0 max-w-[420px] mx-auto z-50 hidden flex flex-col justify-end p-0">
        <div class="absolute inset-0 modal-overlay bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeItemDetail()"></div>
        
        <div class="relative bg-white w-full rounded-t-3xl bottom-sheet flex flex-col max-h-[90vh]">
            <div class="w-12 h-1.5 bg-gray-200 rounded-full mx-auto my-3 flex-shrink-0"></div>
            
            <div class="overflow-y-auto px-5 pb-24 hide-scroll relative">
                <!-- Close Button Inside -->
                <button onclick="closeItemDetail()" class="absolute top-2 right-5 w-8 h-8 bg-black/5 rounded-full flex items-center justify-center text-gray-700 hover:bg-black/10 transition z-10">
                    <i class="fas fa-times"></i>
                </button>

                <img id="detail-img" src="" alt="Product" class="w-full h-48 object-cover rounded-2xl mb-4 shadow-sm border border-gray-100">
                
                <h3 id="detail-name" class="font-extrabold text-2xl text-gray-800 leading-tight mb-1 pr-12">Nama Produk</h3>
                <p id="detail-desc" class="text-sm text-gray-500 mb-4 line-clamp-3">Deskripsi</p>
                <p id="detail-price" class="text-xl font-bold text-primary mb-6">Rp 0</p>

                <!-- Variasi Opsi -->
                <div id="dynamic-addons" class="mb-4"></div>

                <!-- Catatan Tambahan -->
                <div class="border-t border-gray-100 pt-4">
                    <h4 class="font-bold text-sm text-gray-800 mb-2">Catatan Tambahan</h4>
                    <textarea id="detail-notes" rows="2" class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition" placeholder="Contoh: Tanpa bawang, pisah es..."></textarea>
                </div>
            </div>

            <div class="absolute bottom-0 w-full bg-white p-4 border-t border-gray-100 shadow-[0_-4px_10px_rgba(0,0,0,0.05)]">
                <button id="add-cart-btn" onclick="confirmAddToCart()" class="w-full bg-primary text-white py-3.5 rounded-xl font-bold text-base shadow-lg hover:shadow-xl active:scale-95 transition-all">
                    Tambah ke Keranjang
                </button>
            </div>
        </div>
    </div>

    <div id="toast-container" class="fixed bottom-24 left-1/2 -translate-x-1/2 z-50 flex flex-col gap-2 w-full max-w-sm px-4 pointer-events-none"></div>

    <!-- Blocking Table Selection Modal -->
    <div id="modal-table-selector" class="fixed inset-0 max-w-[420px] mx-auto bg-black/75 z-[200] flex-col items-center justify-center p-4 backdrop-blur-md hidden w-full h-full">
        <div class="bg-white rounded-[24px] w-full max-w-[320px] text-center shadow-2xl overflow-hidden relative mx-auto mt-[20vh]">
            <div class="h-32 bg-primary relative flex items-center justify-center">
                <img src="https://images.unsplash.com/photo-1497935586351-b67a49e012bf?q=80&w=600&auto=format&fit=crop" class="absolute inset-0 w-full h-full object-cover opacity-40 mix-blend-overlay">
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/10 to-transparent"></div>
                <div class="absolute -bottom-8 w-20 h-20 bg-white rounded-full p-2.5 shadow-[0_4px_10px_rgba(0,0,0,0.1)] border-[3px] border-white z-10 flex items-center justify-center left-1/2 -translate-x-1/2">
                    <img src="{{ $shop->logo_url ? $shop->logo_url : asset('logo-oqari.webp') }}" alt="Logo" class="w-full h-full object-contain rounded-full">
                </div>
            </div>
            
            <div class="pt-12 pb-6 px-6 relative z-20">
                <button type="button" onclick="document.getElementById('modal-table-selector').classList.add('hidden')" class="absolute top-2 right-4 text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-lg"></i>
                </button>
                <h2 class="text-xl font-black text-primary mb-1 tracking-tight">Hai, Coffee Lovers!</h2>
                <p class="text-[11px] text-gray-500 mb-6 font-medium leading-relaxed px-2">Silakan masukkan nomor meja Anda untuk mulai memesan menu favoritmu.</p>
                
                <div class="text-left mb-6 relative">
                    <label class="block text-[10px] font-extrabold text-primary mb-2 uppercase tracking-widest ml-1">Nomor Meja <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i class="fas fa-chair absolute left-4 top-1/2 -translate-y-1/2 text-primary opacity-60 text-sm"></i>
                        <input type="text" id="manual-table-input" value="{{ $table ?? '' }}" placeholder="Cth: Meja 05" class="w-full bg-gray-50 border-2 border-gray-100 rounded-2xl py-3.5 pl-11 pr-4 text-sm font-extrabold text-gray-800 focus:outline-none focus:border-primary focus:bg-white transition-all shadow-inner placeholder-gray-400">
                    </div>
                </div>
                
                <button onclick="saveManualTable()" class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-3.5 rounded-2xl transition-all shadow-lg active:scale-95 flex justify-center items-center gap-2">
                    Simpan Meja <i class="fas fa-check text-xs"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Tombol Akses Dashboard (Jika Login) -->
    @auth
    <a href="{{ route('admin.dashboard') }}" class="fixed bottom-24 right-4 z-50 bg-primary text-white w-12 h-12 rounded-full flex justify-center items-center shadow-lg hover:scale-110 active:scale-95 transition-transform border-2 border-white" title="Kembali ke Dashboard">
        <i class="fas fa-home text-lg"></i>
    </a>
    @endauth

    <!-- Footer / Social Media -->
    @php
        $activeSocials = $shop->activeSocialLinks();
    @endphp
    <div class="px-4 py-8 mb-6 mt-8 flex flex-col items-center justify-center text-center opacity-85 relative z-10">
        @if(!empty($activeSocials))
        <div class="flex flex-wrap items-center justify-center gap-3 mb-4">
            @foreach($activeSocials as $key => $social)
                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" 
                   class="w-11 h-11 rounded-2xl flex items-center justify-center text-lg shadow-sm hover:scale-110 active:scale-95 transition-all border border-gray-100 bg-white"
                   style="color: {{ $social['color'] }};"
                   aria-label="{{ $social['name'] }}">
                    <i class="{{ $social['icon'] }}"></i>
                </a>
            @endforeach
        </div>
        @endif
        <p class="text-xs text-gray-400 font-medium tracking-wide">Powered by <span class="font-bold text-gray-600">Menu Oqari</span> &copy; {{ date('Y') }}</p>
    </div>

    <!-- Include Scripts -->
    <script>
        const SHOP_THEME = "{{ $shop->theme_style ?? 'list' }}";
    </script>
    @include('shop.scripts')
    <script>
        function saveManualTable() {
            const table = document.getElementById('manual-table-input').value;
            if (table) {
                const shopName = {{ Illuminate\Support\Js::from($shop->name) }};
                document.getElementById('header-table-number').textContent = 'Meja ' + table + ', ' + shopName;
                localStorage.setItem((window.SHOP_STORAGE_PREFIX || window.SHOP_SLUG || 'default') + '_table_qr', table);
                document.getElementById('modal-table-selector').classList.add('hidden');
            }
        }
    </script>
</body>
</html>
