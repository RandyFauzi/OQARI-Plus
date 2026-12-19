<?php

namespace App\Actions;

use App\Actions\Inventory\SyncGoodsReceiptToJournal;
use App\Models\Branch;
use App\Models\CashDrawerTransaction;
use App\Models\FinancialJournal;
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
    /** @param array{date?: ?string, period?: ?string, format?: ?string, page?: int|string, branch_id?: ?string} $filters */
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

    /** @param array<string, mixed> $filters */
    public function resolveSelectedBranchId(User $user, array $filters): ?int
    {
        $rawBranch = $filters['branch_id'] ?? null;
        if ($rawBranch === 'all') {
            return null;
        }
        if (is_numeric($rawBranch) && (int) $rawBranch > 0) {
            $exists = Branch::where('shop_id', $user->shop_id)->whereKey((int) $rawBranch)->exists();

            return $exists ? (int) $rawBranch : null;
        }

        return app(BranchContext::class)->id((int) $user->shop_id);
    }

    /** @param array<string, mixed> $filters */
    public function isWarehouseFilter(array $filters): bool
    {
        return ($filters['branch_id'] ?? null) === 'warehouse';
    }

    private function query(User $user, array $filters): Builder
    {
        [, $period, $start, $end] = $this->range($filters);
        $channel = strtoupper((string) ($filters['channel'] ?? 'all'));
        $paymentMethod = strtoupper((string) ($filters['payment_method'] ?? 'all'));
        $isWarehouse = $this->isWarehouseFilter($filters);
        $selectedBranchId = $isWarehouse ? null : $this->resolveSelectedBranchId($user, $filters);

        return Order::withoutGlobalScope('branch')
            ->where('shop_id', $user->shop_id)
            ->when($isWarehouse, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when(! $isWarehouse && $selectedBranchId !== null, fn (Builder $q) => $q->where('branch_id', $selectedBranchId))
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
        if ($user->shop_id) {
            app(SyncGoodsReceiptToJournal::class)->backfillShop((int) $user->shop_id);
        }

        [$date, $period, $start, $end] = $this->range($filters);
        $timezone = config('attendance.timezone');
        $isWarehouse = $this->isWarehouseFilter($filters);
        $selectedBranchId = $isWarehouse ? null : $this->resolveSelectedBranchId($user, $filters);
        $branches = $user->shop?->branches_enabled
            ? $user->shop->branches()->where('is_active', true)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();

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
        $transactions = (clone $query)->with(['table:id,name', 'branch:id,name'])->orderByRaw('COALESCE(paid_at, created_at) DESC')->orderByDesc('id')->paginate(25)->withQueryString();
        $bestSellers = DB::table('order_items')->joinSub((clone $query)->select('id'), 'paid_orders', 'paid_orders.id', '=', 'order_items.order_id')
            ->where(fn ($q) => $q->whereNull('order_items.status')->orWhereNotIn('order_items.status', ['cancelled', 'voided']))
            ->select(
                'product_name',
                DB::raw('SUM(CASE WHEN (quantity - COALESCE(voided_quantity, 0)) > 0 THEN (quantity - COALESCE(voided_quantity, 0)) ELSE 0 END) AS total_qty'),
                DB::raw('SUM(CASE WHEN (subtotal - COALESCE(voided_amount, 0)) > 0 THEN (subtotal - COALESCE(voided_amount, 0)) ELSE 0 END) AS total_revenue')
            )
            ->groupBy('product_name')->orderByDesc('total_qty')->limit(5)->get();

        $totalCashIn = 0.0;
        $totalCashOut = 0.0;
        $cashOutTransactions = new LengthAwarePaginator([], 0, 25, 1, ['pageName' => 'cash_out_page']);
        if (Schema::hasTable('cash_drawer_transactions') && ! $isWarehouse) {
            $cashOutBuilder = CashDrawerTransaction::whereIn('type', ['CASH_IN', 'CASH_OUT'])
                ->whereNull('cancelled_at')
                ->when($period !== 'all', fn ($q) => $q->whereBetween('created_at', [$start, $end]));

            if ($selectedBranchId !== null) {
                $cashOutBuilder->whereHas('session.register', fn ($q) => $q->where('shop_id', $user->shop_id)->where('branch_id', $selectedBranchId));
            } elseif (Schema::hasColumn('cash_drawer_transactions', 'shop_id')) {
                $cashOutBuilder->where('shop_id', $user->shop_id);
            } else {
                $cashOutBuilder->whereHas('session.register', fn ($q) => $q->where('shop_id', $user->shop_id));
            }

            $totalCashIn = (float) (clone $cashOutBuilder)->where('type', 'CASH_IN')->sum('amount');
            $totalCashOut = (float) (clone $cashOutBuilder)->where('type', 'CASH_OUT')->sum('amount');
            $cashOutTransactions = $cashOutBuilder->with(['user:id,name', 'session.register:id,name,branch_id', 'session.register.branch:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(25, ['*'], 'cash_out_page')
                ->withQueryString();
        }

        $manualIncomeTotal = 0.0;
        $manualExpenseTotal = 0.0;
        $manualJournals = new LengthAwarePaginator([], 0, 25, 1, ['pageName' => 'journal_page']);
        if (Schema::hasTable('financial_journals')) {
            $journalBuilder = $this->journalQuery($user, $filters, $selectedBranchId, $isWarehouse);
            $manualIncomeTotal = (float) (clone $journalBuilder)->where('type', FinancialJournal::TypeIncome)->sum('amount');
            $manualExpenseTotal = (float) (clone $journalBuilder)->where('type', FinancialJournal::TypeExpense)->sum('amount');
            $manualJournals = $journalBuilder->with(['branch:id,name', 'creator:id,name'])
                ->orderByDesc('entry_date')
                ->orderByDesc('id')
                ->paginate(25, ['*'], 'journal_page')
                ->withQueryString();
        }

        $netOperatingProfit = $grossProfit + $manualIncomeTotal - $manualExpenseTotal - $totalCashOut;

        $outletBreakdown = collect();
        if (! $isWarehouse && $selectedBranchId === null && $branches->isNotEmpty()) {
            $orderByBranch = (clone $query)
                ->selectRaw('branch_id, COUNT(*) AS transactions_count, COALESCE(SUM(subtotal - discount_amount), 0) AS net_sales, COALESCE(SUM(total_cogs), 0) AS cogs_total'.$merchantFeeSelect)
                ->groupBy('branch_id')
                ->get()
                ->keyBy('branch_id');

            $journalByBranch = Schema::hasTable('financial_journals')
                ? $this->journalQuery($user, $filters, null, false)
                    ->selectRaw('branch_id, type, COALESCE(SUM(amount), 0) AS total')
                    ->groupBy('branch_id', 'type')
                    ->get()
                : collect();

            $cashOutByBranch = Schema::hasTable('cash_drawer_transactions')
                ? CashDrawerTransaction::query()
                    ->join('cash_register_sessions', 'cash_register_sessions.id', '=', 'cash_drawer_transactions.cash_register_session_id')
                    ->join('cash_registers', 'cash_registers.id', '=', 'cash_register_sessions.cash_register_id')
                    ->where('cash_registers.shop_id', $user->shop_id)
                    ->where('cash_drawer_transactions.type', 'CASH_OUT')
                    ->whereNull('cash_drawer_transactions.cancelled_at')
                    ->when($period !== 'all', fn ($q) => $q->whereBetween('cash_drawer_transactions.created_at', [$start, $end]))
                    ->selectRaw('cash_registers.branch_id, COALESCE(SUM(cash_drawer_transactions.amount), 0) AS total')
                    ->groupBy('cash_registers.branch_id')
                    ->pluck('total', 'cash_registers.branch_id')
                : collect();

            $outletBreakdown = $branches->map(function (Branch $branch) use ($orderByBranch, $journalByBranch, $cashOutByBranch): array {
                $row = $orderByBranch->get($branch->id);
                $txCount = (int) ($row?->transactions_count ?? 0);
                $bNetSales = (float) ($row?->net_sales ?? 0) - (float) ($row?->merchant_fee_total ?? 0);
                $bCogs = (float) ($row?->cogs_total ?? 0);
                $bGrossProfit = $bNetSales - $bCogs;
                $bManualIncome = (float) ($journalByBranch->first(fn ($j) => (int) $j->branch_id === $branch->id && $j->type === FinancialJournal::TypeIncome)?->total ?? 0);
                $bManualExpense = (float) ($journalByBranch->first(fn ($j) => (int) $j->branch_id === $branch->id && $j->type === FinancialJournal::TypeExpense)?->total ?? 0);
                $bCashOut = (float) ($cashOutByBranch->get($branch->id) ?? 0);

                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'is_warehouse' => false,
                    'transactions_count' => $txCount,
                    'net_sales' => $bNetSales,
                    'cogs' => $bCogs,
                    'gross_profit' => $bGrossProfit,
                    'manual_income' => $bManualIncome,
                    'manual_expense' => $bManualExpense,
                    'cash_out' => $bCashOut,
                    'net_profit' => $bGrossProfit + $bManualIncome - $bManualExpense - $bCashOut,
                ];
            })->values();

            $wManualIncome = (float) ($journalByBranch->first(fn ($j) => $j->branch_id === null && $j->type === FinancialJournal::TypeIncome)?->total ?? 0);
            $wManualExpense = (float) ($journalByBranch->first(fn ($j) => $j->branch_id === null && $j->type === FinancialJournal::TypeExpense)?->total ?? 0);
            $outletBreakdown->push([
                'id' => 'warehouse',
                'name' => 'Gudang Utama / Pusat',
                'is_warehouse' => true,
                'transactions_count' => 0,
                'net_sales' => 0.0,
                'cogs' => 0.0,
                'gross_profit' => 0.0,
                'manual_income' => $wManualIncome,
                'manual_expense' => $wManualExpense,
                'cash_out' => 0.0,
                'net_profit' => $wManualIncome - $wManualExpense,
            ]);
        }

        return compact(
            'date',
            'period',
            'channel',
            'paymentMethod',
            'selectedBranchId',
            'isWarehouse',
            'branches',
            'transactionsCount',
            'grossSales',
            'merchantFeeTotal',
            'netSales',
            'totalCogs',
            'grossProfit',
            'grandTotal',
            'aov',
            'margin',
            'payments',
            'transactions',
            'bestSellers',
            'timezone',
            'totalCashIn',
            'totalCashOut',
            'cashOutTransactions',
            'manualIncomeTotal',
            'manualExpenseTotal',
            'manualJournals',
            'netOperatingProfit',
            'outletBreakdown',
        );
    }

    /** @param array<string, mixed> $filters */
    private function journalQuery(User $user, array $filters, ?int $selectedBranchId, bool $isWarehouse = false): Builder
    {
        [, $period, $start, $end] = $this->range($filters);
        $timezone = config('attendance.timezone');
        $paymentMethod = strtoupper((string) ($filters['payment_method'] ?? 'all'));

        return FinancialJournal::where('shop_id', $user->shop_id)
            ->when($isWarehouse, fn (Builder $q) => $q->whereNull('branch_id'))
            ->when(! $isWarehouse && $selectedBranchId !== null, fn (Builder $q) => $q->where('branch_id', $selectedBranchId))
            ->when($period !== 'all', fn (Builder $q) => $q
                ->whereDate('entry_date', '>=', $start->timezone($timezone)->toDateString())
                ->whereDate('entry_date', '<=', $end->timezone($timezone)->toDateString()))
            ->when($paymentMethod !== '' && $paymentMethod !== 'ALL', fn (Builder $q) => $q->where('payment_method', $paymentMethod));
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

        if (! Schema::hasTable('cash_drawer_transactions') || $this->isWarehouseFilter($filters)) {
            return LazyCollection::empty();
        }

        $selectedBranchId = $this->resolveSelectedBranchId($user, $filters);

        $query = CashDrawerTransaction::whereIn('type', ['CASH_IN', 'CASH_OUT'])
            ->whereNull('cancelled_at')
            ->when($period !== 'all', fn ($q) => $q->whereBetween('created_at', [$start, $end]));

        if ($selectedBranchId !== null) {
            $query->whereHas('session.register', fn ($q) => $q->where('shop_id', $user->shop_id)->where('branch_id', $selectedBranchId));
        } elseif (Schema::hasColumn('cash_drawer_transactions', 'shop_id')) {
            $query->where('shop_id', $user->shop_id);
        } else {
            $query->whereHas('session.register', fn ($q) => $q->where('shop_id', $user->shop_id));
        }

        return $query->with(['user:id,name', 'session.register.branch:id,name'])->orderBy('id')->cursor()->map(function (CashDrawerTransaction $tx): array {
            $time = $tx->created_at ? $tx->created_at->timezone(config('attendance.timezone'))->format('Y-m-d H:i:s') : '';
            $desc = (string) $tx->description;
            if (preg_match('/^[=+@\-\t\r\n]/', $desc)) {
                $desc = "'".$desc;
            }
            $userName = $tx->user?->name ?? 'Kasir';
            $session = 'Shift #'.$tx->cash_register_session_id;
            $branchName = $tx->session?->register?->branch?->name ?? 'Utama';
            $typeLabel = $tx->type === 'CASH_IN' ? 'Kas Masuk' : 'Kas Keluar';

            return [$tx->id, $time, $branchName, $typeLabel, $desc, $userName, $session, (float) $tx->amount];
        });
    }

    /** @param array<string, mixed> $filters */
    public function journalRows(User $user, array $filters): LazyCollection
    {
        if (! Schema::hasTable('financial_journals')) {
            return LazyCollection::empty();
        }

        $isWarehouse = $this->isWarehouseFilter($filters);
        $selectedBranchId = $isWarehouse ? null : $this->resolveSelectedBranchId($user, $filters);

        return $this->journalQuery($user, $filters, $selectedBranchId, $isWarehouse)
            ->with(['branch:id,name', 'creator:id,name'])
            ->orderBy('entry_date')
            ->orderBy('id')
            ->cursor()
            ->map(function (FinancialJournal $journal): array {
                $desc = (string) $journal->description;
                if (preg_match('/^[=+@\-\t\r\n]/', $desc)) {
                    $desc = "'".$desc;
                }
                $typeLabel = $journal->type === FinancialJournal::TypeIncome ? 'Pemasukan' : 'Pengeluaran';

                return [
                    $journal->id,
                    $journal->entry_date?->format('Y-m-d') ?? '',
                    $journal->branch?->name ?? 'Gudang Utama / Pusat',
                    $typeLabel,
                    $journal->category,
                    $desc,
                    $journal->payment_method,
                    (float) $journal->amount,
                    $journal->creator?->name ?? 'Owner',
                ];
            });
    }
}
