@extends('Admin.Users.layout')

@section('pageTitle', 'Pelanggan')

@section('content')
    @php($timezone = config('attendance.timezone'))
    <div class="space-y-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Pelanggan</h1>
                <p class="mt-1 text-sm text-gray-600">{{ $scopeName }} · Riwayat transaksi lunas</p>
            </div>
            @if($isBusiness)
                <a href="{{ route('admin.owner.dashboard') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-orange-700">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Dashboard Owner
                </a>
            @elseif(auth()->user()->role === 'owner' && auth()->user()->shop?->branches_enabled)
                <a href="{{ route('admin.owner.customers.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-orange-700">
                    <i class="fas fa-store" aria-hidden="true"></i> Pelanggan semua outlet
                </a>
            @endif
        </header>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white" aria-label="Daftar pelanggan">
            <form method="GET" action="{{ route($routePrefix.'index') }}" class="flex flex-wrap items-end gap-3 border-b border-gray-200 p-4">
                <div class="min-w-0 flex-1 sm:min-w-[16rem]">
                    <label for="customer-search" class="mb-1 block text-sm font-medium text-gray-800">Cari pelanggan</label>
                    <input id="customer-search" type="search" name="q" value="{{ $search }}" maxlength="100" autocomplete="off" placeholder="Nama, nomor WhatsApp, atau email"
                           class="min-h-11 w-full rounded-lg border-gray-300 text-sm focus:border-orange-700 focus:ring-orange-700">
                </div>
                @if($isBusiness && $outlets->isNotEmpty())
                    <div class="w-full sm:w-auto">
                        <label for="customer-outlet" class="mb-1 block text-sm font-medium text-gray-800">Outlet</label>
                        <select id="customer-outlet" name="outlet" class="min-h-11 w-full rounded-lg border-gray-300 text-sm focus:border-orange-700 focus:ring-orange-700">
                            <option value="">Semua outlet</option>
                            @foreach($outlets as $outlet)
                                <option value="{{ $outlet->id }}" @selected($outlet->id === $outletFilter)>{{ $outlet->name }}{{ $outlet->is_active ? '' : ' (nonaktif)' }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="min-h-11 rounded-lg bg-orange-700 px-4 text-sm font-semibold text-white hover:bg-orange-800 focus-visible:ring-2 focus-visible:ring-orange-700 focus-visible:ring-offset-2">Terapkan</button>
                @if($search || $outletFilter)
                    <a href="{{ route($routePrefix.'index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-gray-700 hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-orange-700">Hapus filter</a>
                @endif
            </form>

            @if($customers->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left text-sm">
                        <thead class="bg-gray-50 text-gray-700">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Pelanggan</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kontak</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Pembelian</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Total belanja</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Pembelian terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($customers as $customer)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <a href="{{ route($routePrefix.'show', array_filter(['purchase' => $customer->id, 'outlet' => $outletFilter])) }}"
                                           class="inline-flex min-h-11 items-center gap-2 rounded font-semibold text-orange-800 underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-orange-700">
                                            {{ $customer->display_name ?? 'Pelanggan tanpa nama' }}
                                            <i class="fas fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                    <td class="max-w-xs break-all px-4 py-3 text-gray-700">
                                        @if($customer->phone)<span class="block">{{ $customer->phone }}</span>@endif
                                        @if($customer->display_email)<span class="block">{{ $customer->display_email }}</span>@endif
                                        @unless($customer->phone || $customer->display_email)<span class="text-gray-600">Belum tercatat</span>@endunless
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums text-gray-800">{{ number_format($customer->purchase_count, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-gray-900">Rp {{ number_format($customer->total_spent, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-800">
                                        <time datetime="{{ \Carbon\CarbonImmutable::parse($customer->ordered_at, config('app.timezone'))->toIso8601String() }}">{{ \Carbon\CarbonImmutable::parse($customer->ordered_at, config('app.timezone'))->timezone($timezone)->format('d/m/Y H:i') }}</time>
                                        <span class="block whitespace-normal text-xs text-gray-600">{{ $customer->outlet ?? 'Outlet tidak tercatat' }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="px-4 py-10 text-center text-sm text-gray-600">{{ $search ? 'Tidak ada pelanggan yang cocok dengan pencarian.' : 'Belum ada transaksi lunas dengan nama atau kontak pelanggan di cakupan ini.' }}</p>
            @endif

            @if($customers->hasPages())
                <div class="border-t border-gray-200 p-4">{{ $customers->links() }}</div>
            @endif
        </section>
    </div>
@endsection
