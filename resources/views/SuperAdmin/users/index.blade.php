@extends('SuperAdmin.layouts.app')

@section('title', 'Manajemen Pengguna - Oqari Super Admin')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#ffe0cb] bg-[#fff6f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#df5826]">
                <i class="fas fa-users text-[10px]" aria-hidden="true"></i>
                Akses &amp; Akun
            </span>
            <h1 class="mt-2 text-[24px] font-bold leading-tight tracking-tight text-[#111827]">Manajemen Pengguna</h1>
            <p class="mt-0.5 text-[13px] text-[#7f837e]">Kelola akun Super Admin, pemilik toko, outlet, back-office, dan crew lintas bisnis.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('superadmin.users.create', ['role' => 'superadmin']) }}"
               class="inline-flex h-10 items-center gap-2 rounded-[10px] border border-[#e9ebf0] bg-white px-3.5 text-xs font-semibold text-[#111827] transition hover:border-[#df5826] hover:text-[#df5826]">
                <i class="fas fa-user-shield text-xs text-[#df5826]" aria-hidden="true"></i>
                <span>Tambah Super Admin</span>
            </a>
            <a href="{{ route('superadmin.users.create') }}"
               class="inline-flex h-10 items-center gap-2 rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                <i class="fas fa-plus text-[11px]" aria-hidden="true"></i>
                <span>Tambah Pengguna</span>
            </a>
        </div>
    </header>

    {{-- Category Filter Tabs --}}
    <div class="flex flex-wrap gap-2">
        @php
            $categoryTabs = [
                'all' => 'Semua',
                'superadmin' => 'Super Admin',
                'owner' => 'Owner',
                'outlet' => 'Outlet',
                'backoffice' => 'Back-Office',
                'crew' => 'Crew',
            ];
            $searchQuery = request('user_search') ? ['user_search' => request('user_search')] : [];
        @endphp
        @foreach($categoryTabs as $key => $label)
            <a href="{{ route('superadmin.users.index', array_merge($searchQuery, $key === 'all' ? [] : ['category' => $key])) }}"
               class="inline-flex items-center gap-2 rounded-[10px] border px-3.5 py-2 text-xs font-bold transition {{ $category === $key ? 'border-[#df5826] bg-[#fff6f0] text-[#c94d00]' : 'border-[#e9ebf0] bg-white text-[#53565a] hover:border-[#df5826] hover:text-[#df5826]' }}">
                <span>{{ $label }}</span>
                <span class="rounded-full border border-[#e9ebf0] bg-white px-2 py-0.5 text-[10px] font-bold tabular-nums text-[#111827]">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-[16px] border border-[#e9ebf0] bg-white shadow-[0px_2px_6px_rgba(38,39,35,0.04)]">
        <div class="flex flex-col justify-between gap-4 border-b border-[#e9ebf0] bg-[#fbfaf8] px-5 py-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                    <i class="fas fa-users text-xs" aria-hidden="true"></i>
                </span>
                <h2 class="text-sm font-bold text-[#111827]">
                    Daftar {{ $categoryTabs[$category] ?? 'Pengguna' }}
                </h2>
            </div>

            <form method="GET" class="flex items-center gap-2">
                @if($category !== 'all')
                    <input type="hidden" name="category" value="{{ $category }}">
                @endif
                <div class="relative flex-1 sm:flex-none">
                    <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#9ca3af]" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="user_search"
                        value="{{ request('user_search') }}"
                        placeholder="Cari nama, email, atau ID staff..."
                        class="h-10 w-full rounded-[10px] border border-[#e9ebf0] bg-white pl-8 pr-3 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#df5826] focus:outline-none focus:ring-2 focus:ring-[#df5826]/15 sm:w-64"
                    >
                </div>
                <button
                    type="submit"
                    class="inline-flex h-10 cursor-pointer items-center justify-center rounded-[10px] bg-[#df5826] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#c94d00]"
                >
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-[#e9ebf0] bg-[#fbfaf8] text-[11px] font-bold uppercase tracking-wider text-[#7f837e]">
                    <tr>
                        <th class="px-5 py-3.5">Profil</th>
                        <th class="px-4 py-3.5">Role</th>
                        <th class="px-4 py-3.5">Toko Terkait</th>
                        <th class="px-4 py-3.5">Terdaftar</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e9ebf0]/70">
                    @forelse($users as $user)
                        @php
                            $initials = collect(explode(' ', trim($user->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('') ?: 'U';
                            $isSelf = auth()->id() === $user->id;
                        @endphp
                        <tr class="transition hover:bg-[#fbfaf8]">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border {{ $user->role === 'superadmin' ? 'border-purple-200 bg-purple-50 text-purple-700' : 'border-[#ffe0cb] bg-[#fff6f0] text-[#c94d00]' }} text-xs font-bold">
                                        {{ $initials }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="truncate font-bold text-[#111827]">{{ $user->name }}</span>
                                            @if($isSelf)
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Anda</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 truncate text-xs text-[#7f837e]">{{ $user->email ?: ($user->staff_code ? 'ID Staff: ' . $user->staff_code : '-') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider
                                    {{ $user->role === 'superadmin'
                                        ? 'border border-purple-200 bg-purple-50 text-purple-700'
                                        : ($user->role === 'owner'
                                            ? 'border border-[#ffe0cb] bg-[#fff6f0] text-[#c94d00]'
                                            : 'bg-[#f4f6f8] text-[#53565a]') }}">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($user->shop)
                                    <a href="{{ route('superadmin.shops.show', $user->shop) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#df5826] hover:underline">
                                        <i class="fas fa-store text-[11px]" aria-hidden="true"></i>
                                        <span>{{ $user->shop->name }}</span>
                                    </a>
                                @else
                                    <span class="text-xs italic text-[#9ca3af]">Platform</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#7f837e]">{{ $user->created_at->format('d M Y') }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('superadmin.users.edit', $user) }}"
                                       title="Edit"
                                       class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#e9ebf0] bg-white text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]">
                                        <i class="fas fa-pen text-xs" aria-hidden="true"></i>
                                    </a>
                                    @if(! $isSelf && ($user->role !== 'superadmin' || ($counts['superadmin'] ?? 0) > 1))
                                        <form method="POST" action="{{ route('superadmin.users.destroy', $user) }}" class="inline" onsubmit="return confirm('Yakin hapus akun {{ $user->name }} permanen?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus"
                                                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 transition hover:bg-red-100">
                                                <i class="fas fa-trash-alt text-xs" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#fbfaf8] text-[#9ca3af]">
                                    <i class="fas fa-users-slash text-lg" aria-hidden="true"></i>
                                </div>
                                <p class="text-xs font-medium text-[#7f837e]">Tidak ada pengguna pada kategori ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="border-t border-[#e9ebf0] bg-white px-5 py-4">
                {{ $users->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
