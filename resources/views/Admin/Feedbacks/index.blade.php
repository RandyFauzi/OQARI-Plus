@extends('Admin.Users.layout')

@section('pageTitle', 'Kritik & Saran')

@section('content')
<div class="space-y-5">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-[25px] font-semibold leading-tight tracking-tight text-[#111827]">Kritik &amp; Saran</h1>
            <p class="mt-0.5 text-[13px] text-[#53565a]">
                {{ auth()->user()->shop->name }} · Masukan pelanggan yang dikirim melalui halaman Landing Page.
            </p>
        </div>
    </header>

    @if(session('success'))
        <div role="status" class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-semibold text-emerald-800">
            <i class="fas fa-circle-check shrink-0" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Summary Cards --}}
    <dl class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
        <div class="flex h-[96px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4">
            <dt class="text-[12px] font-medium text-[#53565a]">Total Masukan</dt>
            <dd class="text-[24px] font-bold tabular-nums text-[#111827]">{{ $summary['total'] }}</dd>
        </div>
        <div class="flex h-[96px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4">
            <dt class="text-[12px] font-medium text-[#53565a]">Belum Dibaca</dt>
            <dd class="text-[24px] font-bold tabular-nums text-[#df5826]">{{ $summary['unread'] }}</dd>
        </div>
        <div class="flex h-[96px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4">
            <dt class="text-[12px] font-medium text-[#53565a]">Sudah Dibaca</dt>
            <dd class="text-[24px] font-bold tabular-nums text-emerald-600">{{ $summary['read'] }}</dd>
        </div>
    </dl>

    {{-- Filter & Search --}}
    <form method="GET" action="{{ route('admin.feedbacks.index') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-[#e9ebf0] bg-white p-3.5">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['all' => 'Semua', 'unread' => 'Belum Dibaca', 'read' => 'Sudah Dibaca'] as $key => $label)
                <a href="{{ route('admin.feedbacks.index', ['status' => $key, 'q' => $search]) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-[#fff6f0] text-[#df5826] border border-[#ffd2b8]' : 'text-[#53565a] hover:bg-gray-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, no HP, atau isi..."
                   class="h-9 w-56 rounded-lg border border-[#e9ebf0] bg-[#f8f9fa] px-3 text-xs text-[#111827] outline-none focus:border-[#df5826] focus:bg-white">
            <input type="hidden" name="status" value="{{ $status }}">
            <button type="submit" class="h-9 cursor-pointer rounded-lg bg-[#111827] px-3.5 text-xs font-semibold text-white hover:bg-gray-800">
                Cari
            </button>
        </div>
    </form>

    {{-- Feedback List --}}
    <div class="space-y-3">
        @forelse($feedbacks as $item)
            <article class="rounded-[14px] border {{ $item->isUnread() ? 'border-[#ffd2b8] bg-[#fffaf7]' : 'border-[#e9ebf0] bg-white' }} p-5 shadow-[0_2px_4px_rgba(17,24,39,0.03)]">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-[14px] font-bold text-[#111827]">{{ $item->sender_name }}</h2>
                            @if($item->sender_phone)
                                <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-[#53565a]">
                                    <i class="fas fa-phone mr-1 text-[9px]"></i>{{ $item->sender_phone }}
                                </span>
                            @endif
                            @if($item->branch)
                                <span class="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700">
                                    {{ $item->branch->name }}
                                </span>
                            @endif
                            @if($item->isUnread())
                                <span class="rounded-full bg-[#df5826] px-2 py-0.5 text-[10px] font-bold text-white">Baru</span>
                            @else
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Dibaca</span>
                            @endif
                        </div>

                        <p class="whitespace-pre-line text-[13px] leading-relaxed text-[#1f2937]">{{ $item->message }}</p>

                        <p class="text-[11px] text-[#7f837e]">
                            Dikirim {{ $item->created_at?->timezone(config('attendance.timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if($item->isUnread())
                            <form method="POST" action="{{ route('admin.feedbacks.read', $item->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="cursor-pointer rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                    <i class="fas fa-check mr-1"></i>Tandai Dibaca
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('admin.feedbacks.destroy', $item->id) }}" onsubmit="return confirm('Hapus kritik & saran ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cursor-pointer rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">
                                <i class="far fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-[14px] border border-[#e9ebf0] bg-white p-10 text-center">
                <p class="text-sm font-bold text-[#111827]">Belum ada kritik &amp; saran</p>
                <p class="mt-1 text-xs text-[#7f837e]">Masukan dari pelanggan di Landing Page akan muncul di sini.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $feedbacks->links() }}
    </div>
</div>
@endsection
