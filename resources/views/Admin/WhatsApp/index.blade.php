@extends('Admin.Users.layout')

@section('pageTitle', 'Integrasi WhatsApp')

@section('content')
    <div class="space-y-6" x-data="whatsappIntegration({
        initialStatus: @js($connection->status ?? 'disconnected'),
        tenantId: @js($tenantId),
        isConfigured: @js($isConfigured),
        connectUrl: @js(route('api.wa.connect')),
        statusUrl: @js(route('api.wa.status')),
        disconnectUrl: @js(route('api.wa.disconnect')),
        testSendUrl: @js(route('api.wa.test-send')),
        csrfToken: @js(csrf_token())
    })">
        {{-- Page Header --}}
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-[25px] font-semibold leading-tight tracking-tight text-[#111827]">Integrasi WhatsApp</h1>
                <p class="mt-0.5 text-[13px] text-[#53565a]">
                    Hubungkan nomor WhatsApp toko Anda untuk mengirim notifikasi pesanan, struk, dan OTP pelanggan secara terisolasi.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#e9ebf0] bg-white px-3 py-1.5 text-[11px] font-medium text-[#53565a]">
                    <span>Tenant:</span>
                    <code class="font-mono font-semibold text-[#111827]">{{ $tenantId }}</code>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-[11px] font-semibold"
                      :class="{
                          'border-emerald-200 bg-emerald-50 text-emerald-700': status === 'connected',
                          'border-amber-200 bg-amber-50 text-amber-700': status === 'qr' || status === 'connecting',
                          'border-gray-200 bg-gray-100 text-gray-700': status === 'disconnected'
                      }">
                    <span class="h-1.5 w-1.5 rounded-full"
                          :class="{
                              'bg-emerald-500': status === 'connected',
                              'bg-amber-500 animate-pulse': status === 'qr' || status === 'connecting',
                              'bg-gray-400': status === 'disconnected'
                          }"></span>
                    <span x-text="statusLabel()">Terputus</span>
                </span>
            </div>
        </header>

        @if(! $isConfigured)
            <div class="rounded-[14px] border border-amber-200 bg-amber-50 p-4 text-[13px] text-amber-900">
                <strong>Konfigurasi belum lengkap:</strong> Silakan isi <code>HANDCAP_BASE_URL</code> dan <code>HANDCAP_API_KEY</code> pada file <code>.env</code> server sebelum menghubungkan WhatsApp.
            </div>
        @endif

        <div x-show="feedback.message" x-cloak
             class="rounded-[12px] border px-4 py-3 text-[13px] font-medium"
             :class="feedback.type === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
             x-text="feedback.message"></div>

        <div class="grid gap-5 lg:grid-cols-12">
            {{-- Left: Connection & QR Scanner --}}
            <section class="rounded-[14px] border border-[#e9ebf0] bg-white p-6 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] lg:col-span-6 space-y-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[12px] bg-emerald-50 text-emerald-600">
                        <i class="fab fa-whatsapp text-[22px]" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-[16px] font-bold text-[#111827]">Koneksi Perangkat WhatsApp</h2>
                        <p class="mt-0.5 text-[12px] text-[#7f837e]">Sesi WhatsApp terisolasi khusus untuk toko Anda via HANDCAP Gateway.</p>
                    </div>
                </div>

                {{-- Disconnected / Initial State --}}
                <div x-show="status === 'disconnected'" class="rounded-[12px] border border-dashed border-[#e9ebf0] bg-[#f8f9fa] p-6 text-center space-y-4">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-[#53565a] shadow-2xs">
                        <i class="fas fa-link-slash text-[18px]" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-[#111827]">WhatsApp belum terhubung</p>
                        <p class="mt-1 text-[12px] text-[#7f837e]">Klik tombol di bawah untuk memunculkan QR Code penautan perangkat.</p>
                    </div>
                    <button type="button" @click="connect()" :disabled="busy || !isConfigured"
                            class="inline-flex h-[42px] cursor-pointer items-center justify-center gap-2 rounded-[10px] bg-[#df5826] px-5 text-[13px] font-semibold text-white shadow-[0px_2px_4px_rgba(223,88,38,0.25)] transition hover:bg-[#c94d00] disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="fas fa-qrcode text-[13px]" aria-hidden="true"></i>
                        <span x-text="busy ? 'Memproses...' : 'Hubungkan WhatsApp'">Hubungkan WhatsApp</span>
                    </button>
                </div>

                {{-- Connecting State --}}
                <div x-show="status === 'connecting'" x-cloak class="rounded-[12px] border border-amber-200 bg-amber-50/60 p-6 text-center space-y-3">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-amber-600 shadow-2xs">
                        <i class="fas fa-spinner fa-spin text-[20px]" aria-hidden="true"></i>
                    </div>
                    <p class="text-[14px] font-semibold text-[#111827]">Menyiapkan sesi &amp; QR Code...</p>
                    <p class="text-[12px] text-[#53565a]">Mohon tunggu beberapa detik, sistem sedang memeriksa status koneksi.</p>
                </div>

                {{-- QR Code Ready State --}}
                <div x-show="status === 'qr' && qrCode" x-cloak class="rounded-[12px] border border-[#ffd2b8] bg-[#fff6f0]/60 p-5 text-center space-y-4">
                    <div class="mx-auto inline-flex items-center justify-center rounded-[14px] border border-[#e9ebf0] bg-white p-3 shadow-xs">
                        <img x-show="qrImageSrc" :src="qrImageSrc" alt="QR Code WhatsApp" class="h-56 w-56 object-contain">
                        <canvas x-show="!qrImageSrc" id="wa-qr-canvas" class="h-56 w-56"></canvas>
                    </div>
                    <div class="space-y-1">
                        <p class="text-[13px] font-bold text-[#111827]">Scan QR Code dengan WhatsApp Anda</p>
                        <p class="text-[12px] leading-relaxed text-[#53565a]">
                            Buka WhatsApp di HP → <strong>Perangkat Tertaut</strong> → <strong>Tautkan Perangkat</strong> → Scan QR ini.
                        </p>
                    </div>
                    <button type="button" @click="disconnect()" :disabled="busy"
                            class="inline-flex h-[36px] cursor-pointer items-center gap-1.5 rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-[12px] font-semibold text-[#53565a] hover:text-red-600">
                        <span>Batalkan</span>
                    </button>
                </div>

                {{-- Connected State --}}
                <div x-show="status === 'connected'" x-cloak class="rounded-[12px] border border-emerald-200 bg-emerald-50/60 p-5 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <i class="fas fa-check text-[15px]" aria-hidden="true"></i>
                            </span>
                            <div>
                                <p class="text-[14px] font-bold text-emerald-900">Terhubung</p>
                                <p class="text-[12px] text-emerald-700">WhatsApp siap mengirim notifikasi &amp; OTP pelanggan.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button" @click="disconnect()" :disabled="busy"
                                class="inline-flex h-[38px] cursor-pointer items-center gap-2 rounded-[10px] border border-red-200 bg-white px-4 text-[12.5px] font-semibold text-red-600 transition hover:bg-red-50 disabled:opacity-50">
                            <i class="fas fa-power-off text-[11px]" aria-hidden="true"></i>
                            <span x-text="busy ? 'Memutuskan...' : 'Putuskan Koneksi'">Putuskan Koneksi</span>
                        </button>
                    </div>
                </div>
            </section>

            {{-- Right: Test Send Form --}}
            <section class="rounded-[14px] border border-[#e9ebf0] bg-white p-6 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] lg:col-span-6 space-y-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[12px] bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-paper-plane text-[16px]" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-[16px] font-bold text-[#111827]">Kirim Pesan Uji Coba</h2>
                        <p class="mt-0.5 text-[12px] text-[#7f837e]">Pastikan koneksi aktif sebelum menguji pengiriman pesan lewat antrean HANDCAP v2.</p>
                    </div>
                </div>

                <form @submit.prevent="sendTestMessage()" class="space-y-4">
                    <div>
                        <label for="wa-test-phone" class="block text-[12px] font-semibold text-[#111827]">Nomor WhatsApp Tujuan</label>
                        <input id="wa-test-phone" type="text" x-model="testForm.phone" required placeholder="Contoh: 628123456789"
                               class="mt-1.5 block h-[42px] w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-[13px] text-[#111827] placeholder-[#7f837e] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15">
                    </div>

                    <div>
                        <label for="wa-test-message" class="block text-[12px] font-semibold text-[#111827]">Isi Pesan</label>
                        <textarea id="wa-test-message" rows="3" x-model="testForm.message" required placeholder="Halo! Ini pesan uji coba dari OQARI Plus."
                                  class="mt-1.5 block w-full rounded-[10px] border border-[#e9ebf0] bg-white p-3.5 text-[13px] text-[#111827] placeholder-[#7f837e] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"></textarea>
                    </div>

                    <button type="submit" :disabled="testBusy || status !== 'connected'"
                            class="inline-flex h-[42px] w-full cursor-pointer items-center justify-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-[13px] font-semibold text-white shadow-[0px_2px_4px_rgba(223,88,38,0.25)] transition hover:bg-[#c94d00] disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="fas fa-paper-plane text-[12px]" aria-hidden="true"></i>
                        <span x-text="testBusy ? 'Mengirim ke Antrean...' : 'Kirim Pesan Uji Coba'">Kirim Pesan Uji Coba</span>
                    </button>
                </form>

                {{-- Webhook Endpoint Info for HANDCAP --}}
                <div class="rounded-[12px] border border-[#e9ebf0] bg-[#f8f9fa] p-4 space-y-2" x-data="{ copiedWebhook: false }">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[12px] font-bold text-[#111827]">Webhook URL (Untuk Pengaturan di HANDCAP)</span>
                        <button type="button"
                                @click="navigator.clipboard?.writeText('{{ url('/api/webhooks/handcap') }}'); copiedWebhook = true; setTimeout(() => copiedWebhook = false, 2000)"
                                class="cursor-pointer text-[11px] font-semibold text-[#df5826] hover:underline">
                            <span x-text="copiedWebhook ? 'Tersalin!' : 'Salin URL'">Salin URL</span>
                        </button>
                    </div>
                    <p class="break-all font-mono text-[11.5px] font-semibold text-[#111827]">{{ url('/api/webhooks/handcap') }}</p>
                    <p class="text-[11px] text-[#7f837e]">Tempel URL ini di dashboard HANDCAP agar status koneksi (`session.update`) &amp; status pesan (`message.status`) otomatis tersinkron.</p>
                </div>
            </section>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.4/build/qrcode.min.js"></script>
    <script>
        function whatsappIntegration(config) {
            return {
                status: config.initialStatus || 'disconnected',
                qrCode: null,
                qrImageSrc: '',
                busy: false,
                testBusy: false,
                pollTimer: null,
                isConfigured: Boolean(config.isConfigured),
                feedback: { type: 'success', message: '' },
                testForm: {
                    phone: '',
                    message: 'Halo! Ini pesan uji coba dari {{ addslashes($shop->name) }}.',
                },
                init() {
                    if (this.isConfigured && (this.status === 'connecting' || this.status === 'qr' || this.status === 'connected')) {
                        this.fetchStatus();
                    }
                    if (this.status === 'connecting' || this.status === 'qr') {
                        this.startPolling();
                    }
                },
                statusLabel() {
                    if (this.status === 'connected') return 'Terhubung';
                    if (this.status === 'qr') return 'Menunggu Scan QR';
                    if (this.status === 'connecting') return 'Menghubungkan...';
                    return 'Terputus';
                },
                async connect() {
                    this.busy = true;
                    this.feedback = { type: 'success', message: '' };
                    try {
                        const res = await fetch(config.connectUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ session: 'default' }),
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal memulai koneksi WhatsApp.');
                        this.status = data?.data?.status || 'connecting';
                        await this.fetchStatus();
                        if (this.status !== 'connected') {
                            this.startPolling();
                        }
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                    } finally {
                        this.busy = false;
                    }
                },
                async fetchStatus() {
                    try {
                        const res = await fetch(config.statusUrl, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal mengambil status WhatsApp.');

                        const payload = data?.data || {};
                        this.status = payload.status || 'disconnected';
                        this.qrCode = payload.qr || null;

                        if (this.status === 'qr' && this.qrCode) {
                            this.renderQr(this.qrCode);
                        } else if (this.status === 'connected') {
                            this.stopPolling();
                            this.qrCode = null;
                            this.qrImageSrc = '';
                        } else if (this.status === 'disconnected') {
                            this.stopPolling();
                        }
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                        this.stopPolling();
                    }
                },
                renderQr(qrValue) {
                    if (typeof qrValue === 'string' && qrValue.startsWith('data:image')) {
                        this.qrImageSrc = qrValue;
                        return;
                    }
                    this.qrImageSrc = '';
                    this.$nextTick(() => {
                        const canvas = document.getElementById('wa-qr-canvas');
                        if (canvas && window.QRCode) {
                            window.QRCode.toCanvas(canvas, qrValue, { width: 224, margin: 2 });
                        }
                    });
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
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ session: 'default' }),
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal memutuskan koneksi WhatsApp.');
                        this.status = 'disconnected';
                        this.qrCode = null;
                        this.qrImageSrc = '';
                        this.feedback = { type: 'success', message: 'Koneksi WhatsApp berhasil diputuskan.' };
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
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                phone: this.testForm.phone,
                                message: this.testForm.message,
                                priority: 'normal',
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal mengirim pesan uji coba.');
                        const jobId = data?.data?.jobId || '-';
                        this.feedback = { type: 'success', message: `Pesan masuk antrean HANDCAP (Job ID: ${jobId}).` };
                    } catch (err) {
                        this.feedback = { type: 'error', message: err.message };
                    } finally {
                        this.testBusy = false;
                    }
                }
            };
        }
    </script>
@endsection
