@extends('Admin.Users.layout')

@section('pageTitle', 'Dashboard Outlet')

@section('content')
<div
    class="mx-auto max-w-5xl space-y-6"
    x-data="{
        crewLoginModal: {{ ($errors->any() || request()->boolean('login')) && !$crew ? 'true' : 'false' }},
        showPin: false,
        staffCode: {{ Illuminate\Support\Js::from((string) old('staff_code', '')) }}
    }"
    @open-crew-login.window="crewLoginModal = true; $nextTick(() => $refs.staffCodeInput?.focus())"
    @keydown.escape.window="crewLoginModal = false"
>
    {{-- Page Header --}}
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                    <i class="fas fa-store text-[10px]" aria-hidden="true"></i>
                    Dashboard Outlet
                </span>
                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Aktif
                </span>
            </div>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">{{ $branch->name }}</h1>
            @if($branch->address)
                <p class="mt-0.5 text-[13px] text-[#7f837e]">{{ $branch->address }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="flex items-center gap-2 rounded-xl border border-[#e9ebf0] bg-white px-3.5 py-2 shadow-2xs">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $crew ? 'bg-emerald-50 text-emerald-600' : 'bg-[#fff6f0] text-[#df5826]' }}">
                    <i class="fas {{ $crew ? 'fa-user-check' : 'fa-desktop' }} text-xs" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#7f837e]">Mode Akses</p>
                    <p class="truncate text-xs font-bold text-[#111827]">
                        {{ $crew ? ($crew->name . ($crew->staff_code ? ' (' . $crew->staff_code . ')' : '')) : 'Terminal Outlet (Umum)' }}
                    </p>
                </div>
            </div>

            @if(!$crew)
                <button
                    type="button"
                    @click="crewLoginModal = true; $nextTick(() => $refs.staffCodeInput?.focus())"
                    class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl bg-[#df5826] px-4 text-xs font-semibold text-white shadow-xs transition hover:bg-[#c94d00]"
                >
                    <i class="fas fa-user-check text-xs" aria-hidden="true"></i>
                    <span>Login Crew</span>
                </button>
            @endif
        </div>
    </header>

    {{-- Operasional Outlet (Bisa langsung diakses tanpa login crew) --}}
    <section aria-labelledby="outlet-ops-title" class="space-y-3">
        <div>
            <h2 id="outlet-ops-title" class="text-[15px] font-bold text-[#111827]">Operasional Outlet</h2>
            <p class="text-[12px] text-[#7f837e]">Langsung siap digunakan untuk melayani transaksi, pesanan, dapur, kas, dan stok cabang.</p>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @can('access-pos')
                <a href="{{ route('admin.pos.index') }}"
                   class="group flex items-center gap-3.5 rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] transition hover:border-[#df5826] hover:bg-[#fffcfa]">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#df5826] text-white shadow-xs">
                        <i class="fas fa-cash-register text-base" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-bold text-[#111827] group-hover:text-[#df5826]">Buka Kasir (POS)</p>
                        <p class="mt-0.5 text-[11.5px] text-[#7f837e]">Buat pesanan &amp; terima pembayaran</p>
                    </div>
                    <i class="fas fa-chevron-right text-xs text-gray-300 group-hover:text-[#df5826]" aria-hidden="true"></i>
                </a>
            @endcan

            @can('view-orders')
                <a href="{{ route('admin.orders.index') }}"
                   class="group flex items-center gap-3.5 rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] transition hover:border-[#df5826]">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-receipt text-base" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-bold text-[#111827] group-hover:text-[#df5826]">Pesanan Aktif</p>
                        <p class="mt-0.5 text-[11.5px] text-[#7f837e]">Pantau antrean &amp; cetak ulang struk</p>
                    </div>
                    <i class="fas fa-chevron-right text-xs text-gray-300 group-hover:text-[#df5826]" aria-hidden="true"></i>
                </a>
            @endcan

            @can('view-kitchen')
                <a href="{{ route('admin.kitchen.index') }}"
                   class="group flex items-center gap-3.5 rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] transition hover:border-[#df5826]">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i class="fas fa-fire-burner text-base" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-bold text-[#111827] group-hover:text-[#df5826]">Layar Dapur</p>
                        <p class="mt-0.5 text-[11.5px] text-[#7f837e]">Tampilan antrean masak kitchen/bar</p>
                    </div>
                    <i class="fas fa-chevron-right text-xs text-gray-300 group-hover:text-[#df5826]" aria-hidden="true"></i>
                </a>
            @endcan

            @can('manage-register')
                <a href="{{ route('admin.register.index') }}"
                   class="group flex items-center gap-3.5 rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] transition hover:border-[#df5826]">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fas fa-wallet text-base" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-bold text-[#111827] group-hover:text-[#df5826]">Hitung Uang Kas</p>
                        <p class="mt-0.5 text-[11.5px] text-[#7f837e]">Buka/tutup shift &amp; rekonsiliasi laci</p>
                    </div>
                    <i class="fas fa-chevron-right text-xs text-gray-300 group-hover:text-[#df5826]" aria-hidden="true"></i>
                </a>
            @endcan

            @can('manage-inventory')
                <a href="{{ route('admin.inventory.index') }}"
                   class="group flex items-center gap-3.5 rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] transition hover:border-[#df5826]">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <i class="fas fa-boxes-stacked text-base" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-bold text-[#111827] group-hover:text-[#df5826]">Bahan &amp; Stok</p>
                        <p class="mt-0.5 text-[11.5px] text-[#7f837e]">Cek stok outlet &amp; terima kiriman</p>
                    </div>
                    <i class="fas fa-chevron-right text-xs text-gray-300 group-hover:text-[#df5826]" aria-hidden="true"></i>
                </a>
            @endcan

            <a href="{{ route('admin.checklists.index') }}"
               class="group flex items-center gap-3.5 rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)] transition hover:border-[#df5826]">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                    <i class="fas fa-list-check text-base" aria-hidden="true"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[14px] font-bold text-[#111827] group-hover:text-[#df5826]">Checklist Tugas</p>
                    <p class="mt-0.5 text-[11.5px] text-[#7f837e]">Tugas harian operasional outlet</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-gray-300 group-hover:text-[#df5826]" aria-hidden="true"></i>
            </a>
        </div>
    </section>

    {{-- Personal Job / Crew Session (Absensi, Jadwal, & Identitas Staf) --}}
    <section aria-labelledby="crew-login-title" class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        @if($crew)
            <div class="flex items-center justify-between gap-3 border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fas fa-id-badge text-sm" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 id="crew-login-title" class="text-[15px] font-bold text-[#111827]">Akun Crew &amp; Absensi (Personal)</h2>
                        <p class="text-[12px] text-[#7f837e]">Sesi crew aktif untuk Absensi, Jadwal Saya, dan pencatatan transaksi personal.</p>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-6">
                <div class="flex flex-col justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white">
                            {{ mb_strtoupper(mb_substr($crew->name, 0, 2)) }}
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-[15px] font-bold text-[#111827]">{{ $crew->name }}</h3>
                                @if($crew->staff_code)
                                    <span class="rounded border border-emerald-200 bg-white px-2 py-0.5 text-[11px] font-bold text-emerald-700">{{ $crew->staff_code }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-[#53565a]">{{ config('access.roles.'.$crew->role, $crew->role) }} · Sedang bertugas di {{ $branch->name }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @can('record-attendance')
                            <a href="{{ route('admin.attendance.index') }}"
                               class="inline-flex h-10 items-center gap-2 rounded-[10px] bg-emerald-600 px-4 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                <i class="fas fa-user-clock text-[11px]" aria-hidden="true"></i>
                                <span>Buka Absensi</span>
                            </a>
                        @endcan
                        @can('view-own-schedule')
                            <a href="{{ route('admin.my-schedule') }}"
                               class="inline-flex h-10 items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-4 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                                <i class="fas fa-calendar text-[11px]" aria-hidden="true"></i>
                                <span>Jadwal Saya</span>
                            </a>
                        @endcan
                        <form method="POST" action="{{ route('admin.outlet.crew.logout') }}" data-clear-pos-cache>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-[10px] border border-red-200 bg-white px-4 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                <i class="fas fa-right-from-bracket text-[11px]" aria-hidden="true"></i>
                                <span>Keluar Crew</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-id-badge text-sm" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 id="crew-login-title" class="text-[15px] font-bold text-[#111827]">Akun Crew &amp; Absensi (Personal)</h2>
                        <p class="mt-0.5 text-[12px] text-[#7f837e]">Butuh absen atau cek jadwal? Masuk menggunakan ID Staff dan PIN 6 digit.</p>
                    </div>
                </div>

                @if(($crewList ?? collect())->isEmpty())
                    <span class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                        Belum ada staf dengan PIN 6 digit aktif.
                    </span>
                @else
                    <button
                        type="button"
                        @click="crewLoginModal = true; $nextTick(() => $refs.staffCodeInput?.focus())"
                        class="inline-flex h-10 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-[10px] border border-[#df5826] bg-[#fff6f0] px-4 text-xs font-bold text-[#c94d00] transition hover:bg-[#df5826] hover:text-white"
                    >
                        <i class="fas fa-right-to-bracket text-[11px]" aria-hidden="true"></i>
                        <span>Login Crew</span>
                    </button>
                @endif
            </div>
        @endif
    </section>

    {{-- Modal Popup Login Crew (1-Step: ID Staff di atas, PIN 6 Digit di bawah) --}}
    @if(!$crew)
        <div
            x-show="crewLoginModal"
            x-cloak
            x-transition.opacity.duration.150ms
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#111827]/50 p-4 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="crew-modal-title"
        >
            <div
                @click.outside="crewLoginModal = false"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                class="w-full max-w-sm overflow-hidden rounded-[20px] border border-[#e9ebf0] bg-white shadow-2xl"
            >
                <div class="flex items-start justify-between gap-3 border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#df5826] text-white shadow-xs">
                            <i class="fas fa-user-check text-sm" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h3 id="crew-modal-title" class="text-[16px] font-bold text-[#111827]">Login Crew</h3>
                            <p class="text-[12px] text-[#7f837e]">{{ $branch->name }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="crewLoginModal = false"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[#7f837e] transition hover:bg-gray-100 hover:text-[#111827]"
                        aria-label="Tutup popup login crew"
                    >
                        <i class="fas fa-times text-sm" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.outlet.crew.login') }}" class="space-y-4 p-5">
                    @csrf

                    <div>
                        <label for="modal-staff-code" class="mb-1.5 block text-xs font-semibold text-[#374151]">ID Staff</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#9ca3af]">
                                <i class="fas fa-id-card text-xs" aria-hidden="true"></i>
                            </span>
                            <input
                                id="modal-staff-code"
                                x-ref="staffCodeInput"
                                type="text"
                                name="staff_code"
                                x-model="staffCode"
                                required
                                maxlength="32"
                                autocomplete="off"
                                autocapitalize="characters"
                                placeholder="Masukkan ID Staff (misal: STF-001)"
                                class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white pl-10 pr-3.5 text-[13px] font-medium uppercase text-[#111827] placeholder:normal-case placeholder:font-normal placeholder:text-[#9ca3af] focus:border-[#df5826] focus:ring-2 focus:ring-[#df5826]/15"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="modal-crew-pin" class="mb-1.5 block text-xs font-semibold text-[#374151]">PIN 6 Digit</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#9ca3af]">
                                <i class="fas fa-lock text-xs" aria-hidden="true"></i>
                            </span>
                            <input
                                id="modal-crew-pin"
                                :type="showPin ? 'text' : 'password'"
                                name="password"
                                inputmode="numeric"
                                pattern="[0-9]{6}"
                                maxlength="6"
                                required
                                autocomplete="one-time-code"
                                placeholder="••••••"
                                class="h-11 w-full rounded-[12px] border border-[#e9ebf0] bg-white pl-10 pr-10 text-[14px] font-semibold tracking-[0.25em] text-[#111827] placeholder:tracking-normal placeholder:font-normal placeholder:text-[#9ca3af] focus:border-[#df5826] focus:ring-2 focus:ring-[#df5826]/15"
                            >
                            <button
                                type="button"
                                @click="showPin = !showPin"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-[#9ca3af] hover:text-[#53565a]"
                                :aria-label="showPin ? 'Sembunyikan PIN' : 'Lihat PIN'"
                            >
                                <i class="fas text-xs" :class="showPin ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    @if($errors->any())
                        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-[12px] bg-[#df5826] px-5 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]"
                    >
                        <i class="fas fa-right-to-bracket text-xs" aria-hidden="true"></i>
                        <span>Masuk Crew</span>
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
