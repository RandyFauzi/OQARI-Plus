<?php

namespace App\Actions;

use App\Models\CashDrawerTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\BranchContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\LazyCollection;

class BuildFinancialReport
{
    /** @param array{date?: ?string, period?: ?string, format?: ?string, page?: int|string} $filters */
    private function range(array $filters): array
    {
        $date = CarbonImmutable::parse($filters['date'] ?? CarbonImmutable::today(config('attendance.timezone'))->toDateString(), config('attendance.timezone'));
        $period = $filters['period'] ?? 'daily';
        $start = match ($period) {
            'weekly' => $date->startOfWeek(), 'monthly' => $date->startOfMonth(), default => $date->startOfDay()
        };
        $end = match ($period) {
            'weekly' => $date->endOfWeek(), 'monthly' => $date->endOfMonth(), default => $date->endOfDay()
        };

        return [$date->toDateString(), $period, $start->utc(), $end->utc()];
    }

    private function query(User $user, array $filters): Builder
    {
        [, $period, $start, $end] = $this->range($filters);
        $channel = strtoupper((string) ($filters['channel'] ?? 'all'));
        $paymentMethod = strtoupper((string) ($filters['payment_method'] ?? 'all'));

        return Order::where('shop_id', $user->shop_id)
            ->where('payment_status', 'PAID')
            ->whereNotIn('order_status', ['CANCELLED', 'Dibatalkan', 'Cancelled', 'VOIDED'])
            ->when($period !== 'all', fn (Builder $query) => $query->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start, $end]))
            ->when($channel !== '' && $channel !== 'ALL', function (Builder $query) use ($channel): void {
                if ($channel === 'WEB') {
                    $query->where(fn (Builder $q) => $q->where('payment_channel', Order::StaticQrisChannel)->orWhereNotNull('qr_request_id'));
                } elseif (in_array($channel, Order::MerchantChannels, true)) {
                    $query->where('order_channel', $channel);
                } else {
                    $query->where(fn (Builder $q) => $q->where('order_channel', $channel)
                        ->orWhere(fn (Builder $legacy) => $legacy->whereNull('order_channel')->where('fulfillment_type', $channel)));
                }
            })
            ->when($paymentMethod !== '' && $paymentMethod !== 'ALL', fn (Builder $query) => $query->where('payment_method', $paymentMethod));
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(User $user, array $filters): array
    {
        [$date, $period, $start, $end] = $this->range($filters);
        $query = $this->query($user, $filters);
        $hasMerchantFee = Schema::hasColumn('orders', 'merchant_fee_amount');
        $merchantFeeSelect = $hasMerchantFee ? ', COALESCE(SUM(merchant_fee_amount), 0) AS merchant_fee_total' : '';
        $totals = (clone $query)->selectRaw('COUNT(*) AS transactions_count, COALESCE(SUM(subtotal), 0) AS gross_sales, COALESCE(SUM(discount_amount), 0) AS discount_total, COALESCE(SUM(grand_total), 0) AS grand_total_sum, COALESCE(SUM(total_cogs), 0) AS cogs_total'.$merchantFeeSelect)->first();
        $transactionsCount = (int) $totals->transactions_count;
        $grossSales = (float) $totals->gross_sales;
        $merchantFeeTotal = (float) ($totals->merchant_fee_total ?? 0);
        $netSales = $grossSales - (float) $totals->discount_total - $merchantFeeTotal;
        $totalCogs = (float) $totals->cogs_total;
        $grossProfit = $netSales - $totalCogs;
        $grandTotal = (float) $totals->grand_total_sum;
        $aov = $transactionsCount > 0 ? $grandTotal / $transactionsCount : 0;
        $margin = $netSales > 0 ? round($grossProfit / $netSales * 100, 2) : 0;
        $channel = $filters['channel'] ?? 'all';
        $paymentMethod = $filters['payment_method'] ?? 'all';
        $payments = Payment::where('shop_id', $user->shop_id)->whereNull('cancelled_at')
            ->whereIn('order_id', (clone $query)->select('id'))
            ->when($period !== 'all', fn (Builder $q) => $q->whereBetween('created_at', [$start, $end]))
            ->select('payment_method', DB::raw('SUM(amount - COALESCE(refunded_amount, 0)) AS total'))->groupBy('payment_method')->pluck('total', 'payment_method');
        $transactions = (clone $query)->with('table:id,name')->orderByRaw('COALESCE(paid_at, created_at) DESC')->orderByDesc('id')->paginate(25)->withQueryString();
        $bestSellers = DB::table('order_items')->joinSub((clone $query)->select('id'), 'paid_orders', 'paid_orders.id', '=', 'order_items.order_id')
            ->where(fn ($q) => $q->whereNull('order_items.status')->orWhereNotIn('order_items.status', ['cancelled', 'voided']))
            ->select(
                'product_name',
                DB::raw('SUM(CASE WHEN (quantity - COALESCE(voided_quantity, 0)) > 0 THEN (quantity - COALESCE(voided_quantity, 0)) ELSE 0 END) AS total_qty'),
                DB::raw('SUM(CASE WHEN (subtotal - COALESCE(voided_amount, 0)) > 0 THEN (subtotal - COALESCE(voided_amount, 0)) ELSE 0 END) AS total_revenue')
            )
            ->groupBy('product_name')->orderByDesc('total_qty')->limit(5)->get();
        $timezone = config('attendance.timezone');

        $totalCashOut = 0.0;
        $cashOutTransactions = new LengthAwarePaginator([], 0, 25, 1, ['pageName' => 'cash_out_page']);
        if (Schema::hasTable('cash_drawer_transactions')) {
            $cashOutBuilder = CashDrawerTransaction::where('type', 'CASH_OUT')
                ->whereNull('cancelled_at')
                ->when($period !== 'all', fn ($q) => $q->whereBetween('created_at', [$start, $end]));

            if (Schema::hasColumn('cash_drawer_transactions', 'shop_id') && ! app(BranchContext::class)->id()) {
                $cashOutBuilder->where('shop_id', $user->shop_id);
            } else {
                $cashOutBuilder->whereHas('session.register', fn ($q) => $q->where('shop_id', $user->shop_id));
            }

            $totalCashOut = (float) (clone $cashOutBuilder)->sum('amount');
            $cashOutTransactions = $cashOutBuilder->with(['user:id,name', 'session.register:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(25, ['*'], 'cash_out_page')
                ->withQueryString();
        }

        return compact('date', 'period', 'channel', 'paymentMethod', 'transactionsCount', 'grossSales', 'merchantFeeTotal', 'netSales', 'totalCogs', 'grossProfit', 'grandTotal', 'aov', 'margin', 'payments', 'transactions', 'bestSellers', 'timezone', 'totalCashOut', 'cashOutTransactions');
    }

    /** @param array<string, mixed> $filters */
    public function rows(User $user, array $filters): LazyCollection
    {
        return $this->query($user, $filters)->orderBy('id')->cursor()->map(function (Order $order): array {
            $name = (string) $order->customer_name;
            if (preg_match('/^[=+@\-\t\r\n]/', $name)) {
                $name = "'".$name;
            }
            $net = (float) $order->subtotal - (float) $order->discount_amount;

            $isWeb = $order->payment_channel === Order::StaticQrisChannel || ! empty($order->qr_request_id);
            $source = ($isWeb ? 'Web · ' : (in_array($order->resolvedChannel(), Order::MerchantChannels, true) ? '' : 'Kasir · ')).$order->channelLabel();

            return [$order->id, $order->created_at->timezone(config('attendance.timezone'))->format('Y-m-d H:i:s'), $name, $source, $order->payment_method, $net, $order->total_cogs, $net - (float) $order->total_cogs, $order->grand_total];
        });
    }

    /** @param array<string, mixed> $filters */
    public function cashOutRows(User $user, array $filters): LazyCollection
    {
        [, $period, $start, $end] = $this->range($filters);

        if (! Schema::hasTable('cash_drawer_transactions')) {
            return LazyCollection::empty();
        }

        $query = CashDrawerTransaction::where('type', 'CASH_OUT')
            ->whereNull('cancelled_at')
            ->when($period !== 'all', fn ($q) => $q->whereBetween('created_at', [$start, $end]));

        if (Schema::hasColumn('cash_drawer_transactions', 'shop_id') && ! app(BranchContext::class)->id()) {
            $query->where('shop_id', $user->shop_id);
        } else {
            $query->whereHas('session.register', fn ($q) => $q->where('shop_id', $user->shop_id));
        }

        return $query->with(['user:id,name'])->orderBy('id')->cursor()->map(function (CashDrawerTransaction $tx): array {
            $time = $tx->created_at ? $tx->created_at->timezone(config('attendance.timezone'))->format('Y-m-d H:i:s') : '';
            $desc = (string) $tx->description;
            if (preg_match('/^[=+@\-\t\r\n]/', $desc)) {
                $desc = "'".$desc;
            }
            $userName = $tx->user?->name ?? 'Kasir';
            $session = 'Shift #'.$tx->cash_register_session_id;

            return [$tx->id, $time, $desc, $userName, $session, (float) $tx->amount];
        });
    }
}
