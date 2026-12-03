@extends('Admin.Users.layout')

@section('pageTitle', 'WhatsApp Toko')

@section('content')
    <div class="space-y-6" x-data="whatsappOwnerConsole({
        initialStatus: @js($connection->status ?? 'disconnected'),
        initialPhone: @js($connection->phone_number ?? ''),
        isConfigured: @js($isConfigured),
        settings: @js($settings),
        customerCount: @js($customerCount),
        shopName: @js($shop->name),
        connectUrl: @js(route('api.wa.connect')),
        statusUrl: @js(route('api.wa.status')),
        disconnectUrl: @js(route('api.wa.disconnect')),
        testSendUrl: @js(route('api.wa.test-send')),
        saveSettingsUrl: @js(route('api.wa.settings')),
        sendPromoUrl: @js(route('api.wa.promo')),
        csrfToken: @js(csrf_token())
    })">
        {{-- Page Header --}}
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-[25px] font-semibold leading-tight tracking-tight text-[#111827]">WhatsApp Toko</h1>
                <p class="mt-0.5 text-[13px] text-[#53565a]">
                    Kelola koneksi nomor WhatsApp toko, template struk pesanan, info pesanan siap, dan promo pelanggan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-[12px] font-semibold"
                      :class="{
                          'border-emerald-200 bg-emerald-50 text-emerald-700': status === 'connected',
                          'border-amber-200 bg-amber-50 text-amber-700': status === 'qr' || status === 'connecting',
                          'border-gray-200 bg-gray-100 text-gray-700': status === 'disconnected'
                      }">
                    <span class="h-2 w-2 rounded-full"
                          :class="{
                              'bg-emerald-500': status === 'connected',
                              'bg-amber-500 animate-pulse': status === 'qr' || status === 'connecting',
                              'bg-gray-400': status === 'disconnected'
                          }"></span>
                    <span x-text="statusLabel()">Belum Terhubung</span>
                </span>
            </div>
        </header>

        @if(! $isConfigured)
            <div class="rounded-[14px] border border-amber-200 bg-amber-50 p-4 text-[13px] text-amber-900">
                Layanan WhatsApp sedang dalam konfigurasi admin platform. Silakan coba beberapa saat lagi atau hubungi tim support OQARI Plus.
            </div>
        @endif

        <div x-show="feedback.message" x-cloak
             class="rounded-[12px] border px-4 py-3 text-[13px] font-medium"
             :class="feedback.type === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
             x-text="feedback.message"></div>

        {{-- Navigation Tabs (Sparta Style) --}}
        <nav class="flex items-center gap-2 overflow-x-auto border-b border-[#e9ebf0] pb-0 hide-scroll" aria-label="Menu WhatsApp Toko">
            <button type="button" @click="activeTab = 'connection'"
                    :class="activeTab === 'connection' ? 'bg-[#fff4ed] text-[#df5826] font-bold border-b-2 border-[#df5826]' : 'text-[#53565a] hover:text-[#111827] font-medium border-b-2 border-transparent'"
                    class="inline-flex cursor-pointer items-center gap-2 whitespace-nowrap rounded-t-[10px] px-4 py-3 text-[13px] transition">
                <i class="fab fa-whatsapp text-[14px]" aria-hidden="true"></i>
                <span>Koneksi WhatsApp</span>
            </button>

            <button type="button" @click="activeTab = 'receipt'"
                    :class="activeTab === 'receipt' ? 'bg-[#fff4ed] text-[#df5826] font-bold border-b-2 border-[#df5826]' : 'text-[#53565a] hover:text-[#111827] font-medium border-b-2 border-transparent'"
                    class="inline-flex cursor-pointer items-center gap-2 whitespace-nowrap rounded-t-[10px] px-4 py-3 text-[13px] transition">
                <i class="fas fa-receipt text-[12px]" aria-hidden="true"></i>
                <span>Custom Struk Pesanan</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                      :class="settings.receipt.enabled ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                      x-text="settings.receipt.enabled ? 'Aktif' : 'Off'"></span>
            </button>

            <button type="button" @click="activeTab = 'ready'"
                    :class="activeTab === 'ready' ? 'bg-[#fff4ed] text-[#df5826] font-bold border-b-2 border-[#df5826]' : 'text-[#53565a] hover:text-[#111827] font-medium border-b-2 border-transparent'"
                    class="inline-flex cursor-pointer items-center gap-2 whitespace-nowrap rounded-t-[10px] px-4 py-3 text-[13px] transition">
                <i class="fas fa-bell text-[12px]" aria-hidden="true"></i>
                <span>Info Pesanan Siap</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                      :class="settings.order_ready.enabled ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                      x-text="settings.order_ready.enabled ? 'Aktif' : 'Off'"></span>
            </button>

            <button type="button" @click="activeTab = 'promo'"
                    :class="activeTab === 'promo' ? 'bg-[#fff4ed] text-[#df5826] font-bold border-b-2 border-[#df5826]' : 'text-[#53565a] hover:text-[#111827] font-medium border-b-2 border-transparent'"
                    class="inline-flex cursor-pointer items-center gap-2 whitespace-nowrap rounded-t-[10px] px-4 py-3 text-[13px] transition">
                <i class="fas fa-bullhorn text-[12px]" aria-hidden="true"></i>
                <span>Promo &amp; Penawaran</span>
            </button>
        </nav>

        {{-- TAB 1: KONEKSI WHATSAPP --}}
        <section x-show="activeTab === 'connection'" class="max-w-2xl">
            <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 sm:p-8 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] space-y-6">
                <div class="flex items-start gap-3.5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-emerald-50 text-emerald-600">
                        <i class="fab fa-whatsapp text-[24px]" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-[17px] font-bold text-[#111827]">Hubungkan Nomor WhatsApp Toko</h2>
                        <p class="mt-0.5 text-[13px] text-[#7f837e]">Scan barcode menggunakan WhatsApp di HP Anda agar toko bisa mengirim pesan otomatis.</p>
                    </div>
                </div>

                {{-- Disconnected --}}
                <div x-show="status === 'disconnected'" class="rounded-[14px] border border-dashed border-[#e9ebf0] bg-[#f8f9fa] p-8 text-center space-y-4">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-[#53565a] shadow-2xs">
                        <i class="fas fa-mobile-screen-button text-[22px]" aria-hidden="true"></i>
                    </div>
                    <div class="max-w-sm mx-auto">
                        <p class="text-[15px] font-bold text-[#111827]">WhatsApp Belum Terhubung</p>
                        <p class="mt-1 text-[12.5px] text-[#7f837e]">Klik tombol di bawah untuk memunculkan QR Code penautan perangkat.</p>
                    </div>
                    <button type="button" @click="connect()" :disabled="busy || !isConfigured"
                            class="inline-flex h-[44px] cursor-pointer items-center justify-center gap-2 rounded-[10px] bg-[#df5826] px-6 text-[13px] font-semibold text-white shadow-[0px_2px_4px_rgba(223,88,38,0.25)] transition hover:bg-[#c94d00] disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="fas fa-qrcode text-[13px]" aria-hidden="true"></i>
                        <span x-text="busy ? 'Menyiapkan QR...' : 'Hubungkan WhatsApp'">Hubungkan WhatsApp</span>
                    </button>
                </div>

                {{-- Connecting --}}
                <div x-show="status === 'connecting'" x-cloak class="rounded-[14px] border border-amber-200 bg-amber-50/60 p-8 text-center space-y-3">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-amber-600 shadow-2xs">
                        <i class="fas fa-spinner fa-spin text-[22px]" aria-hidden="true"></i>
                    </div>
                    <p class="text-[15px] font-bold text-[#111827]">Membuat QR Code...</p>
                    <p class="text-[12.5px] text-[#53565a]">Tunggu sebentar, QR Code akan muncul otomatis di sini.</p>
                </div>

                {{-- QR Ready --}}
                <div x-show="status === 'qr' && qrImageSrc" x-cloak class="rounded-[14px] border border-[#ffd2b8] bg-[#fff6f0]/60 p-6 text-center space-y-5">
                    <div class="mx-auto inline-flex items-center justify-center rounded-[16px] border border-[#e9ebf0] bg-white p-3.5 shadow-xs">
                        <img :src="qrImageSrc" alt="QR Code WhatsApp" class="h-56 w-56 object-contain">
                    </div>
                    <div class="mx-auto max-w-md rounded-[12px] border border-[#f1f3f5] bg-white p-4 text-left space-y-1.5">
                        <p class="text-[13px] font-bold text-[#111827]">Cara Scan QR Code:</p>
                        <ol class="list-decimal list-inside space-y-1 text-[12.5px] text-[#53565a]">
                            <li>Buka aplikasi <strong>WhatsApp</strong> di HP Anda</li>
                            <li>Masuk ke menu <strong>Perangkat Tertaut</strong></li>
                            <li>Ketuk <strong>Tautkan Perangkat</strong> lalu arahkan kamera ke QR ini</li>
                        </ol>
                    </div>
                    <button type="button" @click="disconnect()" :disabled="busy"
                            class="inline-flex h-[38px] cursor-pointer items-center gap-1.5 rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[12.5px] font-semibold text-[#53565a] hover:text-red-600">
                        <span>Batalkan</span>
                    </button>
                </div>

                {{-- Connected --}}
                <div x-show="status === 'connected'" x-cloak class="rounded-[14px] border border-emerald-200 bg-emerald-50/60 p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <i class="fas fa-check text-[16px]" aria-hidden="true"></i>
                            </span>
                            <div>
                                <p class="text-[15px] font-bold text-emerald-900">
                                    WhatsApp Terhubung <span x-show="phoneNumber" x-text="'· +' + phoneNumber" class="font-mono text-[13px] font-semibold"></span>
                                </p>
                                <p class="text-[12.5px] text-emerald-700">Siap mengirim struk pesanan, info pesanan siap &amp; promo pelanggan.</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="showTestForm = !showTestForm"
                                    class="inline-flex h-[38px] cursor-pointer items-center gap-1.5 rounded-[10px] border border-emerald-300 bg-white px-4 text-[12.5px] font-semibold text-emerald-800 hover:bg-emerald-50">
                                <i class="fas fa-paper-plane text-[11px]" aria-hidden="true"></i>
                                <span>Tes Kirim Pesan</span>
                            </button>
                            <button type="button" @click="disconnect()" :disabled="busy"
                                    class="inline-flex h-[38px] cursor-pointer items-center gap-1.5 rounded-[10px] border border-red-200 bg-white px-4 text-[12.5px] font-semibold text-red-600 transition hover:bg-red-50 disabled:opacity-50">
                                <i class="fas fa-power-off text-[11px]" aria-hidden="true"></i>
                                <span x-text="busy ? 'Memutuskan...' : 'Putuskan'">Putuskan</span>
                            </button>
                        </div>
                    </div>

                    <form x-show="showTestForm" x-cloak @submit.prevent="sendTestMessage()" class="grid gap-3 border-t border-emerald-200 pt-4 sm:grid-cols-12 sm:items-end">
                        <div class="sm:col-span-4">
                            <label class="block text-[11.5px] font-semibold text-[#111827]">Nomor Tujuan Tes</label>
                            <input type="text" x-model="testForm.phone" required placeholder="08123456789"
                                   class="mt-1 block h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-[12.5px] text-[#111827] focus:border-[#df5826] focus:outline-none">
                        </div>
                        <div class="sm:col-span-5">
                            <label class="block text-[11.5px] font-semibold text-[#111827]">Isi Pesan Tes</label>
                            <input type="text" x-model="testForm.message" required
                                   class="mt-1 block h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-[12.5px] text-[#111827] focus:border-[#df5826] focus:outline-none">
                        </div>
                        <div class="sm:col-span-3">
                            <button type="submit" :disabled="testBusy"
                                    class="inline-flex h-[40px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-[10px] bg-emerald-600 px-4 text-[12.5px] font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">
                                <span x-text="testBusy ? 'Mengirim...' : 'Kirim Tes'">Kirim Tes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        {{-- TAB 2: CUSTOM STRUK PESANAN --}}
        <section x-show="activeTab === 'receipt'" x-cloak class="grid gap-6 lg:grid-cols-12">
            <form @submit.prevent="saveSettings()" class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] space-y-5 lg:col-span-7">
                <div class="flex items-start justify-between gap-4 border-b border-[#f1f3f5] pb-4">
                    <div>
                        <h2 class="text-[16px] font-bold text-[#111827]">Kirim Struk &amp; Konfirmasi Pesanan</h2>
                        <p class="mt-0.5 text-[12px] text-[#7f837e]">Otomatis dikirim ke WhatsApp pelanggan setiap ada pesanan baru.</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center shrink-0">
                        <input type="checkbox" x-model="settings.receipt.enabled" class="peer sr-only">
                        <div class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-[#df5826] after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-full"></div>
                    </label>
                </div>

                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] font-semibold text-[#7f837e] mr-1">Sisipkan data:</span>
                        <template x-for="tag in ['{nama_pelanggan}', '{nama_toko}', '{outlet}', '{no_order}', '{daftar_menu}', '{total}', '{link_struk}']" :key="tag">
                            <button type="button" @click="insertVar('receipt', tag)"
                                    class="cursor-pointer rounded-md border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-0.5 font-mono text-[10.5px] font-medium text-[#53565a] hover:border-[#ffd2b8] hover:bg-[#fff6f0] hover:text-[#df5826]"
                                    x-text="tag"></button>
                        </template>
                    </div>
                    <textarea rows="6" x-model="settings.receipt.template"
                              class="block w-full rounded-[12px] border border-[#e9ebf0] bg-white p-3.5 text-[13px] leading-relaxed text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"></textarea>
                </div>

                <div class="rounded-[12px] border border-[#f1f3f5] bg-[#f8f9fa] p-4 space-y-3">
                    <label class="flex cursor-pointer items-center justify-between gap-2 text-[12.5px] font-semibold text-[#111827]">
                        <span>Lampirkan gambar pada pesan struk (opsional)</span>
                        <input type="checkbox" x-model="settings.receipt.include_image" class="rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
                    </label>
                    <div x-show="settings.receipt.include_image" x-cloak class="flex flex-wrap items-center gap-3">
                        <input type="file" accept="image/*" @change="onFileSelect('receipt', $event)"
                               class="text-[11.5px] text-[#53565a] file:mr-3 file:rounded-lg file:border-0 file:bg-[#fff6f0] file:px-3 py-1.5 file:text-[11.5px] file:font-semibold file:text-[#df5826]">
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit" :disabled="savingSettings"
                            class="inline-flex h-[40px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-5 text-[13px] font-semibold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50">
                        <i class="fas fa-save text-[12px]" aria-hidden="true"></i>
                        <span x-text="savingSettings ? 'Menyimpan...' : 'Simpan Template Struk'">Simpan Template Struk</span>
                    </button>
                </div>
            </form>

            {{-- Live WhatsApp Preview --}}
            <div class="lg:col-span-5">
                <div class="rounded-[16px] border border-[#e9ebf0] bg-[#efeae2] p-5 shadow-2xs space-y-3">
                    <div class="flex items-center gap-2 text-[12px] font-bold text-[#53565a]">
                        <i class="fab fa-whatsapp text-emerald-600 text-[15px]"></i>
                        <span>Preview Tampilan Chat Pelanggan</span>
                    </div>
                    <div class="max-w-sm rounded-2xl rounded-tl-xs bg-white p-3.5 shadow-xs space-y-2">
                        <img x-show="settings.receipt.include_image && (receiptPreviewUrl || settings.receipt.image_url)"
                             :src="receiptPreviewUrl || settings.receipt.image_url" alt="Preview"
                             class="w-full max-h-44 rounded-xl object-cover">
                        <p class="whitespace-pre-line text-[12.5px] leading-relaxed text-[#111827]" x-text="previewText('receipt')"></p>
                        <p class="text-right text-[10px] text-gray-400">12:30 ✓✓</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 3: INFO PESANAN SIAP --}}
        <section x-show="activeTab === 'ready'" x-cloak class="grid gap-6 lg:grid-cols-12">
            <form @submit.prevent="saveSettings()" class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] space-y-5 lg:col-span-7">
                <div class="flex items-start justify-between gap-4 border-b border-[#f1f3f5] pb-4">
                    <div>
                        <h2 class="text-[16px] font-bold text-[#111827]">Notifikasi Pesanan Siap Diambil</h2>
                        <p class="mt-0.5 text-[12px] text-[#7f837e]">Otomatis mengirim WhatsApp saat dapur menandai pesanan <strong>Siap Disajikan</strong>.</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center shrink-0">
                        <input type="checkbox" x-model="settings.order_ready.enabled" class="peer sr-only">
                        <div class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-[#df5826] after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-full"></div>
                    </label>
                </div>

                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] font-semibold text-[#7f837e] mr-1">Sisipkan data:</span>
                        <template x-for="tag in ['{nama_pelanggan}', '{nama_toko}', '{outlet}', '{no_order}']" :key="tag">
                            <button type="button" @click="insertVar('order_ready', tag)"
                                    class="cursor-pointer rounded-md border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-0.5 font-mono text-[10.5px] font-medium text-[#53565a] hover:border-[#ffd2b8] hover:bg-[#fff6f0] hover:text-[#df5826]"
                                    x-text="tag"></button>
                        </template>
                    </div>
                    <textarea rows="4" x-model="settings.order_ready.template"
                              class="block w-full rounded-[12px] border border-[#e9ebf0] bg-white p-3.5 text-[13px] leading-relaxed text-[#111827] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"></textarea>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit" :disabled="savingSettings"
                            class="inline-flex h-[40px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-5 text-[13px] font-semibold text-white shadow-xs transition hover:bg-[#c94d00] disabled:opacity-50">
                        <i class="fas fa-save text-[12px]" aria-hidden="true"></i>
                        <span x-text="savingSettings ? 'Menyimpan...' : 'Simpan Pengaturan'">Simpan Pengaturan</span>
                    </button>
                </div>
            </form>

            {{-- Live WhatsApp Preview --}}
            <div class="lg:col-span-5">
                <div class="rounded-[16px] border border-[#e9ebf0] bg-[#efeae2] p-5 shadow-2xs space-y-3">
                    <div class="flex items-center gap-2 text-[12px] font-bold text-[#53565a]">
                        <i class="fab fa-whatsapp text-emerald-600 text-[15px]"></i>
                        <span>Preview Tampilan Chat Pelanggan</span>
                    </div>
                    <div class="max-w-sm rounded-2xl rounded-tl-xs bg-white p-3.5 shadow-xs space-y-2">
                        <p class="whitespace-pre-line text-[12.5px] leading-relaxed text-[#111827]" x-text="previewText('order_ready')"></p>
                        <p class="text-right text-[10px] text-gray-400">12:45 ✓✓</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 4: PROMO & PENAWARAN --}}
        <section x-show="activeTab === 'promo'" x-cloak class="grid gap-6 lg:grid-cols-12">
            <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] space-y-5 lg:col-span-7">
                <div class="border-b border-[#f1f3f5] pb-4">
                    <h2 class="text-[16px] font-bold text-[#111827]">Kirim Penawaran &amp; Promo Pelanggan</h2>
                    <p class="mt-0.5 text-[12px] text-[#7f837e]">Kirim info promo atau menu baru ke pelanggan yang pernah memesan ({{ $customerCount }} kontak tercatat).</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#111827]">Kirim Ke Siapa?</label>
                        <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                            <button type="button" @click="promoForm.target = 'all_customers'"
                                    :class="promoForm.target === 'all_customers' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826]' : 'border-[#e9ebf0] bg-white text-[#53565a]'"
                                    class="cursor-pointer rounded-[10px] border px-3 py-2.5 text-[12.5px] font-semibold transition">
                                Pelanggan Tercatat ({{ $customerCount }})
                            </button>
                            <button type="button" @click="promoForm.target = 'manual'"
                                    :class="promoForm.target === 'manual' ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826]' : 'border-[#e9ebf0] bg-white text-[#53565a]'"
                                    class="cursor-pointer rounded-[10px] border px-3 py-2.5 text-[12.5px] font-semibold transition">
                                Nomor Tertentu
                            </button>
                        </div>
                    </div>

                    @if($outlets->isNotEmpty())
                        <div x-show="promoForm.target === 'all_customers'">
                            <label class="block text-[12px] font-semibold text-[#111827]">Filter Outlet (Opsional)</label>
                            <select x-model="promoForm.branch_id"
                                    class="mt-1.5 block h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-[13px] text-[#111827] focus:border-[#df5826] focus:outline-none">
                                <option value="">Semua Outlet</option>
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div x-show="promoForm.target === 'manual'" x-cloak>
                        <label class="block text-[12px] font-semibold text-[#111827]">Nomor WhatsApp Tujuan</label>
                        <input type="text" x-model="promoForm.manual_phone" placeholder="Contoh: 08123456789"
                               class="mt-1.5 block h-[40px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[13px] text-[#111827] focus:border-[#df5826] focus:outline-none">
                    </div>

                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="block text-[12px] font-semibold text-[#111827]">Isi Pesan Penawaran</label>
                            <div class="flex gap-1.5">
                                <button type="button" @click="insertVar('promo', '{nama_pelanggan}')" class="cursor-pointer rounded-md border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-0.5 font-mono text-[10.5px] text-[#53565a] hover:text-[#df5826]">+{nama_pelanggan}</button>
                                <button type="button" @click="insertVar('promo', '{nama_toko}')" class="cursor-pointer rounded-md border border-[#e9ebf0] bg-[#f8f9fa] px-2 py-0.5 font-mono text-[10.5px] text-[#53565a] hover:text-[#df5826]">+{nama_toko}</button>
                            </div>
                        </div>
                        <textarea rows="4" x-model="settings.promo.template"
                                  class="block w-full rounded-[12px] border border-[#e9ebf0] bg-white p-3.5 text-[13px] leading-relaxed text-[#111827] focus:border-[#df5826] focus:outline-none"></textarea>
                    </div>

                    <div class="rounded-[12px] border border-[#f1f3f5] bg-[#f8f9fa] p-4 space-y-3">
                        <label class="flex cursor-pointer items-center justify-between gap-2 text-[12.5px] font-semibold text-[#111827]">
                            <span>Sertakan gambar poster promo (opsional)</span>
                            <input type="checkbox" x-model="settings.promo.include_image" class="rounded border-gray-300 text-[#df5826] focus:ring-[#df5826]">
                        </label>
                        <div x-show="settings.promo.include_image" x-cloak>
                            <input type="file" accept="image/*" @change="onFileSelect('promo', $event)"
                                   class="text-[11.5px] text-[#53565a] file:mr-3 file:rounded-lg file:border-0 file:bg-[#fff6f0] file:px-3 file:py-1.5 file:text-[11.5px] file:font-semibold file:text-[#df5826]">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <button type="button" @click="saveSettings()" :disabled="savingSettings"
                                class="inline-flex h-[40px] cursor-pointer items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[13px] font-semibold text-[#53565a] hover:bg-gray-50 disabled:opacity-50">
                            <i class="fas fa-save text-[12px]" aria-hidden="true"></i>
                            <span>Simpan Template</span>
                        </button>
                        <button type="button" @click="sendPromo()" :disabled="promoBusy || status !== 'connected'"
                                class="inline-flex h-[40px] cursor-pointer items-center gap-2 rounded-[10px] bg-[#df5826] px-5 text-[13px] font-semibold text-white shadow-xs transition hover:bg-[#c94d00] disabled:cursor-not-allowed disabled:opacity-50">
                            <i class="fas fa-paper-plane text-[12px]" aria-hidden="true"></i>
                            <span x-text="promoBusy ? 'Mengirim...' : 'Kirim Penawaran Sekarang'">Kirim Penawaran Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Live WhatsApp Preview --}}
            <div class="lg:col-span-5">
                <div class="rounded-[16px] border border-[#e9ebf0] bg-[#efeae2] p-5 shadow-2xs space-y-3">
                    <div class="flex items-center gap-2 text-[12px] font-bold text-[#53565a]">
                        <i class="fab fa-whatsapp text-emerald-600 text-[15px]"></i>
                        <span>Preview Tampilan Chat Promo</span>
                    </div>
                    <div class="max-w-sm rounded-2xl rounded-tl-xs bg-white p-3.5 shadow-xs space-y-2">
                        <img x-show="settings.promo.include_image && (promoPreviewUrl || settings.promo.image_url)"
                             :src="promoPreviewUrl || settings.promo.image_url" alt="Poster promo"
                             class="w-full max-h-44 rounded-xl object-cover">
                        <p class="whitespace-pre-line text-[12.5px] leading-relaxed text-[#111827]" x-text="previewText('promo')"></p>
                        <p class="text-right text-[10px] text-gray-400">13:00 ✓✓</p>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        function whatsappOwnerConsole(config) {
            return {
                activeTab: 'connection',
                status: config.initialStatus || 'disconnected',
                phoneNumber: config.initialPhone || '',
                qrImageSrc: '',
                busy: false,
                testBusy: false,
                promoBusy: false,
                savingSettings: false,
                showTestForm: false,
                pollTimer: null,
                isConfigured: Boolean(config.isConfigured),
                settings: config.settings,
                receiptImageFile: null,
                promoImageFile: null,
                receiptPreviewUrl: '',
                promoPreviewUrl: '',
                feedback: { type: 'success', message: '' },
                testForm: {
                    phone: '',
                    message: 'Halo! Ini pesan uji coba dari ' + (config.shopName || 'Toko') + '.',
                },
                promoForm: {
                    target: 'all_customers',
                    branch_id: '',
                    manual_phone: '',
                },
                init() {
                    if (this.isConfigured && ['connecting', 'qr', 'connected'].includes(this.status)) {
                        this.fetchStatus();
                    }
                    if (this.status === 'connecting' || this.status === 'qr') {
                        this.startPolling();
                    }
                },
                statusLabel() {
                    if (this.status === 'connected') return 'Terhubung';
                    if (this.status === 'qr') return 'Siap Scan QR';
                    if (this.status === 'connecting') return 'Menyiapkan QR...';
                    return 'Belum Terhubung';
                },
                insertVar(section, tag) {
                    const current = this.settings[section]?.template || '';
                    this.settings[section].template = current + (current.endsWith(' ') || current === '' ? '' : ' ') + tag;
                },
                onFileSelect(section, event) {
                    const file = event.target.files[0] || null;
                    if (section === 'receipt') {
                        this.receiptImageFile = file;
                        this.receiptPreviewUrl = file ? URL.createObjectURL(file) : '';
                    } else {
                        this.promoImageFile = file;
                        this.promoPreviewUrl = file ? URL.createObjectURL(file) : '';
                    }
                },
                previewText(section) {
                    const tpl = this.settings[section]?.template || '';
                    return tpl
                        .replaceAll('{nama_pelanggan}', 'Budi')
                        .replaceAll('{nama_toko}', config.shopName || 'Nama Toko')
                        .replaceAll('{outlet}', 'Outlet Pusat')
                        .replaceAll('{no_order}', '1042')
                        .replaceAll('{daftar_menu}', '• 2x Sultan Burger\n• 1x Es Kopi Susu')
                        .replaceAll('{total}', 'Rp 75.000')
                        .replaceAll('{link_struk}', 'https://oqariplus.appku.site/receipt/1042');
                },
                async connect() {
                    this.busy = true;
                    this.feedback = { type: 'success', message: '' };
                    try {
                        const res = await fetch(config.connectUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                            body: JSON.stringify({ session: 'default' }),
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal memulai koneksi WhatsApp.');
                        this.status = data?.data?.status || 'connecting';
                        await this.fetchStatus();
                        if (this.status !== 'connected') this.startPolling();
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                    } finally {
                        this.busy = false;
                    }
                },
                async fetchStatus() {
                    try {
                        const res = await fetch(config.statusUrl, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal memeriksa status WhatsApp.');

                        const payload = data?.data || {};
                        this.status = payload.status || 'disconnected';
                        if (payload.phoneNumber || payload.phone) {
                            this.phoneNumber = String(payload.phoneNumber || payload.phone).replace(/^\+/, '');
                        }
                        const qrData = payload.qrDataUrl || payload.qr || '';
                        if (this.status === 'qr' && qrData) {
                            this.qrImageSrc = qrData;
                        } else if (this.status === 'connected' || this.status === 'disconnected') {
                            this.stopPolling();
                            this.qrImageSrc = '';
                        }
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                        this.stopPolling();
                    }
                },
                startPolling() {
                    this.stopPolling();
                    this.pollTimer = setInterval(() => this.fetchStatus(), 2500);
                },
                stopPolling() {
                    if (this.pollTimer) {
                        clearInterval(this.pollTimer);
                        this.pollTimer = null;
                    }
                },
                async disconnect() {
                    this.busy = true;
                    this.stopPolling();
                    this.feedback = { type: 'success', message: '' };
                    try {
                        const res = await fetch(config.disconnectUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                            body: JSON.stringify({ session: 'default' }),
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal memutuskan koneksi WhatsApp.');
                        this.status = 'disconnected';
                        this.phoneNumber = '';
                        this.qrImageSrc = '';
                        this.showTestForm = false;
                        this.feedback = { type: 'success', message: 'WhatsApp toko berhasil diputuskan.' };
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                    } finally {
                        this.busy = false;
                    }
                },
                async sendTestMessage() {
                    this.testBusy = true;
                    this.feedback = { type: 'success', message: '' };
                    try {
                        const res = await fetch(config.testSendUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                            body: JSON.stringify({ phone: this.testForm.phone, message: this.testForm.message, priority: 'normal' }),
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal mengirim pesan tes.');
                        this.feedback = { type: 'success', message: 'Pesan tes berhasil dikirim ke WhatsApp tujuan.' };
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                    } finally {
                        this.testBusy = false;
                    }
                },
                async saveSettings() {
                    this.savingSettings = true;
                    this.feedback = { type: 'success', message: '' };
                    try {
                        const fd = new FormData();
                        fd.append('receipt_enabled', this.settings.receipt.enabled ? '1' : '0');
                        fd.append('receipt_template', this.settings.receipt.template || '');
                        fd.append('receipt_include_image', this.settings.receipt.include_image ? '1' : '0');
                        if (this.receiptImageFile) fd.append('receipt_image', this.receiptImageFile);

                        fd.append('order_ready_enabled', this.settings.order_ready.enabled ? '1' : '0');
                        fd.append('order_ready_template', this.settings.order_ready.template || '');

                        fd.append('promo_enabled', this.settings.promo.enabled ? '1' : '0');
                        fd.append('promo_template', this.settings.promo.template || '');
                        fd.append('promo_include_image', this.settings.promo.include_image ? '1' : '0');
                        if (this.promoImageFile) fd.append('promo_image', this.promoImageFile);

                        const res = await fetch(config.saveSettingsUrl, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                            body: fd,
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal menyimpan pengaturan.');
                        if (data.settings) this.settings = data.settings;
                        this.receiptImageFile = null;
                        this.promoImageFile = null;
                        this.feedback = { type: 'success', message: data.message || 'Pengaturan berhasil disimpan.' };
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                    } finally {
                        this.savingSettings = false;
                    }
                },
                async sendPromo() {
                    this.promoBusy = true;
                    this.feedback = { type: 'success', message: '' };
                    try {
                        const res = await fetch(config.sendPromoUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                            body: JSON.stringify({
                                target: this.promoForm.target,
                                branch_id: this.promoForm.branch_id || null,
                                manual_phone: this.promoForm.manual_phone || null,
                                message: this.settings.promo.template || '',
                                include_image: Boolean(this.settings.promo.include_image),
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal mengirim penawaran.');
                        this.feedback = { type: 'success', message: data.message || 'Penawaran berhasil dikirim.' };
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                    } finally {
                        this.promoBusy = false;
                    }
                }
            };
        }
    </script>
@endsection
