@extends('SuperAdmin.layouts.app')

@section('title', $shop->name . ' - Detail Toko')

@section('content')
<div class="space-y-6">
    <!-- Header Navigation -->
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex items-center gap-3.5">
            <a href="{{ route('superadmin.shops.index') }}"
               aria-label="Kembali ke daftar toko"
               class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] border border-[#e9ebf0] bg-white text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i>
            </a>
            <div>
                <h1 class="text-[24px] font-bold leading-tight tracking-tight text-[#111827]">{{ $shop->name }}</h1>
                <p class="mt-0.5 text-[13px] text-[#7f837e]">Detail profil, status langganan, dan daftar pengguna toko.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('superadmin.shops.edit', $shop) }}"
               class="inline-flex h-10 items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                <i class="fas fa-pen text-[11px]" aria-hidden="true"></i>
                <span>Edit Profil Toko</span>
            </a>

            @if($shop->isSuspended())
                <form method="POST" action="{{ route('superadmin.shops.activate', $shop) }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-[10px] border border-emerald-200 bg-emerald-50 px-3.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">
                        <i class="fas fa-play text-[11px]" aria-hidden="true"></i>
                        <span>Aktifkan Toko</span>
                    </button>
                </form>
            @else
                <button type="button" onclick="openSuspendModal()" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-[10px] border border-amber-200 bg-amber-50 px-3.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100">
                    <i class="fas fa-pause text-[11px]" aria-hidden="true"></i>
                    <span>Suspend Toko</span>
                </button>
            @endif

            <button type="button" onclick="openDeleteModal()" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-[10px] border border-red-200 bg-red-50 px-3.5 text-xs font-bold text-red-700 transition hover:bg-red-100">
                <i class="fas fa-trash text-[11px]" aria-hidden="true"></i>
                <span>Hapus Permanen</span>
            </button>
        </div>
    </header>

    <!-- Info Grid -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Kolom Kiri: Profil -->
        <div class="space-y-5">
            <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
                @php
                    $logoSrc = $shop->logo_url
                        ? (\Illuminate\Support\Str::startsWith($shop->logo_url, ['http://', 'https://', '/'])
                            ? $shop->logo_url
                            : asset('storage/' . ltrim($shop->logo_url, '/')))
                        : null;
                @endphp
                <div class="mx-auto flex h-20 w-20 items-center justify-center overflow-hidden rounded-2xl border border-[#ffe0cb] bg-[#fff6f0]">
                    @if($logoSrc)
                        <img
                            src="{{ $logoSrc }}"
                            alt="{{ $shop->name }}"
                            class="h-full w-full object-cover"
                            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                        >
                        <i class="fas fa-store hidden text-2xl text-[#df5826]" aria-hidden="true"></i>
                    @else
                        <i class="fas fa-store text-2xl text-[#df5826]" aria-hidden="true"></i>
                    @endif
                </div>

                <div class="mt-4 text-center">
                    <h2 class="text-lg font-bold text-[#111827]">{{ $shop->name }}</h2>
                    <a href="/{{ $shop->slug }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-[#df5826] hover:underline">
                        <span>/{{ $shop->slug }}</span>
                        <i class="fas fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="mt-5 space-y-3 border-t border-[#e9ebf0] pt-4 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[#7f837e]">Status</span>
                        @if($shop->status === 'active')
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Active
                            </span>
                        @elseif($shop->status === 'trial')
                            <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span> Trial
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Suspended
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#7f837e]">Total Pengguna</span>
                        <span class="font-bold tabular-nums text-[#111827]">{{ $shop->users_count }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#7f837e]">Total Order</span>
                        <span class="font-bold tabular-nums text-[#111827]">{{ number_format($shop->orders_count) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#7f837e]">Terdaftar Pada</span>
                        <span class="font-semibold text-[#111827]">{{ $shop->created_at->format('d M Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Kontak Info -->
            <div class="rounded-[16px] border border-[#e9ebf0] bg-white p-6 shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
                <h3 class="border-b border-[#e9ebf0] pb-3 text-sm font-bold text-[#111827]">Informasi Kontak</h3>

                <div class="mt-4 space-y-3 text-xs">
                    <div>
                        <span class="block text-[#7f837e]">WhatsApp</span>
                        <div class="mt-1 font-semibold text-[#111827]">
                            @if($shop->whatsapp_number)
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $shop->whatsapp_number) }}" target="_blank" class="inline-flex items-center gap-1.5 text-emerald-600 hover:underline">
                                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
                                    <span>{{ $shop->whatsapp_number }}</span>
                                </a>
                            @else
                                <span class="text-[#9ca3af]">-</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <span class="block text-[#7f837e]">Slogan</span>
                        <div class="mt-1 font-medium text-[#111827]">{{ $shop->slogan ?: '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Daftar Karyawan -->
        <div class="lg:col-span-2">
            <section class="flex h-full flex-col overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                            <i class="fas fa-users text-xs" aria-hidden="true"></i>
                        </span>
                        <h3 class="text-sm font-bold text-[#111827]">Daftar Pengguna / Karyawan Toko</h3>
                    </div>
                    <a href="{{ route('superadmin.users.create') }}?shop_id={{ $shop->id }}"
                       class="inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[#df5826] px-3.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                        <i class="fas fa-plus text-[10px]" aria-hidden="true"></i>
                        <span>Tambah Karyawan</span>
                    </a>
                </div>

                <div class="flex-1 overflow-x-auto">
                    <table class="w-full min-w-[480px] text-left text-sm">
                        <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                            <tr>
                                <th class="px-5 py-3.5">Nama &amp; Email</th>
                                <th class="px-4 py-3.5">Role</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e9ebf0]/70">
                            @forelse($users as $user)
                                <tr class="transition hover:bg-[#fbfaf8]">
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-[#111827]">{{ $user->name }}</div>
                                        <div class="mt-0.5 text-xs text-[#7f837e]">{{ $user->email ?: ($user->staff_code ? 'ID Staff: ' . $user->staff_code : '-') }}</div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex rounded-md px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider
                                            {{ $user->role === 'owner' ? 'bg-[#fff6f0] text-[#c94d00] border border-[#ffe0cb]' : 'bg-[#f4f6f8] text-[#53565a]' }}">
                                            {{ $user->role }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('superadmin.users.edit', $user) }}?redirect_to={{ urlencode(request()->fullUrl()) }}"
                                               title="Edit"
                                               class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#e9ebf0] bg-white text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                                                <i class="fas fa-pen text-xs" aria-hidden="true"></i>
                                            </a>

                                            <form method="POST" action="{{ route('superadmin.users.destroy', $user) }}" class="inline" onsubmit="return confirm('Yakin hapus {{ $user->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus"
                                                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 transition hover:bg-red-100">
                                                    <i class="fas fa-trash text-xs" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-10 text-center text-xs text-[#7f837e]">Toko ini belum memiliki pengguna.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Suspend Modal -->
<div id="suspendModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#111827]/50 p-4 backdrop-blur-[2px]">
    <div class="w-full max-w-sm space-y-4 rounded-[20px] border border-[#e9ebf0] bg-white p-6 shadow-2xl">
        <h3 class="text-base font-bold text-[#111827]">Suspend Toko?</h3>
        <p class="text-xs leading-relaxed text-[#53565a]">Toko tidak bisa diakses oleh pelanggan maupun staf-nya. Data tetap utuh.</p>
        <form method="POST" action="{{ route('superadmin.shops.suspend', $shop) }}" class="space-y-3">
            @csrf
            <input
                type="text"
                name="reason"
                required
                placeholder="Alasan suspend (wajib diisi)"
                class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15"
            >
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeSuspendModal()" class="inline-flex h-9 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-xs font-semibold text-[#53565a] hover:bg-gray-50">Batal</button>
                <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-[10px] bg-amber-500 px-4 text-xs font-bold text-white hover:bg-amber-600">Suspend</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#111827]/50 p-4 backdrop-blur-[2px]">
    <div class="w-full max-w-sm space-y-4 rounded-[20px] border border-[#e9ebf0] bg-white p-6 shadow-2xl">
        <h3 class="text-base font-bold text-red-600">Hapus Toko Permanen?</h3>
        <p class="text-xs leading-relaxed text-[#53565a]">Semua order, produk, dan staf akan ikut terhapus dan <b>tidak bisa dikembalikan</b>.</p>
        <form method="POST" action="{{ route('superadmin.shops.destroy', $shop) }}" class="space-y-3">
            @csrf
            @method('DELETE')
            <input
                type="text"
                name="confirm_slug"
                required
                placeholder='Ketik "{{ $shop->slug }}" untuk konfirmasi'
                class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white px-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/15"
            >
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeDeleteModal()" class="inline-flex h-9 cursor-pointer items-center rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-xs font-semibold text-[#53565a] hover:bg-gray-50">Batal</button>
                <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-[10px] bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openSuspendModal() { document.getElementById('suspendModal').classList.remove('hidden'); }
    function closeSuspendModal() { document.getElementById('suspendModal').classList.add('hidden'); }
    function openDeleteModal() { document.getElementById('deleteModal').classList.remove('hidden'); }
    function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }
</script>
@endpush
