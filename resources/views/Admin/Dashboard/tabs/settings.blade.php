<div x-show="currentTab === 'settings'" x-cloak class="flex-grow bg-white overflow-auto hide-scroll relative">
    
    <!-- Sticky Action Bar -->
    <div class="sticky top-0 z-40 bg-white/95 backdrop-blur-md px-8 lg:px-10 py-4 border-b border-line/50 shadow-[0_4px_20px_-10px_rgba(0,0,0,0.05)] flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            @if(!empty($operatingBranch))
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffd6bd] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-bold text-[#ea580c]">
                        <i class="fas fa-code-branch text-[10px]" aria-hidden="true"></i>
                        Mode Cabang: {{ $operatingBranch->name }}
                    </span>
                    @if(!empty($branchOverriddenKeys))
                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                            {{ count($branchOverriddenKeys) }} pengaturan khusus cabang
                        </span>
                    @else
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                            Mengikuti Default Bisnis
                        </span>
                    @endif
                </div>
                <p class="text-muted font-medium text-xs">Pengaturan yang tidak diubah otomatis mengikuti default bisnis ({{ $shop->name }}).</p>
            @else
                <p class="text-muted font-medium text-sm"><i class="fas fa-info-circle mr-1"></i> Kelola identitas, tampilan, dan operasional toko Anda.</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if(!empty($operatingBranch) && !empty($branchOverriddenKeys))
                <button type="button"
                        @click="if (confirm('Kembalikan semua pengaturan {{ $operatingBranch->name }} ke default bisnis {{ $shop->name }}?')) { fetch(@js(route('branch.admin.settings.reset-branch', ['operatingBranch' => $operatingBranch->slug])), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }).then(r => r.json()).then(d => { if (d.success) window.location.reload(); }); }"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#e9ebf0] bg-white px-4 py-3 text-xs font-bold text-[#53565a] transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700">
                    <i class="fas fa-rotate-left" aria-hidden="true"></i>
                    <span>Reset ke Default</span>
                </button>
            @endif
            <button @click="saveSettings" type="button" class="bg-primary text-white px-8 py-3 rounded-xl font-bold text-sm shadow-[0_8px_20px_-6px_rgba(30,90,122,0.5)] hover:bg-brand-700 hover:-translate-y-0.5 transition-all flex items-center gap-2 justify-center" :disabled="isSavingSettings">
                <i class="fas fa-spinner fa-spin" x-show="isSavingSettings"></i>
                <i class="fas fa-save" x-show="!isSavingSettings"></i>
                <span x-text="isSavingSettings ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
            </button>
        </div>
    </div>

    <div class="p-4 md:p-8 lg:p-10 pt-6 md:pt-8 lg:pt-8 grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
        <!-- Kiri: Form Settings -->
        <div class="xl:col-span-8 flex flex-col gap-8">
            <form id="settingsForm" @submit.prevent="saveSettings" class="flex flex-col gap-8">
                
                <!-- Section 1: Identitas & Branding -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line overflow-hidden">
                    <div class="p-6 border-b border-line bg-gray-50/50">
                        <h3 class="font-bold text-lg text-ink">Identitas & Branding</h3>
                        <p class="text-xs text-muted">Pengaturan profil utama toko Anda.</p>
                    </div>
                    <div class="p-6 flex flex-col gap-6">
                        <div class="flex flex-col md:flex-row gap-6">
                            <!-- Logo -->
                            <div class="w-full md:w-1/3">
                                <label class="block text-sm font-bold text-ink mb-3">Logo Toko</label>
                                <div class="w-full aspect-square rounded-2xl border-2 border-dashed border-line flex items-center justify-center bg-ivory overflow-hidden relative group cursor-pointer" @click="$refs.logoInput.click()">
                                    <img x-show="settings.logoPreview" :src="settings.logoPreview" class="w-full h-full object-cover">
                                    <div x-show="!settings.logoPreview" class="flex flex-col items-center text-muted">
                                        <i class="fas fa-cloud-upload-alt text-3xl mb-2 text-line"></i>
                                        <span class="text-xs font-semibold">Upload Logo</span>
                                    </div>
                                    <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <i class="fas fa-camera text-white text-xl"></i>
                                    </div>
                                </div>
                                <input type="file" x-ref="logoInput" @change="handleLogoUpload" class="hidden" accept="image/*">
                            </div>
                            <!-- Banner -->
                            <div class="w-full md:w-2/3">
                                <div class="flex items-center justify-between mb-3">
                                    <label class="block text-sm font-bold text-ink">Banner Promo (Max 5)</label>
                                    <div @click="settings.is_banner_active = !settings.is_banner_active" class="relative inline-flex items-center cursor-pointer group p-1 -mr-1">
                                        <div class="w-10 h-[22px] rounded-full transition-colors duration-300 ease-in-out relative shadow-inner" :class="settings.is_banner_active ? 'bg-primary' : 'bg-gray-300'">
                                            <div class="w-4 h-4 bg-white rounded-full shadow-md transform transition-transform duration-300 ease-in-out absolute top-[3px] left-[3px]" :class="settings.is_banner_active ? 'translate-x-[18px]' : 'translate-x-0'"></div>
                                        </div>
                                        <span class="ml-2 text-xs font-bold transition-colors" :class="settings.is_banner_active ? 'text-primary' : 'text-gray-400'">Aktif</span>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2" :class="!settings.is_banner_active ? 'opacity-50 pointer-events-none' : ''">
                                    <template x-for="(banner, idx) in 5" :key="idx">
                                        <div class="w-full aspect-[21/9] rounded-xl border-2 border-dashed border-line flex items-center justify-center bg-ivory overflow-hidden relative group cursor-pointer" @click="document.getElementById('bannerInput' + idx).click()">
                                            <img x-show="settings.banners[idx]" :src="settings.banners[idx]" x-on:error="settings.banners[idx] = null" class="w-full h-full object-cover">
                                            <div x-show="!settings.banners[idx]" class="flex flex-col items-center text-muted p-1 text-center">
                                                <i class="fas fa-image text-lg mb-0.5 text-line"></i>
                                                <span class="text-[9px] font-semibold leading-none" x-text="'Banner ' + (idx+1)"></span>
                                            </div>
                                            <div class="absolute inset-0 bg-ink/60 backdrop-blur-xs flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity p-1">
                                                <i class="fas fa-camera text-white mb-1 text-xs"></i>
                                                <button x-show="settings.banners[idx]" @click.stop="settings.banners[idx] = null; settings.bannerFiles[idx] = null; settings.bannerPaths[idx] = null" class="text-[8px] bg-red-500 text-white px-2 py-0.5 rounded-full hover:bg-red-600 transition">Hapus</button>
                                            </div>
                                            <input type="file" :id="'bannerInput' + idx" @change="(e) => { 
                                                const file = e.target.files[0]; 
                                                if(file) { 
                                                    settings.bannerFiles[idx] = file; 
                                                    const reader = new FileReader(); 
                                                    reader.onload = (ev) => settings.banners[idx] = ev.target.result; 
                                                    reader.readAsDataURL(file); 
                                                } 
                                            }" class="hidden" accept="image/*">
                                        </div>
                                    </template>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-2">Gunakan banner untuk promo atau produk terbaru.</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-ink mb-2">Nama Toko</label>
                            <input type="text" x-model="settings.name" class="w-full border border-line rounded-xl px-4 py-3 text-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none transition-all" placeholder="Contoh: Bitten Coffee" required>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-ink mb-2">Slogan / Tagline</label>
                            <input type="text" x-model="settings.slogan" class="w-full border border-line rounded-xl px-4 py-3 text-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none transition-all" placeholder="Kopi seduh manual terbaik">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-ink mb-2">URL Slug Toko</label>
                            <div class="flex items-center">
                                <span class="bg-ivory border border-line border-r-0 rounded-l-xl px-4 py-3 text-sm text-muted font-mono flex-shrink-0" x-text="window.location.host + '/'"></span>
                                <input type="text" x-model="settings.slug" class="w-full border border-line rounded-r-xl px-4 py-3 text-sm font-mono bg-ivory text-muted cursor-not-allowed focus:outline-none" readonly>
                            </div>
                            <p class="text-xs text-muted mt-2"><i class="fas fa-lock mr-1"></i> Alamat unik menu pelanggan Anda bersifat permanen untuk mencegah rusaknya QR Code.</p>
                        </div>

                        @if(auth()->user()?->role === 'owner' && config('custom_domains.enabled'))
                            @php $activeCustomDomain = $shop->primaryCustomDomain()->first(); @endphp
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-[#e9ebf0] bg-[#f8f9fa] p-4">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                                        <i class="fas fa-globe text-sm" aria-hidden="true"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-xs font-bold text-[#111827]">Domain Kustom Bisnis</p>
                                            @if($activeCustomDomain)
                                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Aktif</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 truncate text-xs text-[#53565a]">
                                            @if($activeCustomDomain)
                                                <a href="https://{{ $activeCustomDomain->domain }}" target="_blank" rel="noopener" class="font-semibold text-[#df5826] hover:underline">
                                                    https://{{ $activeCustomDomain->domain }} <i class="fas fa-arrow-up-right-from-square text-[10px] ml-0.5"></i>
                                                </a>
                                            @else
                                                Ingin pakai domain sendiri (misal order.namatoko.com)?
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ route('admin.custom-domain.index') }}"
                                   class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[#ffd6bd] bg-[#fff6f0] px-3.5 py-2 text-xs font-bold text-[#df5826] transition hover:bg-[#ffe9db]">
                                    <span>{{ $activeCustomDomain ? 'Kelola Domain' : 'Atur Domain Kustom' }}</span>
                                    <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Section 2: Tampilan & UI -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line">
                    <div class="p-6 border-b border-line bg-gray-50/50 rounded-t-2xl">
                        <h3 class="font-bold text-lg text-ink">Tampilan (UI/UX)</h3>
                        <p class="text-xs text-muted">Ubah layout, tipografi, dan warna menu agar selaras dengan citra cafe Anda.</p>
                    </div>
                    <div class="p-6 flex flex-col gap-6">
                        <!-- Mode Pemesanan Menu Pelanggan -->
                        <div>
                            <label class="block text-sm font-bold text-ink mb-1">Mode Pemesanan Menu Pelanggan</label>
                            <p class="text-xs text-muted mb-3">Pilih apakah menu digunakan sebagai Menu QR Meja (Dine In &amp; Take Away) atau Mode Aplikasi khusus Pick Up.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button type="button" @click="settings.ordering_mode = 'qr_menu'"
                                        :class="settings.ordering_mode !== 'pickup_only' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'"
                                        class="p-4 rounded-2xl border text-left flex items-start gap-3 transition-all">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-gray-100">
                                        <i class="fas fa-qrcode text-sm" :class="settings.ordering_mode !== 'pickup_only' ? 'text-primary' : 'text-gray-500'"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-ink">Menu QR (Dine In &amp; Take Away)</span>
                                            <span x-show="settings.ordering_mode !== 'pickup_only'" class="w-2.5 h-2.5 rounded-full bg-primary shrink-0"></span>
                                        </div>
                                        <p class="text-[11px] text-muted mt-1 leading-relaxed">Pelanggan bisa memilih Dine In (isi nomor meja / scan QR meja) atau Take Away.</p>
                                    </div>
                                </button>

                                <button type="button" @click="settings.ordering_mode = 'pickup_only'"
                                        :class="settings.ordering_mode === 'pickup_only' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'"
                                        class="p-4 rounded-2xl border text-left flex items-start gap-3 transition-all">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-gray-100">
                                        <i class="fas fa-bag-shopping text-sm" :class="settings.ordering_mode === 'pickup_only' ? 'text-primary' : 'text-gray-500'"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-ink">Mode Aplikasi (Pick Up Saja)</span>
                                            <span x-show="settings.ordering_mode === 'pickup_only'" class="w-2.5 h-2.5 rounded-full bg-primary shrink-0"></span>
                                        </div>
                                        <p class="text-[11px] text-muted mt-1 leading-relaxed">Tanpa nomor meja. Saat checkout, pelanggan memilih outlet pengambilan beserta alamatnya.</p>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Layanan Penjualan Kasir / POS (Dine In, Takeaway, Delivery/Merchant) -->
                        <div>
                            <label class="block text-sm font-bold text-ink mb-1">Layanan Penjualan di Kasir / POS</label>
                            <p class="text-xs text-muted mb-3">Aktifkan atau nonaktifkan pilihan Dine In, Takeaway, serta Delivery &amp; Merchant (Gojek/Shopee/Grab) di halaman Kasir.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @foreach([
                                    ['DINE_IN', 'Dine In (Makan di Tempat)', 'Menampilkan tab Dine In dan pilihan nomor meja di Kasir.', 'fa-utensils'],
                                    ['TAKEAWAY', 'Takeaway (Bungkus)', 'Pesanan bungkus langsung dibawa pulang oleh pelanggan.', 'fa-bag-shopping'],
                                    ['DELIVERY', 'Delivery &amp; Merchant', 'Mengaktifkan Gojek, Shopee, Grab, dan Delivery di Kasir.', 'fa-motorcycle'],
                                ] as [$modeKey, $modeTitle, $modeDesc, $modeIcon])
                                    <button type="button" @click="toggleSalesMode('{{ $modeKey }}')"
                                            :class="(settings.sales_modes || []).includes('{{ $modeKey }}') ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white opacity-75'"
                                            class="p-4 rounded-2xl border text-left flex items-start gap-3 transition-all cursor-pointer">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                             :class="(settings.sales_modes || []).includes('{{ $modeKey }}') ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-500'">
                                            <i class="fas {{ $modeIcon }} text-sm"></i>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-bold text-ink">{!! $modeTitle !!}</span>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0"
                                                      :class="(settings.sales_modes || []).includes('{{ $modeKey }}') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-500'"
                                                      x-text="(settings.sales_modes || []).includes('{{ $modeKey }}') ? 'Aktif' : 'Nonaktif'"></span>
                                            </div>
                                            <p class="text-[11px] text-muted mt-1 leading-relaxed">{{ $modeDesc }}</p>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Opsi Layout Menu -->
                        <div>
                            <label class="block text-sm font-bold text-ink mb-2">Opsi Layout Menu Pelanggan</label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                                <!-- List -->
                                <button type="button" @click="settings.theme_style = 'list'" :class="settings.theme_style === 'list' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'" class="p-3.5 rounded-2xl border text-left flex flex-col justify-between transition-all group">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-gray-100 group-hover:bg-primary/10 transition-colors">
                                            <i class="fas fa-list text-xs" :class="settings.theme_style === 'list' ? 'text-primary' : 'text-gray-500'"></i>
                                        </div>
                                        <span x-show="settings.theme_style === 'list'" class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold text-ink">List View</span>
                                        <span class="block text-[10px] text-muted leading-tight mt-0.5">Klasik GoFood</span>
                                    </div>
                                </button>
                                <!-- Grid -->
                                <button type="button" @click="settings.theme_style = 'grid'" :class="settings.theme_style === 'grid' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'" class="p-3.5 rounded-2xl border text-left flex flex-col justify-between transition-all group">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-gray-100 group-hover:bg-primary/10 transition-colors">
                                            <i class="fas fa-th-large text-xs" :class="settings.theme_style === 'grid' ? 'text-primary' : 'text-gray-500'"></i>
                                        </div>
                                        <span x-show="settings.theme_style === 'grid'" class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold text-ink">Grid 2-Kolom</span>
                                        <span class="block text-[10px] text-muted leading-tight mt-0.5">Instagram Card</span>
                                    </div>
                                </button>
                                <!-- Compact -->
                                <button type="button" @click="settings.theme_style = 'compact'" :class="settings.theme_style === 'compact' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'" class="p-3.5 rounded-2xl border text-left flex flex-col justify-between transition-all group">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-gray-100 group-hover:bg-primary/10 transition-colors">
                                            <i class="fas fa-bars text-xs" :class="settings.theme_style === 'compact' ? 'text-primary' : 'text-gray-500'"></i>
                                        </div>
                                        <span x-show="settings.theme_style === 'compact'" class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold text-ink">Compact List</span>
                                        <span class="block text-[10px] text-muted leading-tight mt-0.5">Ringkas Cepat</span>
                                    </div>
                                </button>
                                <!-- Cards -->
                                <button type="button" @click="settings.theme_style = 'cards'" :class="settings.theme_style === 'cards' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'" class="p-3.5 rounded-2xl border text-left flex flex-col justify-between transition-all group">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-gray-100 group-hover:bg-primary/10 transition-colors">
                                            <i class="fas fa-id-card text-xs" :class="settings.theme_style === 'cards' ? 'text-primary' : 'text-gray-500'"></i>
                                        </div>
                                        <span x-show="settings.theme_style === 'cards'" class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold text-ink">Hero Cards</span>
                                        <span class="block text-[10px] text-muted leading-tight mt-0.5">Artisan Showcase</span>
                                    </div>
                                </button>
                                <!-- Sticker Grid -->
                                <button type="button" @click="settings.theme_style = 'sticker'" :class="settings.theme_style === 'sticker' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'" class="p-3.5 rounded-2xl border text-left flex flex-col justify-between transition-all group">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-gray-100 group-hover:bg-primary/10 transition-colors">
                                            <i class="fas fa-tag text-xs" :class="settings.theme_style === 'sticker' ? 'text-primary' : 'text-gray-500'"></i>
                                        </div>
                                        <span x-show="settings.theme_style === 'sticker'" class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold text-ink">Sticker Grid</span>
                                        <span class="block text-[10px] text-muted leading-tight mt-0.5">Bulat & Kotak (2 Kolom)</span>
                                    </div>
                                </button>
                                <!-- Bistro List -->
                                <button type="button" @click="settings.theme_style = 'bistro'" :class="settings.theme_style === 'bistro' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-line hover:border-gray-300 bg-white'" class="p-3.5 rounded-2xl border text-left flex flex-col justify-between transition-all group">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-gray-100 group-hover:bg-primary/10 transition-colors">
                                            <i class="fas fa-circle-dot text-xs" :class="settings.theme_style === 'bistro' ? 'text-primary' : 'text-gray-500'"></i>
                                        </div>
                                        <span x-show="settings.theme_style === 'bistro'" class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold text-ink">Bistro List</span>
                                        <span class="block text-[10px] text-muted leading-tight mt-0.5">Bulat & List Besar</span>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Tipografi Pilihan (Custom Dropdown UI) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Dropdown 1: Tipografi Utama (Teks) -->
                            <div x-data="{ 
                                    open: false, 
                                    search: '', 
                                    get filteredFonts() {
                                        if (!this.search.trim()) return fontOptions;
                                        const q = this.search.toLowerCase();
                                        return fontOptions.filter(f => f.name.toLowerCase().includes(q) || f.category.toLowerCase().includes(q));
                                    }
                                 }" 
                                 @click.outside="open = false" 
                                 class="relative">
                                <label class="block text-sm font-bold text-ink mb-2">Tipografi Utama (Teks Menu & Konten)</label>
                                
                                <!-- Trigger Button -->
                                <button type="button" 
                                        @click="open = !open" 
                                        class="w-full bg-white border rounded-[14px] px-3.5 py-2.5 text-left flex items-center justify-between transition-all cursor-pointer shadow-xs outline-none"
                                        :class="open ? 'border-primary ring-2 ring-primary/15 shadow-sm' : 'border-line hover:border-gray-400 hover:bg-[#fafbfc]'">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-8 h-8 rounded-lg bg-ivory border border-line flex items-center justify-center text-xs font-bold shrink-0 text-ink shadow-2xs" 
                                              :style="'font-family: ' + getFontFamilyCss(settings.font_family)">
                                            Aa
                                        </span>
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-xs font-bold text-ink truncate" x-text="getFontName(settings.font_family)"></span>
                                                <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded-md bg-ivory text-muted border border-line shrink-0" x-text="getFontCategory(settings.font_family)"></span>
                                            </div>
                                            <span class="text-[11px] text-muted truncate mt-0.5" :style="'font-family: ' + getFontFamilyCss(settings.font_family)">Contoh Teks Menu Cafe</span>
                                        </div>
                                    </div>
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition-colors ml-1"
                                         :class="open ? 'bg-primary/10 text-primary' : 'text-gray-400'">
                                        <i class="fas fa-chevron-down text-[11px] transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                                    </div>
                                </button>

                                <!-- Popover Menu -->
                                <div x-show="open" 
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                                     x-cloak
                                     class="absolute left-0 right-0 top-full mt-2 z-50 bg-white border border-[#e5e7eb] rounded-[18px] shadow-[0_24px_60px_-12px_rgba(15,23,42,0.25),0_6px_20px_rgba(15,23,42,0.08)] p-3 min-w-[280px]">
                                    
                                    <!-- Header inside Dropdown -->
                                    <div class="flex items-center justify-between pb-2 mb-2 border-b border-[#f1f3f5] text-[11px]">
                                        <div class="flex items-center gap-1.5 font-bold text-[#111827] uppercase tracking-wider text-[10px]">
                                            <i class="fas fa-font text-primary"></i>
                                            <span>Daftar Tipografi</span>
                                        </div>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#f8f9fa] border border-[#e9ebf0] text-[#7f837e]" 
                                              x-text="filteredFonts.length + ' font'"></span>
                                    </div>

                                    <!-- Search input inside dropdown -->
                                    <div class="relative mb-2">
                                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none"></i>
                                        <input type="text" 
                                               x-model="search" 
                                               placeholder="Cari nama font / gaya..." 
                                               style="padding-left: 34px; padding-right: 28px;"
                                               class="w-full bg-[#f8f9fa] border border-[#e5e7eb] focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/10 rounded-[10px] py-1.5 text-xs text-[#111827] placeholder:text-[#9ca3af] outline-none transition-all">
                                        <button type="button" 
                                                x-show="search.length > 0" 
                                                @click="search = ''" 
                                                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 w-4 h-4 rounded-full flex items-center justify-center hover:bg-gray-200 transition text-[10px]">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>

                                    <!-- Scrollable Options List -->
                                    <div class="max-h-60 overflow-y-auto custom-scroll space-y-1 pr-1">
                                        <template x-for="font in filteredFonts" :key="font.id">
                                            <button type="button" 
                                                    @click="settings.font_family = font.id; open = false; search = ''" 
                                                    class="w-full text-left p-2.5 rounded-xl transition-all flex items-center justify-between group cursor-pointer"
                                                    :class="settings.font_family === font.id ? 'bg-primary/5 border border-primary/20 text-primary font-bold' : 'hover:bg-[#f8f9fa] text-[#111827] border border-transparent'">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="w-8 h-8 rounded-lg flex items-center justify-center text-sm font-semibold shrink-0 transition-colors"
                                                          :class="settings.font_family === font.id ? 'bg-primary text-white shadow-xs' : 'bg-ivory text-muted group-hover:text-ink border border-line'"
                                                          :style="'font-family: ' + font.family">
                                                        Aa
                                                    </span>
                                                    <div class="flex flex-col min-w-0">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-xs font-bold truncate" x-text="font.name"></span>
                                                            <span class="text-[9px] px-1.5 py-0.5 rounded font-medium"
                                                                  :class="settings.font_family === font.id ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-500'"
                                                                  x-text="font.category"></span>
                                                        </div>
                                                        <span class="text-[11px] truncate mt-0.5 font-normal"
                                                              :class="settings.font_family === font.id ? 'text-primary/80' : 'text-gray-500'"
                                                              :style="'font-family: ' + font.family"
                                                              x-text="font.preview"></span>
                                                    </div>
                                                </div>
                                                <div class="shrink-0 ml-2">
                                                    <i class="fas fa-check-circle text-primary text-sm" x-show="settings.font_family === font.id"></i>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <!-- Dropdown 2: Font Judul Toko -->
                            <div x-data="{ 
                                    open: false, 
                                    search: '', 
                                    get filteredFonts() {
                                        if (!this.search.trim()) return fontOptions;
                                        const q = this.search.toLowerCase();
                                        return fontOptions.filter(f => f.name.toLowerCase().includes(q) || f.category.toLowerCase().includes(q));
                                    }
                                 }" 
                                 @click.outside="open = false" 
                                 class="relative">
                                <label class="block text-sm font-bold text-ink mb-2">Font Judul Toko (Nama Cafe & Brand)</label>
                                
                                <!-- Trigger Button -->
                                <button type="button" 
                                        @click="open = !open" 
                                        class="w-full bg-white border rounded-[14px] px-3.5 py-2.5 text-left flex items-center justify-between transition-all cursor-pointer shadow-xs outline-none"
                                        :class="open ? 'border-primary ring-2 ring-primary/15 shadow-sm' : 'border-line hover:border-gray-400 hover:bg-[#fafbfc]'">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-8 h-8 rounded-lg bg-ivory border border-line flex items-center justify-center text-xs font-bold shrink-0 text-ink shadow-2xs" 
                                              :style="'font-family: ' + getFontFamilyCss(settings.title_font_family)">
                                            Aa
                                        </span>
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-xs font-bold text-ink truncate" x-text="getFontName(settings.title_font_family)"></span>
                                                <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded-md bg-ivory text-muted border border-line shrink-0" x-text="getFontCategory(settings.title_font_family)"></span>
                                            </div>
                                            <span class="text-[11px] text-muted truncate mt-0.5 font-bold uppercase" :style="'font-family: ' + getFontFamilyCss(settings.title_font_family)" x-text="settings.name || 'BITTEN COFFEE'"></span>
                                        </div>
                                    </div>
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition-colors ml-1"
                                         :class="open ? 'bg-primary/10 text-primary' : 'text-gray-400'">
                                        <i class="fas fa-chevron-down text-[11px] transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                                    </div>
                                </button>

                                <!-- Popover Menu -->
                                <div x-show="open" 
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                                     x-cloak
                                     class="absolute left-0 right-0 top-full mt-2 z-50 bg-white border border-[#e5e7eb] rounded-[18px] shadow-[0_24px_60px_-12px_rgba(15,23,42,0.25),0_6px_20px_rgba(15,23,42,0.08)] p-3 min-w-[280px]">
                                    
                                    <!-- Header inside Dropdown -->
                                    <div class="flex items-center justify-between pb-2 mb-2 border-b border-[#f1f3f5] text-[11px]">
                                        <div class="flex items-center gap-1.5 font-bold text-[#111827] uppercase tracking-wider text-[10px]">
                                            <i class="fas fa-heading text-primary"></i>
                                            <span>Daftar Font Judul</span>
                                        </div>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#f8f9fa] border border-[#e9ebf0] text-[#7f837e]" 
                                              x-text="filteredFonts.length + ' font'"></span>
                                    </div>

                                    <!-- Search input inside dropdown -->
                                    <div class="relative mb-2">
                                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none"></i>
                                        <input type="text" 
                                               x-model="search" 
                                               placeholder="Cari nama font / gaya..." 
                                               style="padding-left: 34px; padding-right: 28px;"
                                               class="w-full bg-[#f8f9fa] border border-[#e5e7eb] focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/10 rounded-[10px] py-1.5 text-xs text-[#111827] placeholder:text-[#9ca3af] outline-none transition-all">
                                        <button type="button" 
                                                x-show="search.length > 0" 
                                                @click="search = ''" 
                                                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 w-4 h-4 rounded-full flex items-center justify-center hover:bg-gray-200 transition text-[10px]">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>

                                    <!-- Scrollable Options List -->
                                    <div class="max-h-60 overflow-y-auto custom-scroll space-y-1 pr-1">
                                        <template x-for="font in filteredFonts" :key="font.id">
                                            <button type="button" 
                                                    @click="settings.title_font_family = font.id; open = false; search = ''" 
                                                    class="w-full text-left p-2.5 rounded-xl transition-all flex items-center justify-between group cursor-pointer"
                                                    :class="settings.title_font_family === font.id ? 'bg-primary/5 border border-primary/20 text-primary font-bold' : 'hover:bg-[#f8f9fa] text-[#111827] border border-transparent'">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="w-8 h-8 rounded-lg flex items-center justify-center text-sm font-semibold shrink-0 transition-colors"
                                                          :class="settings.title_font_family === font.id ? 'bg-primary text-white shadow-xs' : 'bg-ivory text-muted group-hover:text-ink border border-line'"
                                                          :style="'font-family: ' + font.family">
                                                        Aa
                                                    </span>
                                                    <div class="flex flex-col min-w-0">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-xs font-bold truncate" x-text="font.name"></span>
                                                            <span class="text-[9px] px-1.5 py-0.5 rounded font-medium"
                                                                  :class="settings.title_font_family === font.id ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-500'"
                                                                  x-text="font.category"></span>
                                                        </div>
                                                        <span class="text-[12px] truncate mt-0.5 font-bold uppercase"
                                                              :class="settings.title_font_family === font.id ? 'text-primary' : 'text-gray-800'"
                                                              :style="'font-family: ' + font.family"
                                                              x-text="settings.name || 'BITTEN COFFEE'"></span>
                                                    </div>
                                                </div>
                                                <div class="shrink-0 ml-2">
                                                    <i class="fas fa-check-circle text-primary text-sm" x-show="settings.title_font_family === font.id"></i>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Warna Aksen Cafe / Brand -->
                        <div class="space-y-3">
                            <label class="block text-sm font-bold text-ink">Warna Aksen Cafe / Brand</label>
                            <div class="flex items-center gap-3">
                                <input type="color" 
                                       x-model="settings.primary_color" 
                                       class="w-10 h-10 rounded-xl cursor-pointer border border-line p-0 bg-white shadow-xs hover:border-gray-400 transition-all">
                                <input type="text" 
                                       x-model="settings.primary_color" 
                                       placeholder="#1E5A7A"
                                       @blur="if (settings.primary_color && !settings.primary_color.startsWith('#')) settings.primary_color = '#' + settings.primary_color"
                                       class="w-32 border border-line rounded-xl px-3 py-2 text-xs font-mono font-bold uppercase focus:border-primary focus:outline-none bg-white shadow-xs">
                                <button type="button" 
                                        @click="settings.primary_color = '#1E5A7A'" 
                                        class="text-xs text-muted hover:text-ink underline">
                                    Reset ke Standar (#1E5A7A)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Latar Belakang Menu Pelanggan -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line overflow-hidden">
                    <div class="p-6 border-b border-line bg-gray-50/50">
                        <h3 class="font-bold text-lg text-ink">Latar Belakang Menu Pelanggan</h3>
                        <p class="text-xs text-muted">Atur tekstur pola atau foto suasana cafe sebagai latar belakang halaman menu.</p>
                    </div>
                    <div class="p-6 flex flex-col gap-6">
                        <!-- Tipe Background Selector -->
                        <div>
                            <label class="block text-sm font-bold text-ink mb-2">Tipe Latar Belakang</label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
                                <button type="button" @click="settings.background_type = 'pattern'" :class="settings.background_type === 'pattern' ? 'border-primary bg-primary/5 ring-2 ring-primary/20 text-primary font-bold' : 'border-line text-ink bg-white hover:border-gray-300'" class="py-3 px-4 rounded-xl border flex items-center justify-center gap-2 text-xs transition-all">
                                    <i class="fas fa-shapes"></i>
                                    <span>Pola Tekstur</span>
                                </button>
                                <button type="button" @click="settings.background_type = 'image'" :class="settings.background_type === 'image' ? 'border-primary bg-primary/5 ring-2 ring-primary/20 text-primary font-bold' : 'border-line text-ink bg-white hover:border-gray-300'" class="py-3 px-4 rounded-xl border flex items-center justify-center gap-2 text-xs transition-all">
                                    <i class="fas fa-image"></i>
                                    <span>Foto Kustom</span>
                                </button>
                                <button type="button" @click="settings.background_type = 'solid'" :class="settings.background_type === 'solid' ? 'border-primary bg-primary/5 ring-2 ring-primary/20 text-primary font-bold' : 'border-line text-ink bg-white hover:border-gray-300'" class="py-3 px-4 rounded-xl border flex items-center justify-center gap-2 text-xs transition-all">
                                    <i class="fas fa-paint-roller"></i>
                                    <span>Warna Polos</span>
                                </button>
                            </div>
                        </div>

                        <!-- Pilihan Pola Tekstur (Pattern) -->
                        <div x-show="settings.background_type === 'pattern'" class="space-y-3">
                            <label class="block text-xs font-bold text-ink">Pilihan Motif Pattern Estetik</label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <!-- Dots -->
                                <div @click="settings.background_pattern = 'dots'" :class="settings.background_pattern === 'dots' ? 'border-primary ring-2 ring-primary/20 font-bold' : 'border-line hover:border-gray-300'" class="cursor-pointer rounded-2xl border p-3 flex flex-col items-center gap-2 bg-white transition-all">
                                    <div class="w-full h-14 rounded-xl border border-gray-100" style="background-color: #fdfbf7; background-image: radial-gradient(circle, #cbd5e1 1.5px, transparent 1.5px); background-size: 14px 14px;"></div>
                                    <span class="text-xs text-ink">Polkadot Halus</span>
                                </div>
                                <!-- Grid -->
                                <div @click="settings.background_pattern = 'grid'" :class="settings.background_pattern === 'grid' ? 'border-primary ring-2 ring-primary/20 font-bold' : 'border-line hover:border-gray-300'" class="cursor-pointer rounded-2xl border p-3 flex flex-col items-center gap-2 bg-white transition-all">
                                    <div class="w-full h-14 rounded-xl border border-gray-100" style="background-color: #fdfbf7; background-image: linear-gradient(to right, rgba(0,0,0,0.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(0,0,0,0.06) 1px, transparent 1px); background-size: 14px 14px;"></div>
                                    <span class="text-xs text-ink">Grid Minimalis</span>
                                </div>
                                <!-- Cafe / Beans -->
                                <div @click="settings.background_pattern = 'cafe'" :class="settings.background_pattern === 'cafe' ? 'border-primary ring-2 ring-primary/20 font-bold' : 'border-line hover:border-gray-300'" class="cursor-pointer rounded-2xl border p-3 flex flex-col items-center gap-2 bg-white transition-all">
                                    <div class="w-full h-14 rounded-xl border border-gray-100 flex items-center justify-center" style="background-color: #fdfbf7; background-image: radial-gradient(#8d6e63 1.5px, transparent 1.5px), radial-gradient(#bcaaa4 1px, transparent 1px); background-size: 20px 20px, 10px 10px; background-position: 0 0, 10px 10px;">
                                        <i class="fas fa-coffee text-muted text-xs opacity-40"></i>
                                    </div>
                                    <span class="text-xs text-ink">Coffee Texture</span>
                                </div>
                                <!-- Waves -->
                                <div @click="settings.background_pattern = 'waves'" :class="settings.background_pattern === 'waves' ? 'border-primary ring-2 ring-primary/20 font-bold' : 'border-line hover:border-gray-300'" class="cursor-pointer rounded-2xl border p-3 flex flex-col items-center gap-2 bg-white transition-all">
                                    <div class="w-full h-14 rounded-xl border border-gray-100" style="background-color: #fdfbf7; background-image: repeating-radial-gradient(circle at 0 0, transparent 0, #fdfbf7 10px), repeating-linear-gradient(#f1f5f955, #e2e8f055);"></div>
                                    <span class="text-xs text-ink">Gelombang Lembut</span>
                                </div>
                                <!-- Stripes -->
                                <div @click="settings.background_pattern = 'stripes'" :class="settings.background_pattern === 'stripes' ? 'border-primary ring-2 ring-primary/20 font-bold' : 'border-line hover:border-gray-300'" class="cursor-pointer rounded-2xl border p-3 flex flex-col items-center gap-2 bg-white transition-all">
                                    <div class="w-full h-14 rounded-xl border border-gray-100" style="background-color: #fdfbf7; background-image: repeating-linear-gradient(45deg, transparent, transparent 8px, rgba(0, 0, 0, 0.04) 8px, rgba(0, 0, 0, 0.04) 16px);"></div>
                                    <span class="text-xs text-ink">Garis Diagonal</span>
                                </div>
                                <!-- Moroccan / Tile -->
                                <div @click="settings.background_pattern = 'moroccan'" :class="settings.background_pattern === 'moroccan' ? 'border-primary ring-2 ring-primary/20 font-bold' : 'border-line hover:border-gray-300'" class="cursor-pointer rounded-2xl border p-3 flex flex-col items-center gap-2 bg-white transition-all">
                                    <div class="w-full h-14 rounded-xl border border-gray-100" style="background-color: #fdfbf7; background-image: radial-gradient(#00000010 2px, transparent 2px), radial-gradient(#00000010 2px, transparent 2px); background-size: 16px 16px; background-position: 0 0, 8px 8px;"></div>
                                    <span class="text-xs text-ink">Ornamen Ubin</span>
                                </div>
                            </div>
                        </div>

                        <!-- Pilihan Gambar Kustom (Image) -->
                        <div x-show="settings.background_type === 'image'" class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Upload Foto Latar Menu</label>
                                <div class="w-full aspect-[21/9] rounded-2xl border-2 border-dashed border-line flex items-center justify-center bg-ivory overflow-hidden relative group cursor-pointer" @click="$refs.bgImageInput.click()">
                                    <img x-show="settings.backgroundImagePreview" :src="settings.backgroundImagePreview" class="w-full h-full object-cover">
                                    <div x-show="!settings.backgroundImagePreview" class="flex flex-col items-center text-muted">
                                        <i class="fas fa-image text-3xl mb-2 text-line"></i>
                                        <span class="text-xs font-semibold">Upload Foto Cafe / Suasana Menu</span>
                                        <span class="text-[10px] text-gray-400 mt-1">Format: JPG, PNG, WebP (Maks. 5MB)</span>
                                    </div>
                                    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity gap-3">
                                        <span class="text-xs text-white bg-white/20 px-3 py-1.5 rounded-full"><i class="fas fa-camera mr-1"></i> Ganti Foto</span>
                                        <button x-show="settings.backgroundImagePreview" type="button" @click.stop="removeBgImage()" class="text-xs bg-red-500 text-white px-3 py-1.5 rounded-full hover:bg-red-600"><i class="fas fa-trash mr-1"></i> Hapus</button>
                                    </div>
                                </div>
                                <input type="file" x-ref="bgImageInput" @change="handleBgImageUpload" class="hidden" accept="image/*">
                            </div>

                            <!-- Overlay Opacity Slider -->
                            <div class="p-4 rounded-2xl bg-ivory/60 border border-line space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-ink">Kecerahan Lapisan Pelindung (Overlay Dimming)</label>
                                    <span class="text-xs font-bold text-primary font-mono" x-text="settings.background_overlay_opacity + '%'"></span>
                                </div>
                                <input type="range" min="30" max="95" step="5" x-model="settings.background_overlay_opacity" class="w-full accent-primary cursor-pointer">
                                <p class="text-[11px] text-muted">Lapisan transparan menjaga kontras agar tulisan menu tetap tajam dan mudah dibaca oleh pelanggan.</p>
                            </div>
                        </div>

                        <!-- Pilihan Warna Polos (Solid) -->
                        <div x-show="settings.background_type === 'solid'" class="space-y-3">
                            <label class="block text-xs font-bold text-ink">Pilih Warna Latar Belakang</label>
                            <div class="flex items-center gap-3">
                                <input type="color" x-model="settings.background_color" class="w-10 h-10 rounded-xl cursor-pointer border border-line p-0">
                                <input type="text" x-model="settings.background_color" class="w-32 border border-line rounded-xl px-3 py-2 text-xs font-mono font-bold uppercase focus:border-primary focus:outline-none bg-white">
                                <button type="button" @click="settings.background_color = '#fdfbf7'" class="text-xs text-muted hover:text-ink underline">Reset ke Ivory (#fdfbf7)</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Sistem Setting Best Seller / Highlight -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line overflow-hidden">
                    <div class="p-6 border-b border-line bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-bold text-lg text-ink">Menu Unggulan & Best Seller</h3>
                                <span class="bg-amber-100 text-amber-800 text-xs px-2.5 py-0.5 rounded-full font-bold" x-text="settings.best_seller_ids.length + ' Ditandai'"></span>
                            </div>
                            <p class="text-xs text-muted">Pilih produk favorit yang akan dipromosikan di rak sorotan menu pelanggan.</p>
                        </div>
                    </div>
                    <div class="p-6 flex flex-col gap-4">
                        <!-- Search & Filter Controls -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="relative flex-1">
                                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-xs"></i>
                                <input type="text" x-model="bestSellerSearch" placeholder="Cari nama menu..." class="w-full border border-line rounded-xl pl-9 pr-4 py-2 text-xs focus:border-primary focus:outline-none bg-white">
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="bestSellerFilter = 'all'" :class="bestSellerFilter === 'all' ? 'bg-ink text-white font-bold' : 'bg-ivory text-muted hover:text-ink border border-line'" class="px-3 py-1.5 rounded-xl text-xs transition-colors">
                                    Semua (<span x-text="allShopProducts.length"></span>)
                                </button>
                                <button type="button" @click="bestSellerFilter = 'selected'" :class="bestSellerFilter === 'selected' ? 'bg-amber-600 text-white font-bold' : 'bg-ivory text-muted hover:text-ink border border-line'" class="px-3 py-1.5 rounded-xl text-xs transition-colors flex items-center gap-1.5">
                                    <i class="fas fa-star text-[10px]"></i>
                                    <span>Ditandai</span> (<span x-text="settings.best_seller_ids.length"></span>)
                                </button>
                            </div>
                        </div>

                        <!-- Product List -->
                        <div class="border border-line rounded-2xl overflow-hidden max-h-72 overflow-y-auto divide-y divide-line">
                            <template x-for="prod in filteredBestSellerProducts" :key="prod.id">
                                <div class="p-3 flex items-center justify-between gap-3 hover:bg-ivory/50 transition-colors" :class="settings.best_seller_ids.includes(prod.id) ? 'bg-amber-50/50' : 'bg-white'">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img :src="prod.image_url || '/Assests/null%20image.webp'" class="w-10 h-10 rounded-xl object-cover border border-line shrink-0" onerror="this.onerror=null; this.src='/Assests/null%20image.webp'">
                                        <div class="truncate">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-xs font-bold text-ink truncate" x-text="prod.name"></span>
                                                <span x-show="settings.best_seller_ids.includes(prod.id)" class="text-[10px] text-amber-600 font-extrabold flex items-center gap-0.5 shrink-0"><i class="fas fa-star text-[9px]"></i> Best Seller</span>
                                            </div>
                                            <span class="text-[11px] text-muted" x-text="formatRp(prod.price) + (prod.category?.name ? ' • ' + prod.category.name : '')"></span>
                                        </div>
                                    </div>
                                    <button type="button" @click="toggleBestSeller(prod.id)" :class="settings.best_seller_ids.includes(prod.id) ? 'bg-amber-500 text-white hover:bg-amber-600 shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all shrink-0 flex items-center gap-1.5">
                                        <i class="fas" :class="settings.best_seller_ids.includes(prod.id) ? 'fa-check' : 'fa-plus'"></i>
                                        <span x-text="settings.best_seller_ids.includes(prod.id) ? 'Terpilih' : 'Tandai'"></span>
                                    </button>
                                </div>
                            </template>
                            <div x-show="filteredBestSellerProducts.length === 0" class="p-8 text-center text-xs text-muted">
                                <i class="fas fa-utensils text-2xl text-line mb-2"></i>
                                <p>Tidak ada menu yang sesuai pencarian.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 5: Operasional & Kontak -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line overflow-hidden">
                    <div class="p-6 border-b border-line bg-gray-50/50">
                        <h3 class="font-bold text-lg text-ink">Operasional & Tautan Media Sosial</h3>
                        <p class="text-xs text-muted">Atur jam buka operasional dan pilih sosmed yang ingin ditampilkan di menu pelanggan.</p>
                    </div>
                    
                    <!-- Jam Operasional -->
                    <div class="p-6 border-b border-line" x-data="{
                        dayKeys: ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
                        get allDaysClosed() {
                            const map = settings.operating_hours?.weekly ? settings.operating_hours.weekly : (settings.operating_hours || {});
                            return this.dayKeys.every(k => Boolean(map[k]?.is_closed));
                        },
                        toggleAllDays(closed) {
                            if (!settings.operating_hours || typeof settings.operating_hours !== 'object') {
                                settings.operating_hours = {};
                            }
                            const target = settings.operating_hours.weekly && typeof settings.operating_hours.weekly === 'object'
                                ? settings.operating_hours.weekly
                                : settings.operating_hours;
                            this.dayKeys.forEach(k => {
                                if (!target[k] || typeof target[k] !== 'object') {
                                    target[k] = { open: '08:00', close: '22:00', is_closed: closed };
                                } else {
                                    target[k].is_closed = closed;
                                }
                            });
                        }
                    }">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h4 class="text-sm font-bold text-ink">Jadwal Operasional</h4>
                            <div class="flex items-center gap-3">
                                <button type="button"
                                        @click="toggleAllDays(!allDaysClosed)"
                                        :class="allDaysClosed
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                            : 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100'"
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-bold transition-colors">
                                    <i class="fas" :class="allDaysClosed ? 'fa-store' : 'fa-store-slash'" aria-hidden="true"></i>
                                    <span x-text="allDaysClosed ? 'Buka Semua' : 'Tutup Semua'"></span>
                                </button>
                                <a href="{{ route('admin.operating-hours.index') }}" class="text-xs font-bold text-primary hover:underline flex items-center gap-1.5">
                                    <span>Atur Jam Buka & Hari Libur</span>
                                    <i class="fas fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <template x-for="(dayStr, key) in {'monday':'Senin', 'tuesday':'Selasa', 'wednesday':'Rabu', 'thursday':'Kamis', 'friday':'Jumat', 'saturday':'Sabtu', 'sunday':'Minggu'}" :key="key">
                                <div class="flex items-center justify-between p-3 rounded-xl border border-line bg-white hover:border-primary/30 transition-colors" x-data="{ get dayItem() { return (settings.operating_hours?.weekly ? settings.operating_hours.weekly[key] : (settings.operating_hours?.[key] || { open: '08:00', close: '22:00', is_closed: false })); } }">
                                    <div class="flex items-center gap-3 w-1/3">
                                        <input type="checkbox" :checked="!dayItem.is_closed" @change="dayItem.is_closed = !$event.target.checked" class="w-4 h-4 text-primary rounded border-gray-300 focus:ring-primary">
                                        <span class="text-sm font-semibold text-ink" x-text="dayStr"></span>
                                    </div>
                                    <div class="flex items-center gap-2 w-2/3 justify-end" x-show="!dayItem.is_closed">
                                        <input type="time" x-model="dayItem.open" class="border border-line rounded-lg px-2 py-1.5 text-xs font-mono focus:border-primary focus:outline-none">
                                        <span class="text-muted text-xs">s/d</span>
                                        <input type="time" x-model="dayItem.close" class="border border-line rounded-lg px-2 py-1.5 text-xs font-mono focus:border-primary focus:outline-none">
                                    </div>
                                    <div class="w-2/3 text-right pr-4" x-show="dayItem.is_closed">
                                        <span class="text-xs font-bold text-red-500 bg-red-50 px-3 py-1 rounded-full">Tutup</span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Tautan Sosial Media & Toggles -->
                    <div class="p-6 flex flex-col gap-4">
                        <div>
                            <h4 class="text-sm font-bold text-ink">Tautan & Visibilitas Media Sosial</h4>
                            <p class="text-xs text-muted">Centang "Tampil di Menu" agar ikon tampil pada footer menu pelanggan.</p>
                        </div>

                        <!-- TikTok -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-2xl border border-line bg-white">
                            <div class="flex items-center gap-3 flex-1">
                                <span class="w-10 h-10 rounded-xl bg-black text-white flex items-center justify-center shrink-0">
                                    <i class="fab fa-tiktok text-lg"></i>
                                </span>
                                <div class="flex-1">
                                    <div class="flex items-center">
                                        <span class="bg-ivory border border-line border-r-0 rounded-l-xl px-3 py-2 text-muted font-mono text-xs shrink-0">tiktok.com/@</span>
                                        <input type="text" x-model="settings.tiktok_link" class="w-full border border-line rounded-r-xl px-3 py-2 text-xs focus:border-primary focus:outline-none" placeholder="username_toko">
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-2 pl-12 sm:pl-0 border-t sm:border-t-0 pt-2 sm:pt-0 border-line">
                                <label class="text-xs font-semibold text-ink cursor-pointer flex items-center gap-2">
                                    <input type="checkbox" x-model="settings.social_settings.show_tiktok" class="w-4 h-4 text-primary rounded border-gray-300 focus:ring-primary">
                                    <span>Tampil di Menu</span>
                                </label>
                            </div>
                        </div>

                        <!-- Instagram -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-2xl border border-line bg-white">
                            <div class="flex items-center gap-3 flex-1">
                                <span class="w-10 h-10 rounded-xl bg-pink-500 text-white flex items-center justify-center shrink-0">
                                    <i class="fab fa-instagram text-lg"></i>
                                </span>
                                <div class="flex-1">
                                    <div class="flex items-center">
                                        <span class="bg-ivory border border-line border-r-0 rounded-l-xl px-3 py-2 text-muted font-mono text-xs shrink-0">instagram.com/</span>
                                        <input type="text" x-model="settings.instagram_link" class="w-full border border-line rounded-r-xl px-3 py-2 text-xs focus:border-primary focus:outline-none" placeholder="username_toko">
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-2 pl-12 sm:pl-0 border-t sm:border-t-0 pt-2 sm:pt-0 border-line">
                                <label class="text-xs font-semibold text-ink cursor-pointer flex items-center gap-2">
                                    <input type="checkbox" x-model="settings.social_settings.show_instagram" class="w-4 h-4 text-primary rounded border-gray-300 focus:ring-primary">
                                    <span>Tampil di Menu</span>
                                </label>
                            </div>
                        </div>

                        <!-- WhatsApp -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-2xl border border-line bg-white">
                            <div class="flex items-center gap-3 flex-1">
                                <span class="w-10 h-10 rounded-xl bg-green-500 text-white flex items-center justify-center shrink-0">
                                    <i class="fab fa-whatsapp text-lg"></i>
                                </span>
                                <div class="flex-1">
                                    <input type="text" x-model="settings.whatsapp_number" class="w-full border border-line rounded-xl px-3 py-2 text-xs focus:border-primary focus:outline-none" placeholder="Nomor WhatsApp (Awali 62, contoh: 6281234567890)">
                                </div>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-2 pl-12 sm:pl-0 border-t sm:border-t-0 pt-2 sm:pt-0 border-line">
                                <label class="text-xs font-semibold text-ink cursor-pointer flex items-center gap-2">
                                    <input type="checkbox" x-model="settings.social_settings.show_whatsapp" class="w-4 h-4 text-primary rounded border-gray-300 focus:ring-primary">
                                    <span>Tampil di Menu</span>
                                </label>
                            </div>
                        </div>

                        <!-- Google Maps -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-2xl border border-line bg-white">
                            <div class="flex items-center gap-3 flex-1">
                                <span class="w-10 h-10 rounded-xl bg-red-500 text-white flex items-center justify-center shrink-0">
                                    <i class="fas fa-map-marker-alt text-lg"></i>
                                </span>
                                <div class="flex-1">
                                    <input type="text" x-model="settings.maps_link" class="w-full border border-line rounded-xl px-3 py-2 text-xs focus:border-primary focus:outline-none" placeholder="Link tautan Google Maps lokasi cafe">
                                </div>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-2 pl-12 sm:pl-0 border-t sm:border-t-0 pt-2 sm:pt-0 border-line">
                                <label class="text-xs font-semibold text-ink cursor-pointer flex items-center gap-2">
                                    <input type="checkbox" x-model="settings.social_settings.show_maps" class="w-4 h-4 text-primary rounded border-gray-300 focus:ring-primary">
                                    <span>Tampil di Menu</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 5B: Landing Page Custom Domain -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line overflow-hidden">
                    <div class="p-6 border-b border-line bg-gray-50/50 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-lg text-ink">Landing Page Custom Domain</h3>
                            <p class="text-xs text-muted">Atur halaman depan saat domain kustom toko dibuka (tombol Pesan, Kritik &amp; Saran, dan Hubungi Admin).</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center text-lg shadow-2xs">
                            <i class="fas fa-globe"></i>
                        </div>
                    </div>
                    <div class="p-6 space-y-4">
                        <label class="flex items-center justify-between rounded-xl border border-line bg-ivory/30 p-4 cursor-pointer">
                            <div>
                                <span class="text-sm font-bold text-ink block">Aktifkan Landing Page Custom Domain</span>
                                <span class="text-xs text-muted">Jika aktif, membuka root domain toko menampilkan Landing Page (bukan langsung ke halaman login).</span>
                            </div>
                            <input type="checkbox" x-model="settings.landing_page_settings.enabled" class="w-5 h-5 text-primary rounded border-gray-300 focus:ring-primary">
                        </label>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-ink mb-1.5">Nomor WhatsApp Admin (Hubungi Admin)</label>
                                <input type="text" x-model="settings.landing_page_settings.admin_whatsapp"
                                       class="w-full border border-line rounded-xl px-3.5 py-2.5 text-xs focus:border-primary focus:outline-none"
                                       placeholder="085252035523">
                                <p class="text-[11px] text-muted mt-1">Default: 085252035523. Otomatis diarahkan ke link WhatsApp.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink mb-1.5">Judul / Headline Landing Page</label>
                                <input type="text" x-model="settings.landing_page_settings.headline"
                                       class="w-full border border-line rounded-xl px-3.5 py-2.5 text-xs focus:border-primary focus:outline-none"
                                       placeholder="Kosongkan untuk memakai nama toko">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-ink mb-1.5">Deskripsi / Subjudul Landing Page</label>
                            <textarea rows="2" x-model="settings.landing_page_settings.subheadline"
                                      class="w-full border border-line rounded-xl px-3.5 py-2.5 text-xs focus:border-primary focus:outline-none"
                                      placeholder="Pesan singkat sambutan untuk pelanggan..."></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-ink mb-1.5">Template Custom Blade (Opsional)</label>
                            <input type="text" x-model="settings.landing_page_settings.template"
                                   class="w-full border border-line rounded-xl px-3.5 py-2.5 text-xs font-mono focus:border-primary focus:outline-none"
                                   placeholder="Kosongkan untuk template default">
                            <p class="text-[11px] text-muted mt-1">Jika diisi (mis. <code>burgerkat</code>), sistem akan mencari view <code>resources/views/shop/landing/custom/burgerkat.blade.php</code>.</p>
                        </div>
                    </div>
                </div>

                <!-- Section 5b: Kebijakan Stok Bahan Baku saat Transaksi -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line overflow-hidden">
                    <div class="p-6 border-b border-line bg-gray-50/50 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-lg text-ink">Kebijakan Stok Bahan Baku (Resep Menu)</h3>
                            <p class="text-xs text-muted">Atur apakah kasir &amp; pesanan online tetap bisa bertransaksi saat stok bahan di outlet kurang/kosong.</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-orange-100 text-[#df5826] flex items-center justify-center text-lg shadow-2xs">
                            <i class="fas fa-boxes-stacked"></i>
                        </div>
                    </div>
                    <div class="p-6">
                        <label class="flex items-start justify-between gap-4 p-4 rounded-2xl border border-line bg-ivory/30 cursor-pointer hover:border-[#ffd2b8] transition">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-ink">Izinkan Transaksi Saat Stok Bahan Minus (Mode Fleksibel)</p>
                                <p class="text-xs text-muted mt-1 leading-relaxed">
                                    <strong>Aktif (Fleksibel):</strong> Pesanan tetap masuk saat stok bahan di outlet habis, dan saldo bahan dicatat minus untuk diaudit saat stok opname.<br>
                                    <strong>Nonaktif (Ketat):</strong> Pesanan otomatis ditolak jika bahan resep di outlet tidak mencukupi.
                                </p>
                            </div>
                            <input type="checkbox" x-model="settings.allow_negative_stock" class="w-5 h-5 mt-0.5 text-[#df5826] rounded border-gray-300 focus:ring-[#df5826]">
                        </label>
                    </div>
                </div>

                <!-- Section 6: Pengaturan Highlight Menu & Promosi Pelanggan -->
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-line overflow-hidden">
                    <div class="p-6 border-b border-line bg-gray-50/50 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-lg text-ink">Tampilan Highlight Menu & Promosi Pelanggan</h3>
                            <p class="text-xs text-muted">Atur kemunculan section Menu Unggulan (Highlight) dan kategori Promo Diskon pada halaman menu pelanggan (QR Menu).</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-lg shadow-2xs">
                            <i class="fas fa-fire-alt"></i>
                        </div>
                    </div>
                    <div class="p-6 flex flex-col gap-6">
                        <!-- Toggles Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Toggle 1: Highlight Menu Rekomendasi (Rak Unggulan) -->
                            <div class="p-4 rounded-2xl border border-line bg-ivory/30 flex items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="text-sm">⭐</span>
                                        <h4 class="font-bold text-sm text-ink">Highlight Menu (Rekomendasi Pilihan)</h4>
                                    </div>
                                    <p class="text-xs text-muted leading-relaxed">Tampilkan rak menu unggulan / best seller di baris paling atas halaman customer QR menu untuk menarik perhatian pelanggan.</p>
                                </div>
                                <div @click="settings.discount_settings.show_highlight_menu = !(settings.discount_settings.show_highlight_menu ?? true)" class="relative inline-flex items-center cursor-pointer group p-1 shrink-0">
                                    <div class="w-11 h-6 rounded-full transition-colors duration-300 relative shadow-inner" :class="(settings.discount_settings.show_highlight_menu ?? true) ? 'bg-primary' : 'bg-gray-300'">
                                        <div class="w-4 h-4 bg-white rounded-full shadow-md transform transition-transform duration-300 absolute top-1 left-1" :class="(settings.discount_settings.show_highlight_menu ?? true) ? 'translate-x-5' : 'translate-x-0'"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Toggle 2: Tab Kategori Khusus Promo & Diskon -->
                            <div class="p-4 rounded-2xl border border-line bg-ivory/30 flex items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="text-sm">🏷️</span>
                                        <h4 class="font-bold text-sm text-ink">Kategori Khusus "Promo Diskon"</h4>
                                    </div>
                                    <p class="text-xs text-muted leading-relaxed">Otomatis sediakan tab/kategori 'Promo & Diskon' di bar kategori customer yang mengumpulkan semua menu yang sedang ada diskon aktif.</p>
                                </div>
                                <div @click="settings.discount_settings.show_discount_section = !(settings.discount_settings.show_discount_section ?? true)" class="relative inline-flex items-center cursor-pointer group p-1 shrink-0">
                                    <div class="w-11 h-6 rounded-full transition-colors duration-300 relative shadow-inner" :class="(settings.discount_settings.show_discount_section ?? true) ? 'bg-primary' : 'bg-gray-300'">
                                        <div class="w-4 h-4 bg-white rounded-full shadow-md transform transition-transform duration-300 absolute top-1 left-1" :class="(settings.discount_settings.show_discount_section ?? true) ? 'translate-x-5' : 'translate-x-0'"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Toggle 3: Badge Diskon & Coret Harga Normal -->
                            <div class="p-4 rounded-2xl border border-line bg-ivory/30 flex items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="text-sm">💥</span>
                                        <h4 class="font-bold text-sm text-ink">Badge Diskon & Harga Coret</h4>
                                    </div>
                                    <p class="text-xs text-muted leading-relaxed">Tampilkan label persentase diskon (misal: -25%) dan coret harga asli normal di kartu menu customer.</p>
                                </div>
                                <div @click="settings.discount_settings.show_discount_badge = !(settings.discount_settings.show_discount_badge ?? true)" class="relative inline-flex items-center cursor-pointer group p-1 shrink-0">
                                    <div class="w-11 h-6 rounded-full transition-colors duration-300 relative shadow-inner" :class="(settings.discount_settings.show_discount_badge ?? true) ? 'bg-primary' : 'bg-gray-300'">
                                        <div class="w-4 h-4 bg-white rounded-full shadow-md transform transition-transform duration-300 absolute top-1 left-1" :class="(settings.discount_settings.show_discount_badge ?? true) ? 'translate-x-5' : 'translate-x-0'"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Setting 4: Judul Section Highlight -->
                            <div class="p-4 rounded-2xl border border-line bg-ivory/30 flex flex-col justify-between gap-2.5" :class="!(settings.discount_settings.show_highlight_menu ?? true) ? 'opacity-50 pointer-events-none' : ''">
                                <div>
                                    <h4 class="font-bold text-sm text-ink mb-1">Judul Rak Menu Unggulan</h4>
                                    <p class="text-xs text-muted">Nama heading yang tampil di atas rak rekomendasi customer.</p>
                                </div>
                                <input type="text" x-model="settings.discount_settings.highlight_title" placeholder="Menu Unggulan (Pilihan Terbaik)"
                                    class="w-full border border-line rounded-xl px-3.5 py-2 text-xs focus:border-primary focus:outline-none bg-white font-medium">
                            </div>
                        </div>

                        <!-- Info Callouts & Quick Navigation -->
                        <div class="p-4 rounded-2xl border border-amber-200 bg-amber-50/70 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                                    <i class="fas fa-lightbulb text-sm"></i>
                                </div>
                                <div>
                                    <h5 class="text-xs font-bold text-amber-950">Di mana mengatur harga diskon & kasir?</h5>
                                    <p class="text-[11.5px] text-amber-900/80 leading-relaxed mt-0.5">
                                        • <strong>Diskon Menu (Harga Coret)</strong>: Langsung di <u>Tab Menu</u> &gt; Edit Produk (Aktifkan Harga Diskon).<br>
                                        • <strong>Shortcut Diskon Kasir (POS)</strong>: Dikelola langsung di <u>Layar Kasir</u> saat transaksi.
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                                <button type="button" @click="navigateToPage('menu')" class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-900 hover:bg-amber-100 text-[11px] font-bold transition flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                                    <i class="fas fa-utensils text-[10px]"></i>
                                    <span>Buka Menu</span>
                                </button>
                                <a href="{{ route('admin.pos.index') }}" class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-[#df5826] hover:bg-[#c94d00] text-white text-[11px] font-bold transition flex items-center justify-center gap-1 shadow-2xs">
                                    <i class="fas fa-cash-register text-[10px]"></i>
                                    <span>Buka Kasir</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Kanan: Live Preview (Mobile Frame) -->
        <div class="xl:col-span-4 xl:sticky xl:top-[88px] mt-8 xl:mt-0 flex flex-col items-center self-start z-30">
            <div class="flex items-center gap-2 mb-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <h3 class="font-bold text-[13px] text-ink flex items-center gap-1.5">
                    <i class="fas fa-mobile-alt text-primary"></i>
                    <span>Live Preview Menu</span>
                </h3>
                <span class="text-[9.5px] font-semibold text-gray-500 bg-gray-100 border border-gray-200 px-2 py-0.5 rounded-full">Tampilan Pelanggan</span>
            </div>
            
            <!-- Mobile Frame Container (iPhone 16 Pro Titanium Bezel - Fits screen perfectly) -->
            <div class="relative mx-auto w-[285px] xl:w-[295px] h-[550px] xl:h-[570px] max-h-[calc(100vh-130px)] bg-[#18181b] rounded-[44px] p-[8px] shadow-[0_20px_50px_-10px_rgba(0,0,0,0.35),0_0_0_1px_rgba(255,255,255,0.08)_inset] flex flex-col font-sans select-none pointer-events-none"
                 :style="'font-family: ' + getFontFamilyCss(settings.font_family)">
                
                <!-- Side Physical Button Accents -->
                <div class="absolute -left-[2px] top-[85px] w-[2.5px] h-[24px] bg-[#2e2e32] rounded-l-xs shadow-xs"></div>
                <div class="absolute -left-[2px] top-[120px] w-[2.5px] h-[38px] bg-[#2e2e32] rounded-l-xs shadow-xs"></div>
                <div class="absolute -left-[2px] top-[168px] w-[2.5px] h-[38px] bg-[#2e2e32] rounded-l-xs shadow-xs"></div>
                <div class="absolute -right-[2px] top-[125px] w-[2.5px] h-[50px] bg-[#2e2e32] rounded-r-xs shadow-xs"></div>

                <!-- Inner Phone Screen (Zero Bleed, Non-Scrollable Static View) -->
                <div class="w-full h-full rounded-[36px] overflow-hidden flex flex-col relative bg-[#fdfbf7]"
                     :style="settings.background_type === 'pattern' ? 
                                (settings.background_pattern === 'grid' ? 'background-color: #fdfbf7; background-image: linear-gradient(to right, rgba(0,0,0,0.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(0,0,0,0.06) 1px, transparent 1px); background-size: 14px 14px;' :
                                (settings.background_pattern === 'cafe' ? 'background-color: #fdfbf7; background-image: radial-gradient(#8d6e63 1.5px, transparent 1.5px), radial-gradient(#bcaaa4 1px, transparent 1px); background-size: 20px 20px, 10px 10px; background-position: 0 0, 10px 10px;' :
                                (settings.background_pattern === 'waves' ? 'background-color: #fdfbf7; background-image: repeating-radial-gradient(circle at 0 0, transparent 0, #fdfbf7 10px), repeating-linear-gradient(#f1f5f955, #e2e8f055);' :
                                (settings.background_pattern === 'stripes' ? 'background-color: #fdfbf7; background-image: repeating-linear-gradient(45deg, transparent, transparent 8px, rgba(0, 0, 0, 0.04) 8px, rgba(0, 0, 0, 0.04) 16px);' :
                                (settings.background_pattern === 'moroccan' ? 'background-color: #fdfbf7; background-image: radial-gradient(#00000010 2px, transparent 2px), radial-gradient(#00000010 2px, transparent 2px); background-size: 16px 16px; background-position: 0 0, 8px 8px;' :
                                'background-color: #fdfbf7; background-image: radial-gradient(circle, #cbd5e1 1.5px, transparent 1.5px); background-size: 14px 14px;'))))) :
                            (settings.background_type === 'solid' ? ('background-color: ' + (settings.background_color || '#fdfbf7')) : 
                            ('background-image: url(' + (settings.backgroundImagePreview || '') + '); background-size: cover; background-position: center;'))">
                    
                    <!-- Image Background Dimming Layer -->
                    <div x-show="settings.background_type === 'image' && settings.backgroundImagePreview" class="absolute inset-0 pointer-events-none" :style="'background-color: rgba(253, 251, 247, ' + ((settings.background_overlay_opacity || 85) / 100) + ')'"></div>

                    <!-- Toko Tutup Overlay -->
                    <div x-show="!settings.is_open" class="absolute inset-0 bg-white/88 backdrop-blur-xs z-[100] flex flex-col items-center justify-center p-6 text-center">
                        <div class="w-10 h-10 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-lg mb-2 shadow-2xs">
                            <i class="fas fa-store-slash"></i>
                        </div>
                        <h4 class="text-[12px] font-bold text-gray-800 mb-1">Toko Sedang Tutup</h4>
                        <p class="text-[9px] text-gray-500 leading-relaxed max-w-[180px]">Mohon maaf, toko saat ini sedang tidak menerima pesanan.</p>
                    </div>

                    <!-- Top Status Bar with Clean Dynamic Island -->
                    <div class="h-[26px] px-4 pt-1.5 flex items-center justify-between text-[10px] font-bold text-gray-800 z-50 shrink-0 bg-white/95 backdrop-blur-md">
                        <span class="text-[10px] font-bold text-gray-900 tracking-tight">09:41</span>
                        <div class="w-[68px] h-[15px] bg-black rounded-full flex items-center justify-between px-2 shadow-2xs">
                            <div class="w-1.5 h-1.5 rounded-full bg-[#1c1c1e]"></div>
                            <div class="w-2 h-2 rounded-full bg-[#0d0d0e] border border-white/10"></div>
                        </div>
                        <div class="flex items-center gap-1 text-[8.5px] text-gray-900">
                            <i class="fas fa-signal text-[7.5px]"></i>
                            <i class="fas fa-wifi text-[8px]"></i>
                            <i class="fas fa-battery-full text-[10px]"></i>
                        </div>
                    </div>

                    <!-- Shop Header (Real Logo, Real Name, Real Slogan) -->
                    <header class="bg-white/95 backdrop-blur-md pb-1.5 px-3 z-30 shrink-0 border-b border-gray-100/60 shadow-2xs">
                        <div class="flex items-center gap-2">
                            <template x-if="settings.logoPreview">
                                <img :src="settings.logoPreview" alt="Logo" class="h-7 w-7 object-contain rounded-lg shrink-0 border border-gray-100 shadow-2xs">
                            </template>
                            <template x-if="!settings.logoPreview">
                                <div class="h-7 w-7 rounded-lg flex items-center justify-center shrink-0 shadow-2xs" :style="'background-color: ' + (settings.primary_color || '#1e5a7a')">
                                    <i class="fas fa-store text-white text-[10px]"></i>
                                </div>
                            </template>
                            <div class="flex flex-col min-w-0 flex-1">
                                <span class="font-black text-[12px] leading-tight tracking-tight uppercase truncate" 
                                      :style="'color: ' + (settings.primary_color || '#1e5a7a') + '; font-family: ' + getFontFamilyCss(settings.title_font_family)" 
                                      x-text="settings.name || 'WARUNG LOKAL'"></span>
                                <span class="text-[7px] font-bold text-gray-400 tracking-[0.16em] mt-0.5 uppercase truncate" 
                                      x-text="settings.slogan || 'COFFEE & EATERY'"></span>
                            </div>
                        </div>
                    </header>

                    <!-- Location & Search Bar (Deliver to / Meja) -->
                    <div class="bg-white/95 backdrop-blur-md px-2.5 pb-1.5 shrink-0 z-30 border-b border-gray-100">
                        <div class="bg-[#f8f9fa] rounded-full p-0.5 flex items-center shadow-2xs border border-gray-200/70 text-[9.5px]">
                            <div class="flex items-center gap-1 pl-1.5 pr-2 border-r border-gray-200 py-0.5 shrink-0 max-w-[55%]">
                                <div class="w-4 h-4 rounded-full flex items-center justify-center shrink-0" :style="'background-color: ' + (settings.primary_color ? settings.primary_color + '15' : '#1c453215')">
                                    <i class="fas text-[7px]" :class="settings.ordering_mode === 'pickup_only' ? 'fa-bag-shopping' : 'fa-map-marker-alt'" :style="'color: ' + (settings.primary_color || '#1e5a7a')"></i>
                                </div>
                                <div class="flex flex-col leading-none min-w-0">
                                    <span class="text-[6.5px] text-gray-400 font-bold uppercase tracking-wider truncate" x-text="settings.ordering_mode === 'pickup_only' ? 'PICK UP DI OUTLET' : 'DELIVER TO / MEJA'">DELIVER TO / MEJA</span>
                                    <span class="text-[8.5px] font-bold text-gray-800 flex items-center gap-0.5 truncate">
                                        <span x-text="settings.ordering_mode === 'pickup_only' ? (settings.name || 'Outlet') : '(...)'">(...)</span> <i class="fas fa-chevron-down text-[6px] text-gray-400"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="flex-1 flex items-center px-1.5 text-gray-400">
                                <i class="fas fa-search text-[8px] mr-1 shrink-0"></i>
                                <span class="text-[9px] font-normal truncate">Cari menu...</span>
                            </div>
                        </div>
                    </div>

                    <!-- Non-Scrollable Static Showcase Content Body -->
                    <div class="flex-1 px-2.5 py-1.5 flex flex-col justify-between overflow-hidden relative z-10">
                        
                        <!-- Top Part: Banner + Categories -->
                        <div class="space-y-1.5">
                            <!-- Real Promo Banner Carousel -->
                            <div x-show="settings.is_banner_active" class="relative rounded-[12px] overflow-hidden shadow-2xs h-[88px] shrink-0 flex items-center justify-center border border-black/5" 
                                 :style="'background-color: ' + (settings.primary_color || '#1e5a7a')">
                                <template x-if="settings.banners.filter(b => b !== null).length > 0">
                                    <img :src="settings.banners.find(b => b !== null)" x-on:error="$el.style.display='none'" class="w-full h-full object-cover">
                                </template>
                                <template x-if="settings.banners.filter(b => b !== null).length === 0">
                                    <div class="text-white/80 font-bold text-[9px] tracking-widest uppercase flex items-center gap-1.5">
                                        <i class="fas fa-image"></i>
                                        <span>Banner Promo Toko</span>
                                    </div>
                                </template>
                                <div class="absolute inset-x-0 bottom-0 h-1/2" :style="'background: linear-gradient(to top, ' + (settings.primary_color || '#1e5a7a') + ' 0%, transparent 100%)'"></div>
                                <div class="absolute bottom-1 w-full flex justify-center gap-1 z-10">
                                    <template x-for="(_, i) in (settings.banners.filter(b => b !== null).length || 1)">
                                        <div class="w-1.5 h-1.5 rounded-full" :class="i === 0 ? 'bg-white' : 'bg-white/50'"></div>
                                    </template>
                                </div>
                            </div>

                            <!-- Real Categories Bar -->
                            <div class="flex items-center gap-1.5 overflow-hidden py-0.5">
                                <!-- All Category (Active) -->
                                <div class="flex flex-col items-center gap-0.5 shrink-0">
                                    <div class="w-9 h-9 rounded-[10px] flex items-center justify-center border-2 shadow-2xs" 
                                         :style="'border-color: ' + (settings.primary_color || '#1e5a7a') + '; background-color: ' + (settings.primary_color ? settings.primary_color + '12' : '#1c453212')">
                                        <i class="fas fa-star text-[11px]" :style="'color: ' + (settings.primary_color || '#1e5a7a')"></i>
                                    </div>
                                    <span class="text-[8px] font-bold" :style="'color: ' + (settings.primary_color || '#1e5a7a')">All</span>
                                </div>

                                <!-- Dynamic Real Shop Categories -->
                                <template x-for="cat in previewCategories" :key="cat.id">
                                    <div class="flex flex-col items-center gap-0.5 shrink-0">
                                        <div class="w-9 h-9 rounded-[10px] flex items-center justify-center border border-gray-200/80 bg-white shadow-2xs">
                                            <i class="fas text-[11px] text-gray-500" :class="getCategoryIcon(cat.name)"></i>
                                        </div>
                                        <span class="text-[8px] font-medium text-gray-600 truncate max-w-[44px]" x-text="cat.name"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Middle Part: Real Menu Items (Supports Grid, List, Compact, Cards) -->
                        <div class="my-auto py-1">
                            
                            <!-- 1. Grid Theme (2 Columns) -->
                            <div x-show="settings.theme_style === 'grid'" class="grid grid-cols-2 gap-1.5">
                                <template x-for="item in previewListProducts" :key="item.id">
                                    <div class="bg-white p-1.5 rounded-[12px] shadow-2xs border border-gray-100 flex flex-col justify-between relative overflow-hidden">
                                        <div class="w-full aspect-[4/3] bg-gray-100 rounded-[8px] mb-1 flex items-center justify-center text-gray-300 overflow-hidden relative">
                                            <template x-if="item.image_url">
                                                <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!item.image_url">
                                                <i class="fas fa-coffee text-base text-gray-300"></i>
                                            </template>
                                            <template x-if="item.is_best_seller">
                                                <span class="absolute top-1 left-1 bg-amber-500 text-white text-[7px] font-black px-1 rounded shadow-2xs">⭐ Best</span>
                                            </template>
                                            <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                <span class="absolute top-1 right-1 bg-red-600 text-white text-[7px] font-black px-1 rounded shadow-2xs" x-text="'-' + item.discount_percentage + '%'"></span>
                                            </template>
                                        </div>
                                        <h4 class="font-bold text-[10px] text-gray-800 leading-tight truncate" x-text="item.name"></h4>
                                        <div class="flex items-center justify-between mt-1">
                                            <div class="flex flex-col leading-none">
                                                <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                    <span class="text-[7.5px] text-gray-400 line-through" x-text="formatRp(item.price)"></span>
                                                </template>
                                                <span class="font-black text-[10px]" :style="'color: ' + (settings.primary_color || '#1e5a7a')" x-text="formatRp(item.effective_price || item.price)"></span>
                                            </div>
                                            <div class="w-4.5 h-4.5 rounded-full flex items-center justify-center text-white text-[7.5px] shadow-2xs" :style="'background-color: ' + (settings.primary_color || '#1e5a7a')">
                                                <i class="fas fa-plus"></i>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- 2. List Theme (GoFood Style Horizontal) -->
                            <div x-show="settings.theme_style === 'list'" class="flex flex-col gap-1.5">
                                <template x-for="item in previewListProducts" :key="item.id">
                                    <div class="bg-white p-1.5 rounded-[12px] shadow-2xs border border-gray-100 flex gap-2 items-center relative overflow-hidden">
                                        <div class="w-12 h-12 bg-gray-100 rounded-[8px] shrink-0 flex items-center justify-center text-gray-300 overflow-hidden relative">
                                            <template x-if="item.image_url">
                                                <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!item.image_url">
                                                <i class="fas fa-coffee text-sm text-gray-300"></i>
                                            </template>
                                            <template x-if="item.is_best_seller">
                                                <span class="absolute top-0.5 left-0.5 bg-amber-500 text-white text-[6px] font-black px-1 rounded shadow-2xs">⭐</span>
                                            </template>
                                        </div>
                                        <div class="flex-1 min-w-0 pr-5">
                                            <h4 class="font-bold text-[10.5px] text-gray-800 leading-tight truncate" x-text="item.name"></h4>
                                            <p class="text-[8px] text-gray-400 mt-0.5 line-clamp-1" x-text="item.description || 'Menu pilihan terbaik kami.'"></p>
                                            <div class="flex items-center gap-1 mt-0.5">
                                                <span class="font-black text-[10px]" :style="'color: ' + (settings.primary_color || '#1e5a7a')" x-text="formatRp(item.effective_price || item.price)"></span>
                                                <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                    <span class="text-[7.5px] text-gray-400 line-through" x-text="formatRp(item.price)"></span>
                                                </template>
                                                <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                    <span class="bg-red-500 text-white text-[7px] font-black px-1 rounded" x-text="'-' + item.discount_percentage + '%'"></span>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="absolute right-1.5 bottom-1.5 w-4.5 h-4.5 rounded-full flex items-center justify-center text-white text-[7.5px] shadow-2xs" :style="'background-color: ' + (settings.primary_color || '#1e5a7a')">
                                            <i class="fas fa-plus"></i>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- 3. Compact Theme (Dense Rows) -->
                            <div x-show="settings.theme_style === 'compact'" class="flex flex-col gap-1">
                                <template x-for="item in previewProducts" :key="item.id">
                                    <div class="bg-white px-2 py-1 rounded-[8px] shadow-2xs border border-gray-100 flex items-center justify-between">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <div class="w-6 h-6 bg-gray-100 rounded-[6px] shrink-0 flex items-center justify-center overflow-hidden">
                                                <template x-if="item.image_url">
                                                    <img :src="item.image_url" class="w-full h-full object-cover">
                                                </template>
                                                <template x-if="!item.image_url">
                                                    <i class="fas fa-coffee text-[9px] text-gray-400"></i>
                                                </template>
                                            </div>
                                            <div class="truncate leading-none">
                                                <h4 class="font-bold text-[10px] text-gray-800 truncate" x-text="item.name"></h4>
                                                <span class="font-bold text-[9px] mt-0.5 inline-block" :style="'color: ' + (settings.primary_color || '#1e5a7a')" x-text="formatRp(item.effective_price || item.price)"></span>
                                            </div>
                                        </div>
                                        <div class="w-4.5 h-4.5 rounded-[5px] flex items-center justify-center text-white text-[7.5px] shadow-2xs shrink-0" :style="'background-color: ' + (settings.primary_color || '#1e5a7a')">
                                            <i class="fas fa-plus"></i>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- 4. Hero Cards Theme -->
                            <div x-show="settings.theme_style === 'cards'" class="flex flex-col">
                                <template x-if="previewProducts.length > 0">
                                    <div class="bg-white rounded-[12px] shadow-2xs border border-gray-100 overflow-hidden relative">
                                        <div class="w-full h-18 bg-gray-100 flex items-center justify-center text-gray-300 overflow-hidden relative">
                                            <template x-if="previewProducts[0].image_url">
                                                <img :src="previewProducts[0].image_url" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!previewProducts[0].image_url">
                                                <i class="fas fa-coffee text-xl text-gray-300"></i>
                                            </template>
                                            <template x-if="previewProducts[0].is_best_seller">
                                                <span class="absolute top-1 left-1 bg-amber-500 text-white text-[7.5px] font-black px-1.5 py-0.2 rounded shadow-2xs">⭐ Best</span>
                                            </template>
                                            <template x-if="previewProducts[0].has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                <span class="absolute top-1 right-1 bg-red-600 text-white text-[7.5px] font-black px-1 rounded shadow-2xs" x-text="'-' + previewProducts[0].discount_percentage + '%'"></span>
                                            </template>
                                        </div>
                                        <div class="p-1.5">
                                            <h4 class="font-bold text-[10.5px] text-gray-800 leading-tight truncate" x-text="previewProducts[0].name"></h4>
                                            <p class="text-[8px] text-gray-400 line-clamp-1 mt-0.5" x-text="previewProducts[0].description || 'Menu unggulan terbaik dengan rasa istimewa.'"></p>
                                            <div class="flex items-center justify-between mt-1">
                                                <div class="flex items-center gap-1">
                                                    <span class="font-black text-[11px]" :style="'color: ' + (settings.primary_color || '#1e5a7a')" x-text="formatRp(previewProducts[0].effective_price || previewProducts[0].price)"></span>
                                                    <template x-if="previewProducts[0].has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                        <span class="text-[8px] text-gray-400 line-through" x-text="formatRp(previewProducts[0].price)"></span>
                                                    </template>
                                                </div>
                                                <div class="px-2 py-0.5 rounded text-white text-[8px] font-bold shadow-2xs" :style="'background-color: ' + (settings.primary_color || '#1e5a7a')">
                                                    + Tambah
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- 5. Sticker Grid Theme (Circle Image + Slanted Sticker Badge) -->
                            <div x-show="settings.theme_style === 'sticker'" class="grid grid-cols-2 gap-1.5">
                                <template x-for="item in previewGridProducts" :key="item.id">
                                    <div class="bg-white p-1.5 rounded-[12px] shadow-2xs border border-gray-200/90 flex flex-col justify-between relative overflow-hidden">
                                        <div>
                                            <h4 class="font-bold text-[9px] text-gray-900 leading-tight truncate" x-text="item.name"></h4>
                                            <p x-show="item.description" class="text-[7px] text-gray-400 line-clamp-1 mt-0.5" x-text="item.description"></p>
                                        </div>
                                        <div class="relative my-1 flex items-center justify-center">
                                            <div class="w-11 h-11 rounded-full bg-gray-100 border border-black/10 overflow-hidden flex items-center justify-center relative shadow-2xs">
                                                <img :src="item.image_url || '/Assests/null%20image.webp'" 
                                                     x-on:error="$event.target.src = '/Assests/null%20image.webp'" 
                                                     :alt="item.name" 
                                                     class="w-full h-full object-cover">
                                            </div>
                                            <!-- Slanted Yellow Sticker Price Badge -->
                                            <span class="absolute -top-0.5 -right-0.5 bg-[#fde047] text-gray-950 text-[7px] font-black px-1.5 py-0.2 rounded -rotate-6 shadow-2xs border border-black/15 z-10" x-text="formatStickerPrice(item.effective_price || item.price)"></span>
                                            <template x-if="item.is_best_seller">
                                                <span class="absolute bottom-0 left-0 bg-amber-500 text-white text-[6px] font-black px-1 py-0.2 rounded-full shadow-2xs">⭐</span>
                                            </template>
                                        </div>
                                        <div class="mt-auto pt-0.5 flex items-center justify-between">
                                            <div class="flex items-center gap-1 flex-wrap leading-none">
                                                <span class="font-black text-[8.5px]" :style="'color: ' + (settings.primary_color || '#1e5a7a')" x-text="formatRp(item.effective_price || item.price)"></span>
                                                <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                    <span class="text-[6.5px] text-gray-400 line-through" x-text="formatRp(item.price)"></span>
                                                </template>
                                                <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                    <span class="bg-red-500 text-white text-[6px] font-black px-0.5 rounded" x-text="'-' + item.discount_percentage + '%'"></span>
                                                </template>
                                            </div>
                                            <div class="w-4.5 h-4.5 rounded-full border border-gray-800 flex items-center justify-center text-gray-800 text-[7px] shadow-2xs shrink-0">
                                                <i class="fas fa-plus"></i>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- 6. Bistro List Theme (Minimalist Circular Dish Row) -->
                            <div x-show="settings.theme_style === 'bistro'" class="flex flex-col gap-1.5">
                                <template x-for="item in previewListProducts" :key="item.id">
                                    <div class="bg-white p-2 rounded-[12px] shadow-2xs border border-gray-200/90 flex gap-2 items-center relative overflow-hidden">
                                        <div class="w-11 h-11 rounded-full bg-gray-100 border border-black/10 shrink-0 flex items-center justify-center text-gray-300 overflow-hidden relative shadow-2xs">
                                            <img :src="item.image_url || '/Assests/null%20image.webp'" 
                                                 x-on:error="$event.target.src = '/Assests/null%20image.webp'" 
                                                 :alt="item.name" 
                                                 class="w-full h-full object-cover">
                                            <template x-if="item.is_best_seller">
                                                <span class="absolute top-0.5 left-0.5 bg-amber-500 text-white text-[6px] font-black px-1 rounded-full shadow-2xs">⭐</span>
                                            </template>
                                        </div>
                                        <div class="flex-1 min-w-0 pr-6">
                                            <h4 class="font-bold text-[10px] text-gray-900 leading-tight truncate" x-text="item.name"></h4>
                                            <p class="text-[7.5px] text-gray-400 mt-0.5 line-clamp-1" x-text="item.description || 'Menu pilihan lezat'"></p>
                                            <div class="flex items-center gap-1 mt-0.5">
                                                <span class="font-black text-[9.5px]" :style="'color: ' + (settings.primary_color || '#1e5a7a')" x-text="formatRp(item.effective_price || item.price)"></span>
                                                <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                    <span class="text-[7px] text-gray-400 line-through" x-text="formatRp(item.price)"></span>
                                                </template>
                                                <template x-if="item.has_active_discount && (settings.discount_settings?.show_discount_badge ?? true)">
                                                    <span class="bg-red-500 text-white text-[6.5px] font-black px-0.5 rounded" x-text="'-' + item.discount_percentage + '%'"></span>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="absolute right-1.5 bottom-2 w-5 h-5 rounded-full border border-gray-800 flex items-center justify-center text-gray-800 text-[8px] shadow-2xs">
                                            <i class="fas fa-plus"></i>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Bottom Part: Floating Cart Bar & Home Indicator -->
                        <div class="shrink-0 pt-0.5 space-y-1">
                            <!-- Floating Cart Button -->
                            <div class="w-full h-8 rounded-full shadow-sm flex items-center justify-between px-3 text-white" 
                                 :style="'background-color: ' + (settings.primary_color || '#1e5a7a')">
                                <div class="flex flex-col justify-center leading-none">
                                    <span class="text-[6.5px] text-white/75 font-semibold">Total Pesanan</span>
                                    <span class="font-bold text-[10px] mt-0.5">Rp 100.000</span>
                                </div>
                                <div class="bg-white px-2 py-0.5 rounded-full font-bold shadow-xs flex items-center gap-1" 
                                     :style="'color: ' + (settings.primary_color || '#1e5a7a')">
                                    <i class="fas fa-shopping-cart text-[8px]"></i>
                                    <span class="bg-gray-800 text-white text-[7.5px] px-1 py-0.2 rounded-full">5</span>
                                </div>
                            </div>

                            <!-- iOS Home Indicator Bar -->
                            <div class="w-20 h-0.5 bg-gray-400/70 rounded-full mx-auto"></div>
                        </div>

                    </div>
                </div>
            </div>
            
            <p class="text-center text-[11px] text-muted mt-2">
                <i class="fas fa-eye mr-1 text-primary"></i> Live preview mencerminkan tampilan asli customer.
            </p>
        </div>
    </div>
</div>
