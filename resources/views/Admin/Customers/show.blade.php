@extends('Admin.Users.layout')

@section('pageTitle', 'Riwayat pembelian')

@section('content')
    @php
        $timezone = config('attendance.timezone');
        $displayName = $customer->display_name ?? 'Pelanggan tanpa nama';
        $initial = mb_strtoupper(mb_substr(trim($displayName), 0, 2));
    @endphp

    <div class="space-y-6">
        <a href="{{ route($routePrefix.'index', array_filter(['outlet' => $outletFilter])) }}"
           class="inline-flex w-fit items-center gap-1.5 text-[12.5px] font-semibold text-[#53565a] transition hover:text-[#df5826]">
            <i class="fas fa-arrow-left text-[11px]" aria-hidden="true"></i>
            <span>Kembali ke Pelanggan</span>
        </a>

        {{-- Customer Header --}}
        <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-[#fff6f0] text-[15px] font-bold text-[#df5826] ring-1 ring-[#ffdec9]">
                    {{ $initial }}
                </span>
                <div>
                    <h1 class="break-words text-[24px] font-semibold leading-tight tracking-tight text-[#111827]">{{ $displayName }}</h1>
                    <p class="mt-0.5 text-[13px] text-[#53565a]">{{ $scopeName }} · Riwayat pembelian lunas</p>
                </div>
            </div>

            @if($customer->identity_type === 'order')
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-[11.5px] font-medium text-amber-800">
                    <i class="fas fa-circle-info text-[11px]" aria-hidden="true"></i>
                    <span>Kontak belum tercatat, riwayat hanya mencakup satu pesanan.</span>
                </span>
            @endif
        </header>

        {{-- Summary Cards --}}
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex min-h-[96px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">WhatsApp</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <i class="fab fa-whatsapp text-[13px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="mt-2 break-all text-[14px] font-bold text-[#111827]">{{ $customer->phone ?? 'Belum tercatat' }}</dd>
            </div>

            <div class="flex min-h-[96px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Email</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                        <i class="fas fa-envelope text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="mt-2 break-all text-[14px] font-bold text-[#111827]">{{ $customer->display_email ?? 'Belum tercatat' }}</dd>
            </div>

            <div class="flex min-h-[96px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Jumlah pembelian</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-receipt text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="mt-2 text-[19px] font-bold tabular-nums text-[#111827]">{{ number_format($customer->purchase_count, 0, ',', '.') }} transaksi</dd>
            </div>

            <div class="flex min-h-[96px] flex-col justify-between rounded-[14px] border border-[#e9ebf0] bg-white p-4 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                <div class="flex items-center justify-between">
                    <dt class="text-[12px] font-medium text-[#53565a]">Total belanja</dt>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                        <i class="fas fa-coins text-[12px]" aria-hidden="true"></i>
                    </span>
                </div>
                <dd class="mt-2 text-[19px] font-bold tabular-nums text-[#111827]">Rp {{ number_format($customer->total_spent, 0, ',', '.') }}</dd>
            </div>
        </dl>

        {{-- Order History Table --}}
        <section class="overflow-hidden rounded-[14px] border border-[#e9ebf0] bg-white shadow-[0px_2px_4px_rgba(38,39,35,0.03)]" aria-labelledby="customer-history">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e9ebf0] px-5 py-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#fff6f0] text-[#df5826]">
                        <i class="fas fa-clock-rotate-left text-[12px]" aria-hidden="true"></i>
                    </span>
                    <h2 id="customer-history" class="text-[15px] font-bold text-[#111827]">Riwayat pembelian</h2>
                </div>
                <span class="rounded-full border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-1 text-[11px] font-medium text-[#53565a]">
                    Zona waktu {{ $timezone }}
                </span>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[45rem] text-left text-[13px]">
                    <thead class="border-b border-[#e9ebf0] bg-[#f8f9fa] text-[11px] font-bold uppercase tracking-wider text-[#53565a]">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Pesanan dan waktu</th>
                            <th scope="col" class="px-5 py-3.5">Outlet</th>
                            <th scope="col" class="px-5 py-3.5">Item</th>
                            <th scope="col" class="px-5 py-3.5">Pembayaran</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f1f3f5]">
                        @foreach($orders as $order)
                            <tr class="align-top transition hover:bg-[#fafbfc]">
                                <td class="whitespace-nowrap px-5 py-3.5 text-[#111827]">
                                    <span class="inline-block rounded bg-[#fff6f0] px-2 py-0.5 font-mono text-[11.5px] font-bold text-[#df5826]">#{{ $order->id }}</span>
                                    <time class="mt-1 block text-[12px] text-[#53565a]" datetime="{{ \Carbon\CarbonImmutable::parse($order->ordered_at, config('app.timezone'))->toIso8601String() }}">
                                        {{ \Carbon\CarbonImmutable::parse($order->ordered_at, config('app.timezone'))->timezone($timezone)->format('d/m/Y H:i') }}
                                    </time>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#e9ebf0] bg-[#f8f9fa] px-2.5 py-0.5 text-[11.5px] font-semibold text-[#111827]">
                                        <i class="fas fa-store text-[10px] text-[#df5826]" aria-hidden="true"></i>
                                        {{ $order->outlet ?? 'Outlet tidak tercatat' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-[#111827]">
                                    <ul class="space-y-1 text-[12.5px]">
                                        @forelse($items->get($order->id, []) as $item)
                                            <li>
                                                <span class="font-semibold text-[#df5826]">{{ $item->quantity }} ×</span>
                                                <span>{{ $item->product_name }}</span>@if($item->variant_name)<span class="text-[#7f837e]"> · {{ $item->variant_name }}</span>@endif
                                            </li>
                                        @empty
                                            <li class="text-[#7f837e]">—</li>
                                        @endforelse
                                    </ul>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-full border border-[#e9ebf0] bg-white px-2.5 py-0.5 text-[11.5px] font-semibold text-[#111827]">
                                        {{ match ($order->payment_method) { 'CASH' => 'Tunai', 'CARD' => 'Kartu', default => $order->payment_method ?: '—' } }}
                                    </span>
                                    @php
                                        $fulfillmentLabel = match ($order->fulfillment_type) { 'DINE_IN' => 'Makan di tempat', 'TAKEAWAY' => 'Bawa pulang', 'DELIVERY' => 'Pesan antar', default => '' };
                                    @endphp
                                    @if($fulfillmentLabel)
                                        <span class="mt-1 block text-[11.5px] text-[#7f837e]">{{ $fulfillmentLabel }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-bold tabular-nums text-[#111827]">
                                    Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())
                <div class="border-t border-[#e9ebf0] px-5 py-3.5">{{ $orders->links() }}</div>
            @endif
        </section>
    </div>
@endsection
