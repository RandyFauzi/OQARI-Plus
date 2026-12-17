<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BranchSalesQuery
{
    /** @param  list<int>|null  $branchIds  Null represents a business with legacy single-outlet records. */
    public function paidOrders(int $shopId, ?array $branchIds): Builder
    {
        return Order::withoutGlobalScope('branch')->where('shop_id', $shopId)
            ->when($branchIds !== null, fn (Builder $query) => $query->whereIn('branch_id', $branchIds))
            ->where('payment_status', 'PAID')
            ->whereNotIn('order_status', ['CANCELLED', 'Dibatalkan', 'Cancelled', 'VOIDED']);
    }

    public function topProducts(Builder $orders, int $limit): Collection
    {
        $products = DB::table('order_items')
            ->joinSub((clone $orders)->select('id', 'branch_id')->toBase(), 'paid_orders', 'paid_orders.id', '=', 'order_items.order_id')
            ->where(fn ($query) => $query->whereNull('order_items.status')->orWhereNotIn('order_items.status', ['cancelled', 'voided']))
            ->select('paid_orders.branch_id', 'order_items.product_name')
            ->selectRaw('SUM(CASE WHEN (order_items.quantity - COALESCE(order_items.voided_quantity, 0)) > 0 THEN (order_items.quantity - COALESCE(order_items.voided_quantity, 0)) ELSE 0 END) AS units')
            ->groupBy('paid_orders.branch_id', 'order_items.product_name');
        $ranked = DB::query()->fromSub($products, 'branch_products')->select('*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY branch_id ORDER BY units DESC, product_name ASC) AS ranking');

        return DB::query()->fromSub($ranked, 'ranked_products')
            ->where('ranking', '<=', $limit)->orderBy('ranking')->orderBy('branch_id')->get();
    }
}
