@extends('Admin.Users.layout')

@section('pageTitle', 'Riwayat pembelian')

@section('content')
    @php($timezone = config('attendance.timezone'))
    <div class="space-y-5">
        <a href="{{ route($routePrefix.'index', array_filter(['outlet' => $outletFilter])) }}" class="inline-flex min-h-11 items-center gap-2 rounded text-sm font-semibold text-orange-800 hover:underline focus-visible:ring-2 focus-visible:ring-orange-700">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali ke Pelanggan
        </a>

        <header class="space-y-1">
            <h1 class="break-words text-2xl font-semibold tracking-tight text-gray-900">{{ $customer->display_name ?? 'Pelanggan tanpa nama' }}</h1>
            <p class="text-sm text-gray-600">{{ $scopeName }} · Riwayat pembelian lunas</p>
            @if($customer->identity_type === 'order')
                <p class="text-sm text-gray-600">Kontak belum tercatat, sehingga riwayat ini hanya mencakup satu pesanan.</p>
            @endif
        </header>

        <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-sm text-gray-600">WhatsApp</dt>
                <dd class="mt-1 break-all font-semibold text-gray-900">{{ $customer->phone ?? 'Belum tercatat' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-sm text-gray-600">Email</dt>
                <dd class="mt-1 break-all font-semibold text-gray-900">{{ $customer->display_email ?? 'Belum tercatat' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-sm text-gray-600">Jumlah pembelian</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-gray-900">{{ number_format($customer->purchase_count, 0, ',', '.') }} transaksi</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-sm text-gray-600">Total belanja</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-gray-900">Rp {{ number_format($customer->total_spent, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white" aria-labelledby="customer-history">
            <header class="border-b border-gray-200 p-4">
                <h2 id="customer-history" class="font-semibold text-gray-900">Riwayat pembelian</h2>
                <p class="mt-1 text-xs text-gray-600">Zona waktu {{ $timezone }}</p>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[45rem] text-left text-sm">
                    <thead class="bg-gray-50 text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Pesanan dan waktu</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Outlet</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Item</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Pembayaran</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($orders as $order)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-800">
                                    <span class="block font-semibold">#{{ $order->id }}</span>
                                    <time datetime="{{ \Carbon\CarbonImmutable::parse($order->ordered_at, config('app.timezone'))->toIso8601String() }}">{{ \Carbon\CarbonImmutable::parse($order->ordered_at, config('app.timezone'))->timezone($timezone)->format('d/m/Y H:i') }}</time>
                                </td>
                                <td class="px-4 py-3 text-gray-800">{{ $order->outlet ?? 'Outlet tidak tercatat' }}</td>
                                <td class="px-4 py-3 text-gray-800">
                                    <ul class="space-y-0.5">
                                        @forelse($items->get($order->id, []) as $item)
                                            <li>{{ $item->quantity }} × {{ $item->product_name }}{{ $item->variant_name ? ' · '.$item->variant_name : '' }}</li>
                                        @empty
                                            <li>—</li>
                                        @endforelse
                                    </ul>
                                </td>
                                <td class="px-4 py-3 text-gray-800">
                                    {{ match ($order->payment_method) { 'CASH' => 'Tunai', 'CARD' => 'Kartu', default => $order->payment_method ?: '—' } }}
                                    <span class="block text-xs text-gray-600">{{ match ($order->fulfillment_type) { 'DINE_IN' => 'Makan di tempat', 'TAKEAWAY' => 'Bawa pulang', 'DELIVERY' => 'Pesan antar', default => '' } }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-gray-900">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())
                <div class="border-t border-gray-200 p-4">{{ $orders->links() }}</div>
            @endif
        </section>
    </div>
@endsection
