<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageLabel }} - {{ $shop->name ?? config('app.name', 'Oqari') }}</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Favicon -->

    
    <!-- View Transitions API -->
    <meta name="view-transition" content="same-origin" />
    <style>
        body { animation: fadeIn 0.4s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
    
    <!-- Alpine JS -->
    <!-- Realtime Config -->
    <script>
        window.OQARI_REALTIME = {
            branchId: @js(app(\App\Services\BranchContext::class)->id()),
            shopId: @json(auth()->check() ? auth()->user()->shop_id : null),
            branchesEnabled: @js((bool) (auth()->user()?->shop?->branches_enabled))
        };
    </script>
    
    <!-- Vite Assets -->
    <link rel="manifest" href="/manifest.webmanifest">
    @vite(['resources/css/app.css', 'resources/js/admin/dashboard-app.js', 'resources/js/app.js'])
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
    
    <!-- Fonts (Curated Cafe & Typography Options) -->
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=Cinzel:wght@600;700;800&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,600&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Inter:wght@400;500;600;700;800&family=Lora:ital,wght@0,500;0,600;0,700;1,500&family=Montserrat:wght@400;500;600;700;800&family=Nunito:wght@400;500;600;700;800&family=Oswald:wght@500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Quicksand:wght@500;600;700&family=Space+Mono:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
    
    <!-- Auth Guard removed, using Laravel middleware instead -->
    
    <!-- Data Scripts removed -->

    <style>
        body { background-color: #ffffff; color: var(--oq-ink); }
        .hide-scroll::-webkit-scrollbar { display: none; }
        .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }
        .custom-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8f9fa; border-radius: 9999px; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .custom-scroll { scrollbar-width: thin; scrollbar-color: #cbd5e1 #f8f9fa; }
        .queue-scroll::-webkit-scrollbar { width: 5px; }
        .queue-scroll::-webkit-scrollbar-track { background: transparent; }
        .queue-scroll::-webkit-scrollbar-thumb { background: #ffd6bd; border-radius: 9999px; }
        .queue-scroll::-webkit-scrollbar-thumb:hover { background: #f9731f; }
        .queue-scroll { scrollbar-width: thin; scrollbar-color: #ffd6bd transparent; }
        [x-cloak] { display: none !important; }
        .dashed-box { background-image: url("data:image/svg+xml,%3csvg width='100%25' height='100%25' xmlns='http://www.w3.org/2000/svg'%3e%3crect width='100%25' height='100%25' fill='none' rx='16' ry='16' stroke='%23CFCFCF' stroke-width='2' stroke-dasharray='8%2c 8' stroke-dashoffset='0' stroke-linecap='square'/%3e%3c/svg%3e"); border-radius: 16px; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('vendor/xlsx/xlsx.full.min.js') }}"></script>
    <script>if (typeof XLSX === 'undefined') { document.write('<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"><\/script>'); }</script>
    <x-theme-head :shop="$shop ?? null" />
</head>
<body class="font-sans text-textdark h-screen flex overflow-hidden bg-white" x-data="dashboardApp()" @new-order-received.window="handleNewOrderFromSocket($event.detail)" @refresh-live-orders.window="fetchLiveOrders(false)">
    <div class="oq-frieze fixed inset-x-0 top-0 z-[200] pointer-events-none" aria-hidden="true"></div>
    
    <!-- Audio untuk notifikasi pesanan masuk -->
    <audio id="chime-sound" src="{{ asset('Assest/notif_orderan_masuk.mp3') }}" preload="auto"></audio>

    <x-cafe-sidebar :dashboard="true" />

    <!-- Main Content -->
    <main class="flex-grow min-w-0 min-h-0 flex flex-col h-full bg-white overflow-hidden">
        
        <!-- Top Header for Main Area -->
        <!-- Top Header for Main Area -->
        <header class="h-16 md:h-[58px] flex justify-between items-center px-4 md:px-7 shrink-0 border-b border-[#e9ebf0] bg-white relative z-50 font-['DM_Sans',sans-serif]">
            <div class="flex items-center gap-3">
                <button type="button" @click="window.innerWidth < 768 ? mobileNavOpen = !mobileNavOpen : isMinimized = !isMinimized" aria-label="Ubah ukuran sidebar" aria-controls="app-sidebar" :aria-expanded="!isMinimized" class="w-9 h-9 rounded-lg bg-gray-50 flex items-center justify-center text-gray-600 hover:bg-gray-100 transition-colors md:hidden">
                    <i class="fas fa-bars text-base"></i>
                </button>
            </div>
            
            <div class="flex items-center gap-2.5 md:gap-4 ml-auto">
                <!-- Search Bar (Sparta Figma Style with ⌘K badge) -->
                <div class="relative items-center hidden sm:flex">
                    <div class="bg-[#f8f9fa] border border-[#e9ebf0] rounded-[8px] flex items-center h-8 px-2.5 gap-2 w-56 md:w-64 focus-within:border-[#f9731f] focus-within:ring-1 focus-within:ring-[#f9731f]/20 transition-all">
                        <img src="{{ asset('images/sparta/search-icon.svg') }}" class="w-3.5 h-3.5 opacity-60" alt="">
                        <input type="text" id="global-search-input" x-model="searchQuery" placeholder="Cari menu atau pesanan…" class="bg-transparent border-0 p-0 text-[11px] text-[#111827] placeholder:text-[#7f837e] focus:ring-0 focus:outline-none w-full">
                        <kbd class="px-1.5 py-0.5 rounded bg-gray-200/60 text-[#7f837e] text-[9px] font-mono leading-none">⌘K</kbd>
                    </div>
                </div>

                <!-- Topbar Datetime (Standardized Sparta Component) -->
                <x-topbar-datetime />

                <!-- Bell Notifications -->
                <div class="relative cursor-pointer p-1.5 text-gray-500 hover:text-primary transition-colors" @click="navigateToPage('orders')" title="Pesanan Masuk">
                    <i class="fas fa-bell text-base md:text-lg"></i>
                    <template x-if="(orders || []).filter(o => o.status === 'Masuk' || o.status === 'CONFIRMED' || o.order_status === 'CONFIRMED').length > 0">
                        <span class="absolute 0 right-0 bg-[#ea580c] text-white text-[9px] font-bold w-4 h-4 flex items-center justify-center rounded-full border-2 border-white" x-text="(orders || []).filter(o => o.status === 'Masuk' || o.status === 'CONFIRMED' || o.order_status === 'CONFIRMED').length"></span>
                    </template>
                </div>
                
                <!-- User Profile -->
                <div class="relative pl-2.5 md:pl-3.5 border-l border-gray-200" x-data="{ open: false }">
                    <div @click="open = !open" @click.away="open = false" class="flex items-center gap-2 cursor-pointer group">
                        <div class="w-8 h-8 rounded-full bg-[#dce8ec] text-[#111827] flex items-center justify-center font-bold text-xs shrink-0 border border-gray-100">
                            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 2)) }}
                        </div>
                        <div class="hidden lg:flex flex-col">
                            <span class="text-xs font-semibold text-[#111827] leading-tight">{{ auth()->user()->name ?? 'Admin' }}</span>
                            <span class="text-[9px] text-[#7f837e] uppercase font-medium">{{ auth()->user()->role ?? 'Manager' }}</span>
                        </div>
                        <i class="fas fa-chevron-down text-[10px] text-gray-400 group-hover:text-primary transition-colors hidden md:block"></i>
                    </div>
                    
                    <!-- Dropdown Menu -->
                    <div x-show="open" x-cloak x-transition.opacity class="absolute right-0 mt-3 w-48 bg-white rounded-[14px] shadow-[0_10px_35px_rgba(0,0,0,0.08)] border border-line overflow-hidden z-50">
                        <div class="p-1.5">
                            <a href="{{ route('profile.edit') }}" class="w-full text-left px-3.5 py-2 rounded-[8px] text-xs font-semibold text-ink hover:bg-gray-50 hover:text-primary transition-colors flex items-center gap-2.5">
                                <i class="fas fa-user w-4 text-gray-400" aria-hidden="true"></i> Profil Saya
                            </a>
                            <div class="h-px bg-gray-100 my-1 mx-1.5"></div>
                            <button @click="logout()" class="w-full text-left px-3.5 py-2 rounded-[8px] text-xs font-bold text-red-500 hover:bg-red-50 transition-colors flex items-center gap-2.5">
                                <i class="fas fa-sign-out-alt w-4"></i> Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        @include($pageView)

        <!-- MODAL: ADD CATEGORY -->
        <div x-show="showAddCategoryModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 font-sans bg-black/40 backdrop-blur-xs" x-transition.opacity>
            <div style="max-width: 420px; width: 100%;" class="bg-white rounded-[24px] w-full max-w-md p-6 sm:p-7 shadow-[0_24px_60px_rgba(0,0,0,0.18)] relative overflow-hidden border border-[#e9ebf0] mx-auto my-auto" @click.away="showAddCategoryModal = false" x-transition>
                
                <div class="absolute top-5 right-5 z-10">
                    <button @click="showAddCategoryModal = false" class="text-gray-400 hover:text-gray-600 w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="flex items-center gap-3.5 mb-5 relative z-10">
                    <div class="w-11 h-11 rounded-[14px] bg-[#fff6f0] text-[#df5826] flex items-center justify-center text-lg shrink-0 shadow-xs">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div>
                        <h2 class="text-[18px] font-bold text-[#111827] leading-tight">Tambah Kategori</h2>
                        <p class="text-[12px] text-[#53565a]">Buat kategori menu baru untuk toko Anda</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-[11px] font-semibold text-[#53565a] mb-1.5 uppercase tracking-wider">Nama Kategori</label>
                        <input type="text" x-model="newCategoryName" @keydown.enter="saveCategory" placeholder="Contoh: Coffee, Pastry, Signature..." class="w-full bg-[#f8f9fa] border border-[#e9ebf0] rounded-[10px] px-3.5 py-2.5 text-[13px] font-medium text-[#111827] focus:bg-white focus:border-[#df5826] focus:ring-1 focus:ring-[#df5826] outline-none">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[11px] font-semibold text-[#53565a] uppercase tracking-wider">Pilih Icon Kategori (9 Pilihan)</label>
                            <span class="text-[10px] text-[#7f837e] font-medium">Tampil di Menu QR</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="item in categoryIcons" :key="item.icon">
                                <button type="button" 
                                        @click="newCategoryIcon = item.icon"
                                        :class="newCategoryIcon === item.icon ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826] ring-2 ring-[#df5826]/20 font-bold shadow-2xs' : 'border-[#e9ebf0] bg-[#f8f9fa] text-[#53565a] hover:border-gray-300 hover:bg-gray-50'"
                                        class="flex flex-col items-center justify-center p-2.5 rounded-[12px] border transition cursor-pointer relative group">
                                    <div class="w-8 h-8 rounded-[8px] flex items-center justify-center mb-1 text-base transition group-hover:scale-110"
                                         :class="newCategoryIcon === item.icon ? 'text-[#df5826]' : 'text-gray-500'">
                                        <i :class="'fas ' + item.icon"></i>
                                    </div>
                                    <span class="text-[11px] truncate w-full text-center" x-text="item.label"></span>
                                    <template x-if="newCategoryIcon === item.icon">
                                        <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#df5826]"></span>
                                    </template>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="showAddCategoryModal = false" class="px-4 py-2.5 bg-white border border-[#e9ebf0] text-[#53565a] hover:bg-gray-50 rounded-[10px] text-[13px] font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="saveCategory" class="px-5 py-2.5 bg-[#df5826] text-white rounded-[10px] text-[13px] font-semibold hover:bg-[#c94d00] transition flex items-center justify-center gap-2 cursor-pointer shadow-xs">
                        <i class="fas fa-save"></i>
                        <span>Simpan Kategori</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: MANAGE CATEGORIES (Kelola Kategori) - Perfectly Centered & Compact Desktop View -->
        <div x-show="showManageCategoryModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 font-sans bg-black/50 backdrop-blur-xs" x-transition.opacity>
            <div style="max-width: 520px; width: 100%;" class="bg-white rounded-[24px] w-full max-w-lg p-6 sm:p-7 shadow-[0_25px_60px_-15px_rgba(0,0,0,0.22)] relative overflow-hidden border border-[#e9ebf0] max-h-[85vh] flex flex-col mx-auto my-auto" @click.away="showManageCategoryModal = false" x-transition>
                
                <!-- Close Button -->
                <div class="absolute top-5 right-5 z-10">
                    <button type="button" @click="showManageCategoryModal = false" class="text-gray-400 hover:text-gray-600 w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition cursor-pointer">
                        <i class="fas fa-times text-sm"></i>
                    </button>
                </div>

                <!-- Header -->
                <div class="flex items-center gap-3.5 mb-5 shrink-0">
                    <div class="w-11 h-11 rounded-[14px] bg-[#fff6f0] text-[#df5826] flex items-center justify-center text-lg shrink-0 shadow-xs border border-[#ffdec9]">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-[18px] font-bold text-[#111827] leading-tight">Kelola Kategori Menu</h2>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#fff6f0] text-[#df5826] border border-[#ffdec9]" x-text="(categories ? categories.length : 0) + ' kategori'"></span>
                        </div>
                        <p class="text-[12px] text-[#53565a] mt-0.5">Ubah nama atau hapus kategori toko Anda dengan mudah.</p>
                    </div>
                </div>

                <!-- Quick Add Category Box Inside Manager -->
                <div class="mb-4 p-3.5 bg-gradient-to-br from-[#fafbfc] to-[#fff8f5] rounded-[16px] border border-[#fed7c3] shadow-2xs shrink-0">
                    <label class="block text-[11px] font-bold text-[#111827] mb-2 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-plus-circle text-[#df5826]"></i>
                        <span>Tambah Kategori Baru</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="text" 
                               x-model="newCategoryName" 
                               @keydown.enter="saveCategory" 
                               placeholder="Ketik nama kategori baru..." 
                               class="flex-grow bg-white border border-[#e5e7eb] focus:border-[#df5826] focus:ring-2 focus:ring-[#df5826]/10 rounded-[10px] px-3.5 py-2 text-[12px] text-[#111827] placeholder:text-[#9ca3af] outline-none transition">
                        <button type="button" 
                                @click="saveCategory" 
                                :disabled="!newCategoryName.trim()"
                                class="px-4 py-2 bg-[#df5826] hover:bg-[#c94d00] active:scale-[0.98] text-white rounded-[10px] text-[12px] font-bold transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50 shadow-xs shrink-0">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Tambah</span>
                        </button>
                    </div>
                </div>

                <!-- Category List Header -->
                <div class="flex items-center justify-between pb-2 px-1 text-[11px] font-semibold text-[#7f837e] uppercase tracking-wider border-b border-[#f1f3f5] shrink-0 mb-2">
                    <span>Nama Kategori</span>
                    <span>Tindakan</span>
                </div>

                <!-- Category List (Scrollable) -->
                <div class="flex-grow overflow-y-auto pr-1 space-y-2 custom-scroll min-h-[160px] max-h-[300px]">
                    <template x-for="cat in categories" :key="cat.id">
                        <div class="p-3 bg-white rounded-[14px] border border-[#e9ebf0] hover:border-[#df5826]/40 hover:shadow-2xs transition-all">
                            <!-- View Mode -->
                            <template x-if="editingCategoryId !== cat.id">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-[10px] bg-[#fff6f0] border border-[#ffdec9] flex items-center justify-center text-[#df5826] shrink-0">
                                            <i :class="'fas ' + (cat.icon || 'fa-utensils') + ' text-xs'"></i>
                                        </div>
                                        <div class="truncate">
                                            <p class="text-[13px] font-bold text-[#111827] truncate" x-text="cat.name"></p>
                                            <p class="text-[11px] text-[#7f837e] flex items-center gap-1 mt-0.5">
                                                <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span x-text="(menuItems.filter(i => i.categoryId == cat.id || String(i.categoryName).toLowerCase() == String(cat.name).toLowerCase()).length) + ' menu terdaftar'"></span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button" 
                                                @click="startEditCategory(cat)" 
                                                class="w-8 h-8 rounded-[9px] bg-white border border-[#e9ebf0] hover:border-[#df5826] hover:bg-[#fff6f0] text-gray-500 hover:text-[#df5826] flex items-center justify-center transition cursor-pointer shadow-2xs" 
                                                title="Edit nama & icon kategori">
                                            <i class="fas fa-pen text-xs"></i>
                                        </button>
                                        <button type="button" 
                                                @click="deleteCategory(cat.id, cat.name)" 
                                                class="w-8 h-8 rounded-[9px] bg-white border border-[#e9ebf0] hover:border-red-400 hover:bg-red-50 text-gray-400 hover:text-red-500 flex items-center justify-center transition cursor-pointer shadow-2xs" 
                                                title="Hapus kategori">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>

                            <!-- Edit/Rename Mode -->
                            <template x-if="editingCategoryId === cat.id">
                                <div class="space-y-2.5 p-2 bg-[#fbfcfd] rounded-[12px] border border-[#df5826]/30">
                                    <div class="flex items-center justify-between text-[11px] font-semibold text-[#53565a]">
                                        <span class="flex items-center gap-1"><i class="fas fa-pen-to-square text-[#df5826]"></i> Edit Kategori & Icon</span>
                                        <span class="text-[10px] text-[#7f837e] font-mono">↵ Enter untuk simpan</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="text" 
                                               x-model="editingCategoryName" 
                                               @keydown.enter.prevent="updateCategory(cat.id)"
                                               class="flex-grow bg-white border border-[#df5826] focus:ring-1 focus:ring-[#df5826] rounded-[9px] px-3 py-1.5 text-[12px] text-[#111827] outline-none font-medium">
                                        <button type="button" 
                                                @click="cancelEditCategory()" 
                                                class="px-2.5 py-1.5 bg-white border border-[#e9ebf0] text-gray-600 rounded-[9px] text-[11px] font-medium hover:bg-gray-50 transition cursor-pointer">
                                            Batal
                                        </button>
                                        <button type="button" 
                                                @click="updateCategory(cat.id)" 
                                                :disabled="isSavingCategoryAction || !editingCategoryName.trim()"
                                                class="px-3.5 py-1.5 bg-[#df5826] hover:bg-[#c94d00] active:scale-[0.98] text-white rounded-[9px] text-[11px] font-bold transition flex items-center gap-1 cursor-pointer disabled:opacity-50 shadow-2xs">
                                            <i :class="isSavingCategoryAction ? 'fas fa-spinner fa-spin' : 'fas fa-check text-xs'"></i>
                                            <span>Simpan</span>
                                        </button>
                                    </div>

                                    <!-- 9 Curated Category Icons Selector -->
                                    <div class="pt-1 border-t border-[#f1f3f5]">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label class="text-[10px] font-semibold text-[#53565a] uppercase">Pilih Icon (9 Pilihan):</label>
                                            <span class="text-[10px] text-[#df5826] font-semibold flex items-center gap-1">
                                                <i :class="'fas ' + editingCategoryIcon"></i>
                                                <span x-text="(categoryIcons.find(i => i.icon === editingCategoryIcon) || {}).label || 'Dipilih'"></span>
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-5 sm:grid-cols-9 gap-1.5 sm:gap-1">
                                            <template x-for="item in categoryIcons" :key="item.icon">
                                                <button type="button"
                                                        @click="editingCategoryIcon = item.icon"
                                                        :title="item.label"
                                                        :class="editingCategoryIcon === item.icon ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826] ring-1 ring-[#df5826] shadow-2xs font-bold' : 'border-gray-200 bg-white text-gray-500 hover:border-gray-300 hover:bg-gray-50'"
                                                        class="h-7 rounded-[7px] border flex items-center justify-center transition cursor-pointer text-xs">
                                                    <i :class="'fas ' + item.icon"></i>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="categories.length === 0">
                        <div class="py-10 text-center text-gray-400 text-xs">
                            <div class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-2 text-gray-300">
                                <i class="fas fa-folder-open text-base"></i>
                            </div>
                            <p class="font-medium text-gray-500">Belum ada kategori yang dibuat.</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Ketik nama di atas untuk membuat kategori pertama.</p>
                        </div>
                    </template>
                </div>

                <!-- Footer -->
                <div class="mt-4 pt-3.5 border-t border-[#e9ebf0] flex items-center justify-between shrink-0">
                    <span class="text-[11px] text-[#7f837e]">Perubahan langsung disimpan ke toko</span>
                    <button type="button" @click="showManageCategoryModal = false" class="px-5 py-2 bg-white border border-[#e9ebf0] hover:border-gray-300 text-[#111827] hover:bg-gray-50 rounded-[10px] text-[12px] font-semibold transition cursor-pointer shadow-2xs">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: ADD TABLE -->
        <div x-show="showAddTableModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-primary/40 backdrop-blur-sm" x-transition.opacity>
            <div class="bg-white rounded-[24px] w-full max-w-[420px] p-8 shadow-[0_20px_60px_rgba(30,90,122,0.15)] relative overflow-hidden" @click.away="showAddTableModal = false" x-transition>
                
                <!-- Decorative Circle -->
                <div class="absolute -top-16 -right-16 w-32 h-32 bg-ivory rounded-full pointer-events-none"></div>
                <div class="absolute top-4 right-4 z-10">
                    <button @click="showAddTableModal = false" class="text-muted hover:text-ink bg-ivory hover:bg-line transition-colors w-8 h-8 flex items-center justify-center rounded-full">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="flex items-center gap-4 mb-6 relative z-10">
                    <div class="w-12 h-12 rounded-full bg-brand-100 text-primary flex items-center justify-center text-xl shrink-0">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <div>
                        <h3 class="text-[24px] font-bold text-primary leading-tight" style="font-family: var(--oq-font-heading);">Tambah Meja Baru</h3>
                        <p class="text-[13px] text-muted">Buat QR code instan untuk meja baru.</p>
                    </div>
                </div>

                <div class="mb-8 relative z-10">
                    <label class="block text-[12px] font-bold text-muted mb-2 uppercase tracking-widest">Nama / Nomor Meja</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-hashtag text-brand-200"></i>
                        </div>
                        <input x-ref="tableInput" type="text" x-model="newTableId" @keydown.enter="addTableFromModal" placeholder="Misal: Meja 07" class="w-full bg-ivory border border-line rounded-[16px] pl-10 pr-4 py-3.5 text-[15px] font-bold text-ink placeholder:font-medium placeholder:text-brand-200 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all shadow-[inset_0_2px_4px_rgba(0,0,0,0.02)]">
                    </div>
                </div>

                <div class="flex gap-3 relative z-10">
                    <button @click="showAddTableModal = false" class="w-1/3 py-3.5 rounded-[14px] text-[14px] font-bold text-muted bg-white border border-line hover:bg-ivory transition-colors text-center">Batal</button>
                    <button @click="addTableFromModal" class="flex-grow py-3.5 rounded-[14px] text-[14px] font-bold bg-primary text-white shadow-[0_4px_12px_rgba(30,90,122,0.2)] hover:bg-primary-dark hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                        Generate QR <i class="fas fa-arrow-right text-[12px]"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: RESET QR CONFIRM -->
        <div x-show="showResetQRModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-primary/40 backdrop-blur-sm" x-transition.opacity>
            <div class="bg-white rounded-[24px] w-full max-w-[400px] p-8 shadow-[0_20px_60px_rgba(30,90,122,0.15)] relative overflow-hidden" @click.away="showResetQRModal = false" x-transition>
                <div class="absolute -top-16 -right-16 w-32 h-32 bg-gold-600/10 rounded-full blur-2xl"></div>
                <div class="absolute -bottom-16 -left-16 w-32 h-32 bg-primary/5 rounded-full blur-2xl"></div>
                
                <div class="relative z-10 flex flex-col items-center text-center">
                    <div class="w-16 h-16 bg-gold-600/10 text-gold-600 rounded-full flex items-center justify-center text-2xl mb-4 border-4 border-white shadow-sm">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 class="text-[22px] font-bold text-primary mb-2" style="font-family: var(--oq-font-heading);">Reset QR Code?</h3>
                    <p class="text-[14px] text-muted leading-relaxed mb-6">Yakin ingin mereset/mengganti URL QR Code untuk <strong class="text-ink" x-text="qrTableToReset?.id"></strong>? <br> <span class="text-red-500 font-medium">URL lama tidak akan bisa diakses lagi.</span></p>
                    
                    <div class="flex gap-3 w-full">
                        <button @click="showResetQRModal = false" class="w-1/2 py-3 rounded-[14px] text-[14px] font-bold text-muted bg-ivory hover:bg-line transition-colors">Batal</button>
                        <button @click="confirmResetQR" :disabled="isResettingQR" class="w-1/2 py-3 rounded-[14px] text-[14px] font-bold bg-gold-600 text-white shadow-sm hover:bg-[#b8662a] transition-all flex items-center justify-center gap-2 disabled:opacity-70">
                            <i class="fas fa-spinner fa-spin" x-show="isResettingQR" x-cloak></i>
                            <span x-show="!isResettingQR">Ya, Reset</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: ORDER DETAIL (Redesigned Sparta Style) -->
        <div x-show="showOrderDetailModal" x-cloak class="fixed inset-0 z-[200] flex items-center justify-center p-4 font-sans bg-black/40 backdrop-blur-xs" x-transition.opacity>
            <!-- Backdrop -->
            <div @click="showOrderDetailModal = false" class="absolute inset-0"></div>
            
            <!-- Modal Content -->
            <div class="relative bg-white w-full sm:w-[500px] rounded-[24px] shadow-[0_25px_60px_-15px_rgba(0,0,0,0.22)] flex flex-col border border-[#e9ebf0] overflow-hidden mx-auto my-auto" 
                 @keydown.escape.window="showOrderDetailModal = false" 
                 x-show="selectedOrder"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-95">

                <!-- Header -->
                <div class="p-5 sm:p-6 bg-white border-b border-[#f0f0ee] flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-[14px] bg-[#fff6f0] border border-[#ffdec9] text-[#df5826] flex items-center justify-center text-lg shrink-0 shadow-2xs">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div>
                            <h2 class="text-[17px] font-bold text-[#111827] leading-tight flex items-center gap-1.5">
                                <span>Detail Pesanan</span>
                                <span class="text-[#df5826]" x-text="'#' + (selectedOrder ? selectedOrder.id : '')"></span>
                            </h2>
                            <p class="text-[11.5px] text-[#7f837e] flex items-center gap-1.5 mt-0.5">
                                <i class="far fa-clock text-[10.5px]"></i>
                                <span x-text="selectedOrder ? formatOrderTime(selectedOrder.time) : ''"></span>
                            </p>
                        </div>
                    </div>

                    <button type="button" 
                            @click="showOrderDetailModal = false" 
                            class="w-8 h-8 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer"
                            title="Tutup Modal">
                        <i class="fas fa-times text-sm"></i>
                    </button>
                </div>

                <!-- Customer & Fulfillment Card -->
                <div class="p-5 sm:p-6 pb-2 bg-white flex flex-col gap-3">
                    <div class="bg-[#fafaf9] rounded-[14px] p-3.5 border border-[#e9ebf0] flex items-center justify-between">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-[10px] bg-white border border-[#e6e5e0] text-[#df5826] flex items-center justify-center text-sm shrink-0 shadow-2xs">
                                <i class="far fa-user"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-[13.5px] font-bold text-[#111827] truncate leading-tight" x-text="selectedOrder?.customer || 'Walk-in Customer'"></h3>
                                <p class="text-[11px] text-[#7f837e] mt-0.5 truncate" x-text="(selectedOrder?.type || 'Takeaway') + ((selectedOrder?.type === 'Dine-in' || selectedOrder?.type === 'Dine In') && selectedOrder?.table && selectedOrder.table !== '-' && selectedOrder.table !== 'TA' ? ' (' + selectedOrder.table + ')' : '')"></p>
                            </div>
                        </div>

                        <!-- Fulfillment Pill -->
                        <span class="px-2.5 py-1 rounded-[8px] text-[10.5px] font-bold border shadow-2xs flex items-center gap-1.5 shrink-0"
                              :class="selectedOrder?.type === 'Delivery' ? 'bg-[#eff6ff] text-[#1d4ed8] border-[#bfdbfe]' : (selectedOrder?.type === 'Takeaway' ? 'bg-[#fff6f0] text-[#df5826] border-[#ffdec9]' : 'bg-[#eafbf2] text-[#00643b] border-[#a6f0c6]')">
                            <i :class="selectedOrder?.type === 'Delivery' ? 'fas fa-truck' : (selectedOrder?.type === 'Takeaway' ? 'fas fa-bag-shopping' : 'fas fa-utensils')" class="text-[10px]"></i>
                            <span x-text="selectedOrder?.type || 'Dine In'"></span>
                        </span>
                    </div>

                    <!-- Section Title -->
                    <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#7f837e] px-1 pt-1">
                        <span>Daftar Menu</span>
                        <span x-text="(selectedOrder?.items ? selectedOrder.items.length : 0) + ' Item'"></span>
                    </div>
                </div>

                <!-- Items Scrollable List -->
                <div class="px-5 sm:px-6 py-2 flex-grow overflow-y-auto max-h-[35vh] custom-scroll space-y-2 bg-white">
                    <template x-for="(item, idx) in selectedOrder?.items" :key="idx">
                        <div class="p-2.5 rounded-[12px] border border-[#f0f0ee] bg-white hover:border-[#df5826]/30 transition flex items-center gap-3">
                            <!-- Thumbnail / Icon -->
                            <div class="w-10 h-10 rounded-[10px] bg-[#f8f9fa] border border-[#e9ebf0] overflow-hidden shrink-0 flex items-center justify-center">
                                <img x-show="item.image" :src="item.image" class="w-full h-full object-cover">
                                <span x-show="!item.image" class="text-[11px] font-bold text-[#df5826]" x-text="(item.name || 'M').substring(0, 2).toUpperCase()"></span>
                            </div>

                            <!-- Details -->
                            <div class="flex-grow min-w-0">
                                <h4 class="text-[13px] font-bold text-[#111827] truncate leading-tight" x-text="item.name"></h4>
                                <p x-show="item.notes" class="text-[10.5px] text-[#df5826] font-medium flex items-center gap-1 mt-0.5">
                                    <i class="fas fa-comment-dots text-[9px]"></i>
                                    <span x-text="item.notes"></span>
                                </p>
                            </div>

                            <!-- Qty & Price -->
                            <div class="text-[11.5px] font-bold text-[#7f837e] px-2 py-0.5 bg-gray-100 rounded-[6px] shrink-0" x-text="item.qty + 'x'"></div>
                            <div class="text-[13px] font-extrabold text-[#111827] w-24 text-right shrink-0" x-text="formatRp(item.price * item.qty)"></div>
                        </div>
                    </template>
                </div>

                <!-- Total & Payment Summary -->
                <div class="px-5 sm:px-6 py-3.5 bg-[#fafaf9] border-t border-[#e9ebf0] flex items-center justify-between">
                    <div>
                        <p class="text-[10.5px] uppercase font-bold text-[#7f837e] tracking-wider mb-0.5">Total Harga</p>
                        <p class="text-[20px] font-extrabold text-[#df5826] leading-none" x-text="selectedOrder ? formatRp(selectedOrder.total) : '0'"></p>
                    </div>

                    <!-- Payment Status Badge -->
                    <div class="bg-white rounded-[10px] px-3 py-1.5 flex items-center gap-2 border border-[#e9ebf0] shadow-2xs">
                        <div class="w-5 h-5 rounded-full flex items-center justify-center text-[10px]"
                             :class="(selectedOrder?.payment_status === 'PAID' || selectedOrder?.status === 'COMPLETED' || selectedOrder?.order_status === 'COMPLETED') ? 'bg-[#00643b] text-white' : 'bg-[#df5826] text-white'">
                            <i :class="(selectedOrder?.payment_status === 'PAID' || selectedOrder?.status === 'COMPLETED' || selectedOrder?.order_status === 'COMPLETED') ? 'fas fa-check' : 'fas fa-clock'"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-[#111827] leading-none mb-0.5" x-text="(selectedOrder?.payment_status === 'PAID' || selectedOrder?.status === 'COMPLETED') ? 'Pembayaran Lunas' : 'Belum Lunas'"></p>
                            <p class="text-[9.5px] font-medium text-[#7f837e] leading-none" x-text="selectedOrder?.payment_method || 'QRIS / Online'"></p>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="p-4 sm:p-5 bg-white border-t border-[#e9ebf0] flex items-center gap-3 shrink-0">
                    <button type="button" 
                            @click="showOrderDetailModal = false" 
                            class="w-1/3 py-2.5 px-4 rounded-[12px] text-[13px] font-semibold text-[#53565a] bg-white border border-[#e9ebf0] hover:bg-gray-50 hover:text-[#111827] transition cursor-pointer text-center">
                        Tutup
                    </button>
                    <button type="button" 
                            @click="printReceiptSilently('/admin/api/orders/' + selectedOrder.id + '/print')" 
                            class="w-2/3 py-2.5 px-4 rounded-[12px] text-[13px] font-bold bg-[#df5826] hover:bg-[#c94d00] active:scale-[0.98] text-white shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fas fa-print text-xs"></i>
                        <span>Cetak Struk</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: INCOMING ORDER ALERT -->
        <div x-show="activeIncomingOrder" 
             x-cloak 
             @keydown.escape.window="if (activeIncomingOrder) autoCloseOrder()"
             class="fixed inset-0 z-[200] flex items-center justify-center p-4 font-sans sm:items-center sm:p-0">
            <!-- Backdrop (Clicking outside safely dismisses popup to waiting list) -->
            <div @click="autoCloseOrder()" class="absolute inset-0 bg-black/40 backdrop-blur-xs transition-opacity cursor-pointer"></div>
            
            <!-- Modal Content -->
            <div class="relative z-10 bg-white w-full sm:w-[500px] rounded-[24px] shadow-[0_25px_60px_-15px_rgba(0,0,0,0.22)] flex flex-col border border-[#e9ebf0] overflow-hidden mx-auto my-auto"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-95">

                <!-- Header: Bell Icon, Title, Timer, and Close (X) Button -->
                <div class="p-5 sm:p-6 bg-white border-b border-[#e9ebf0] flex justify-between items-center">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-[14px] bg-[#fff6f0] border border-[#fbd4c0] text-[#df5826] flex items-center justify-center shadow-2xs shrink-0">
                            <i class="fas fa-bell text-lg animate-pulse"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#df5826] animate-ping"></span>
                                <h2 class="text-[17px] font-extrabold text-[#111827] leading-tight">Pesanan Baru Masuk!</h2>
                            </div>
                            <p class="text-[12px] text-[#7f837e] mt-0.5">Baru saja diterima</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2.5">
                        <!-- Timer Badge -->
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-[10px] text-[13px] font-mono font-bold shrink-0 transition-colors"
                             :class="{
                                'bg-[#f4f4f5] text-gray-700 border border-gray-200': incomingTimer > 15,
                                'bg-red-50 text-red-600 border border-red-200 animate-pulse': incomingTimer <= 15
                             }">
                            <i class="far fa-clock text-xs"></i>
                            <span x-text="formatTime(incomingTimer)"></span>
                        </div>

                        <!-- Close (X) Button -->
                        <button type="button" 
                                @click="autoCloseOrder()" 
                                class="w-8 h-8 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer"
                                title="Tutup ke Daftar Tunggu">
                            <i class="fas fa-times text-sm"></i>
                        </button>
                    </div>
                </div>

                <!-- Body -->
                <div class="p-5 sm:p-6 bg-[#fafaf9] space-y-4">
                    <!-- Queue info -->
                    <div x-show="incomingOrderQueue.length > 0" class="bg-amber-50 text-amber-700 border border-amber-200 text-[12px] font-bold py-1.5 px-3 rounded-[10px] text-center">
                        <span x-text="incomingOrderQueue.length"></span> pesanan lain menunggu antrean
                    </div>

                    <!-- Order Card -->
                    <div class="bg-white rounded-[16px] p-4 border border-[#e9ebf0] shadow-2xs space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-[12px] bg-[#f4f4f5] border border-gray-100 flex items-center justify-center text-gray-600 shrink-0">
                                    <i :class="activeIncomingOrder?.type === 'Dine In' ? 'fas fa-utensils' : 'fas fa-shopping-bag'" class="text-sm"></i>
                                </div>
                                <div>
                                    <h3 class="text-[16px] font-extrabold text-[#111827]">
                                        Pesanan #<span x-text="activeIncomingOrder?.id"></span>
                                    </h3>
                                    <p class="text-[12px] text-[#7f837e]">
                                        <span x-text="activeIncomingOrder?.type || 'Takeaway'"></span> • <span x-text="activeIncomingOrder?.customer || 'Walk-in Customer'"></span>
                                    </p>
                                </div>
                            </div>

                            <span class="px-2.5 py-1 rounded-[8px] text-[11px] font-bold bg-[#f4f4f5] text-gray-700 border border-gray-200" x-text="formatTableDisplay(activeIncomingOrder?.table)"></span>
                        </div>

                        <!-- Items List -->
                        <div class="border-t border-dashed border-[#e9ebf0] pt-3 max-h-[28vh] overflow-y-auto space-y-2">
                            <template x-for="(item, idx) in activeIncomingOrder?.items" :key="idx">
                                <div class="flex items-center justify-between gap-3 text-[13px]">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-[8px] bg-[#f4f4f5] border border-gray-100 overflow-hidden shrink-0 flex items-center justify-center text-[10px] font-bold text-[#df5826]">
                                            <template x-if="item.image">
                                                <img :src="item.image" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!item.image">
                                                <span x-text="(item.name || 'M').substring(0, 2).toUpperCase()"></span>
                                            </template>
                                        </div>
                                        <span class="font-semibold text-gray-800 truncate" x-text="item.name"></span>
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <span class="text-xs font-bold text-gray-400" x-text="(item.qty || item.quantity || 1) + 'x'"></span>
                                        <span class="font-bold text-[#111827] text-xs w-20 text-right" x-text="formatRp(item.price * (item.qty || item.quantity || 1))"></span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Total & Payment Badge -->
                        <div class="border-t border-[#e9ebf0] pt-3 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#7f837e] block">Total Pesanan</span>
                                <span class="text-[20px] font-extrabold text-[#111827]" x-text="activeIncomingOrder ? formatRp(activeIncomingOrder.total) : 'Rp 0'"></span>
                            </div>

                            <div class="flex items-center gap-2 bg-[#f0fdf4] border border-[#bbf7d0] rounded-[10px] px-3 py-1.5 text-[#166534]">
                                <i class="fas fa-check-circle text-xs"></i>
                                <span class="text-[11px] font-bold">Lunas (QRIS)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="p-5 sm:p-6 bg-white border-t border-[#e9ebf0]">
                    <!-- State: Confirm Reject -->
                    <div x-show="incomingOrderState === 'reject_confirm'" class="flex flex-col gap-3">
                        <p class="text-center text-[14px] font-bold text-gray-800">Tolak pesanan #<span x-text="activeIncomingOrder?.id"></span>?</p>
                        <div class="flex gap-3">
                            <button type="button" @click="incomingOrderState = 'new'" class="flex-1 py-3 rounded-[12px] font-bold text-[13px] bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition cursor-pointer">Batal</button>
                            <button type="button" @click="confirmRejectOrder(false)" class="flex-1 py-3 rounded-[12px] font-bold text-[13px] bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 transition cursor-pointer">Ya, Tolak Pesanan</button>
                        </div>
                    </div>

                    <!-- State: New/Normal -->
                    <div x-show="incomingOrderState === 'new'" class="flex gap-3">
                        <button type="button" 
                                @click="incomingOrderState = 'reject_confirm'" 
                                class="w-[130px] shrink-0 py-3.5 rounded-[12px] font-bold text-[13px] bg-white border border-gray-200 text-gray-500 hover:text-red-600 hover:border-red-200 hover:bg-red-50 transition cursor-pointer">
                            Tolak Pesanan
                        </button>
                        <button type="button" 
                                @click="acceptOrder()" 
                                class="flex-1 py-3.5 rounded-[12px] font-bold text-[14px] bg-[#1a4d66] hover:bg-[#143d52] active:scale-[0.98] text-white transition flex items-center justify-center gap-2 shadow-xs cursor-pointer">
                            <i class="fas fa-coffee text-xs"></i>
                            <span>Terima & Siapkan</span>
                        </button>
                    </div>

                    <!-- State: Accepting -->
                    <div x-show="incomingOrderState === 'accepting'" class="flex justify-center items-center py-3">
                        <i class="fas fa-spinner fa-spin text-[#1a4d66] text-xl"></i>
                        <span class="ml-2.5 font-bold text-[14px] text-[#1a4d66]">Menerima pesanan...</span>
                    </div>

                    <!-- State: Accepted -->
                    <div x-show="incomingOrderState === 'accepted'" class="flex flex-col justify-center items-center py-1">
                        <div class="w-9 h-9 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center mb-1">
                            <i class="fas fa-check text-base"></i>
                        </div>
                        <span class="font-extrabold text-[14px] text-emerald-700">Pesanan Diterima!</span>
                        <span class="text-[12px] text-[#7f837e]">Sedang disiapkan dapur...</span>
                    </div>
                    
                    <!-- State: Rejected -->
                    <div x-show="incomingOrderState === 'rejected'" class="flex flex-col justify-center items-center py-1">
                        <div class="w-9 h-9 bg-red-50 text-red-600 rounded-full flex items-center justify-center mb-1">
                            <i class="fas fa-times text-base"></i>
                        </div>
                        <span class="font-extrabold text-[14px] text-red-600">Pesanan Ditolak</span>
                    </div>

                    <!-- Timeout Notice (Accurate copy) -->
                    <div class="text-center mt-3" x-show="['new', 'reject_confirm'].includes(incomingOrderState)">
                        <p class="text-[11.5px] font-medium text-[#7f837e] flex items-center justify-center gap-1.5">
                            <i class="far fa-clock text-xs"></i> 
                            <span>Pop-up otomatis ditutup ke daftar antrean dalam <strong x-text="incomingTimer" class="font-mono text-gray-800"></strong> detik</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <script>
        window.INITIAL_DATA = {
            shop: {{ Illuminate\Support\Js::from($dashboardShop) }},
            user: {{ Illuminate\Support\Js::from(auth()->user()->only(['id', 'name', 'email', 'role'])) }},
            currentUserId: {{ auth()->id() ?? 0 }},
            permissions: {{ Illuminate\Support\Js::from(auth()->user()->effectivePermissions()) }},
            pages: {{ Illuminate\Support\Js::from($pageLinks) }},
            page: @js($page),
            categories: @json($categories ?? []),
            tables: @json($tables ?? []),
            shopProducts: {{ Illuminate\Support\Js::from($shopProducts ?? []) }},
            modifierGroups: {{ Illuminate\Support\Js::from($modifierGroups ?? []) }},
            stockUnits: {{ Illuminate\Support\Js::from(array_merge(config('inventory.units'), $shop->custom_units ?? [])) }},
            isBranchMode: @js((bool) app(\App\Services\BranchContext::class)->id()),
            activeBranchName: @js(app(\App\Services\BranchContext::class)->branch()?->name),
            canManageVouchers: @js(auth()->check() && auth()->user()->role === 'owner'),
            canManagePayments: @js(auth()->check() && auth()->user()->can('manage-payments')),
            shopBranches: @js($shop ? $shop->branches()->where('is_active', true)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'is_primary']) : []),
            inventorySubTab: @js(in_array(request('subtab'), ['materials', 'mutations', 'opname'], true) ? request('subtab') : (old('location') || old('count_date') ? 'opname' : 'materials')),
            csrfToken: '{{ csrf_token() }}',
            shiftDefaults: {
                currentMatrixMonth: '{{ now(config('attendance.timezone'))->format('Y-m') }}',
                currentMatrixMonthLabel: '{{ now(config('attendance.timezone'))->locale('id')->translatedFormat('F Y') }}',
                shiftDate: '{{ now(config('attendance.timezone'))->format('Y-m-d') }}',
                shiftTodayDate: '{{ now(config('attendance.timezone'))->format('Y-m-d') }}',
                shiftTimezone: '{{ config('attendance.timezone') }}',
            },
            routes: {
                menuTemplateExcel: '{{ route('admin.menu.template.excel') }}',
                ordersIndex: '{{ route('admin.orders.index') }}',
                confirmStaticQrisBase: '{{ route('admin.pos.qris.confirm', ['order' => '__ORDER__'], false) }}',
                logout: '{{ route('logout') }}',
                shiftsReplicate: '{{ route('admin.shifts.replicate', [], false) }}',
                logsIndex: '{{ route('admin.logs.index', [], false) }}',
            },
        };
    </script>

    <!-- MODAL TAMBAH / EDIT VOUCHER PROMO -->
    <div x-show="voucherModal.show" x-cloak class="fixed inset-0 z-[9990] flex items-center justify-center p-4">
        <div x-show="voucherModal.show" x-transition.opacity class="absolute inset-0 bg-ink/60 backdrop-blur-sm" @click="voucherModal.show = false"></div>

        <div x-show="voucherModal.show"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-white rounded-[24px] border border-line w-full max-w-lg shadow-2xl relative z-10 overflow-hidden flex flex-col max-h-[92vh]">

            <div class="p-5 border-b border-line flex items-center justify-between bg-ivory/50">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                        <i class="fas fa-ticket-alt"></i>
                    </span>
                    <div>
                        <h3 class="font-bold text-base text-ink" x-text="voucherModal.isEdit ? 'Edit Voucher Promo' : 'Buat Voucher Promo Baru'"></h3>
                        <p class="text-xs text-muted">Atur kode kupon dan aturan diskon untuk pelanggan.</p>
                    </div>
                </div>
                <button type="button" @click="voucherModal.show = false" class="w-8 h-8 flex items-center justify-center text-muted hover:text-ink rounded-full transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form @submit.prevent="saveVoucher" class="p-6 overflow-y-auto space-y-4 text-xs">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-ink mb-1.5">Kode Voucher (Unik) *</label>
                        <input type="text" x-model="voucherModal.code" @input="voucherModal.code = voucherModal.code.toUpperCase().replace(/\s+/g, '')"
                            class="w-full border border-line rounded-xl px-3.5 py-2.5 font-mono uppercase font-black text-sm tracking-wider focus:border-primary focus:outline-none"
                            placeholder="MISAL: HEMAT20" required>
                    </div>
                    <div>
                        <label class="block font-bold text-ink mb-1.5">Nama / Keterangan Promo *</label>
                        <input type="text" x-model="voucherModal.name"
                            class="w-full border border-line rounded-xl px-3.5 py-2.5 focus:border-primary focus:outline-none"
                            placeholder="Contoh: Promo Tanggal Muda" required>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-ink mb-1.5">Tipe & Besaran Diskon *</label>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <button type="button" @click="voucherModal.discount_type = 'percentage'"
                            :class="voucherModal.discount_type === 'percentage' ? 'border-primary bg-primary/10 text-primary font-bold' : 'border-line bg-ivory/40 text-muted font-medium'"
                            class="py-2 rounded-xl border transition flex items-center justify-center gap-1.5">
                            <i class="fas fa-percent text-xs"></i>
                            <span>Persentase (%)</span>
                        </button>
                        <button type="button" @click="voucherModal.discount_type = 'fixed'"
                            :class="voucherModal.discount_type === 'fixed' ? 'border-primary bg-primary/10 text-primary font-bold' : 'border-line bg-ivory/40 text-muted font-medium'"
                            class="py-2 rounded-xl border transition flex items-center justify-center gap-1.5">
                            <i class="fas fa-coins text-xs"></i>
                            <span>Nominal Tetap (Rp)</span>
                        </button>
                    </div>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted font-bold"
                              x-text="voucherModal.discount_type === 'percentage' ? '%' : 'Rp'"></span>
                        <input type="number" x-model.number="voucherModal.discount_value" :min="0.1" :max="voucherModal.discount_type === 'percentage' ? 100 : 10000000" step="any"
                            class="w-full pl-10 pr-4 py-2.5 border border-line rounded-xl font-bold focus:border-primary focus:outline-none"
                            :placeholder="voucherModal.discount_type === 'percentage' ? 'Besaran persen, misal: 20' : 'Nominal rupiah, misal: 15000'" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div x-show="voucherModal.discount_type === 'percentage'">
                        <label class="block font-bold text-ink mb-1.5">Maksimal Diskon (Rp, Opsional)</label>
                        <input type="number" x-model.number="voucherModal.max_discount" min="0" step="1000"
                            class="w-full border border-line rounded-xl px-3.5 py-2.5 focus:border-primary focus:outline-none"
                            placeholder="Tanpa batas maksimal">
                        <span class="text-[10px] text-muted">Batas maksimal potongan untuk diskon persen.</span>
                    </div>
                    <div>
                        <label class="block font-bold text-ink mb-1.5">Minimal Belanja (Rp)</label>
                        <input type="number" x-model.number="voucherModal.min_spend" min="0" step="1000"
                            class="w-full border border-line rounded-xl px-3.5 py-2.5 focus:border-primary focus:outline-none"
                            placeholder="0 (Tanpa minimum)">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-ink mb-1.5">Batas Kuota Pemakaian (Opsional)</label>
                        <input type="number" x-model.number="voucherModal.usage_limit" min="1"
                            class="w-full border border-line rounded-xl px-3.5 py-2.5 focus:border-primary focus:outline-none"
                            placeholder="Tanpa kuota (unlimited)">
                        <span class="text-[10px] text-muted">Total berapa kali voucher ini bisa dipakai.</span>
                    </div>
                    <div>
                        <label class="block font-bold text-ink mb-1.5">Masa Berlaku Hingga (Opsional)</label>
                        <input type="date" x-model="voucherModal.expires_at"
                            class="w-full border border-line rounded-xl px-3.5 py-2.5 focus:border-primary focus:outline-none">
                        <span class="text-[10px] text-muted">Kosongkan jika berlaku selamanya.</span>
                    </div>
                </div>

                <div class="pt-2 space-y-3">
                    <div x-show="shopBranches && shopBranches.length > 0">
                        <label class="block font-bold text-ink mb-1.5">Berlaku di Cabang</label>
                        <select x-model="voucherModal.branch_id"
                            class="w-full border border-line rounded-xl px-3.5 py-2.5 bg-white focus:border-primary focus:outline-none">
                            <option value="">Semua Cabang (Global)</option>
                            <template x-for="b in shopBranches" :key="b.id">
                                <option :value="String(b.id)" x-text="b.name + (b.is_primary ? ' (Utama)' : '')"></option>
                            </template>
                        </select>
                        <span class="text-[10px] text-muted">Pilih cabang tertentu atau biarkan "Semua Cabang" agar berlaku di seluruh outlet.</span>
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-ink">
                        <input type="checkbox" x-model="voucherModal.is_active" class="w-4 h-4 text-primary rounded border-line focus:ring-primary">
                        <span>Aktifkan voucher ini langsung</span>
                    </label>
                </div>

                <div class="pt-3 border-t border-line flex items-center justify-end gap-2.5">
                    <button type="button" @click="voucherModal.show = false"
                        class="px-4 py-2.5 rounded-xl border border-line font-bold text-muted hover:bg-gray-50 transition">
                        Batal
                    </button>
                    <button type="submit" :disabled="isSavingVoucher"
                        class="px-5 py-2.5 rounded-xl bg-primary hover:bg-brand-700 text-white font-bold transition flex items-center gap-2 shadow-sm disabled:opacity-50">
                        <i class="fas fa-spinner fa-spin" x-show="isSavingVoucher" x-cloak></i>
                        <span x-text="isSavingVoucher ? 'Menyimpan...' : (voucherModal.isEdit ? 'Simpan Perubahan' : 'Buat Voucher')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- TOAST NOTIFICATION CONTAINER -->
    <div class="fixed bottom-10 left-1/2 transform -translate-x-1/2 z-[9999] flex flex-col gap-3 pointer-events-none">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-show="true" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-8 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-8 scale-95"
                 class="px-5 py-3.5 rounded-2xl shadow-xl font-bold text-sm flex items-center gap-3 pointer-events-auto border min-w-[300px] justify-between"
                 :class="toast.type === 'error' ? 'bg-red-50 text-red-600 border-red-100' : 'bg-gray-900 text-white border-gray-800'">
                <div class="flex items-center gap-3">
                    <i class="fas text-lg" :class="toast.type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'"></i>
                    <span x-text="toast.message"></span>
                </div>
                <button @click="removeToast(toast.id)" class="opacity-50 hover:opacity-100 transition-opacity">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </template>
    </div>

    <!-- Floating Action Button to Customer Menu -->
    @php
        $branchForMenu = app(\App\Services\BranchContext::class)->branch();
        $customerMenuHref = request()->attributes->has('custom_domain_shop')
            ? ($shop->branches_enabled && $branchForMenu
                ? route('custom-domain.branch.menu', ['branchSlug' => $branchForMenu->slug])
                : route('custom-domain.menu'))
            : ($shop->branches_enabled && $branchForMenu
                ? route('shop.branch.menu', ['slug' => $shop->slug, 'branchSlug' => $branchForMenu->slug])
                : null);
    @endphp
    <a @if($customerMenuHref) href="{{ $customerMenuHref }}" @else :href="'/' + settings.slug" @endif target="_blank" class="fixed bottom-10 right-10 bg-primary text-white p-4 rounded-full shadow-2xl flex items-center justify-center hover:scale-105 hover:bg-primary-dark transition-all z-[100] group border-4 border-white">
        <i class="fas fa-store text-xl"></i>
        <span class="max-w-0 overflow-hidden whitespace-nowrap group-hover:max-w-[200px] transition-all duration-500 ease-in-out pl-0 group-hover:pl-3 font-bold text-sm">Lihat Web Pelanggan</span>
    </a>

    <script>
        window.SHOP_ID = {{ $shop->id ?? 'null' }};
    </script>
</body>
</html>






