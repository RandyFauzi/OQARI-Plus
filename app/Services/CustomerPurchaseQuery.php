<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CustomerPurchaseQuery
{
    public function __construct(private BranchSalesQuery $sales, private SchemaCompatibility $schema) {}

    public function purchases(int $shopId, ?int $branchId): Builder
    {
        $phone = 'TRIM(customer_phone)';
        foreach ([' ', '-', '.', '(', ')', '+'] as $separator) {
            $phone = "REPLACE($phone, '$separator', '')";
        }
        $nonDigits = $phone;
        foreach (range(0, 9) as $digit) {
            $nonDigits = "REPLACE($nonDigits, '$digit', '')";
        }
        $orderedAt = $this->schema->hasColumn('orders', 'offline_created_at')
            ? 'COALESCE(offline_created_at, created_at)'
            : 'created_at';

        $contacts = $this->sales->paidOrders($shopId, $branchId === null ? null : [$branchId])
            ->select('orders.id', 'branch_id', 'grand_total', 'payment_method', 'fulfillment_type')
            ->selectRaw("NULLIF(TRIM(customer_name), '') AS customer_name")
            ->selectRaw("NULLIF(LOWER(TRIM(customer_email)), '') AS email")
            ->selectRaw("CASE WHEN LENGTH($phone) BETWEEN 8 AND 15 AND $nonDigits = '' THEN $phone END AS phone")
            ->selectRaw("$orderedAt AS ordered_at")
            ->toBase();

        $identified = DB::query()->fromSub($contacts, 'order_contacts')
            ->where(fn (Builder $query) => $query->whereNotNull('phone')->orWhereNotNull('email')
                ->orWhereRaw("LOWER(customer_name) NOT IN ('walk-in', 'walk-in customer', 'guest', 'pelanggan')"))
            ->select('*')
            ->selectRaw("CASE WHEN phone IS NOT NULL THEN 'phone' WHEN email IS NOT NULL THEN 'email' ELSE 'order' END AS identity_type")
            ->selectRaw('COALESCE(CASE
                WHEN SUBSTR(phone, 1, 3) = ? THEN SUBSTR(phone, 3)
                WHEN SUBSTR(phone, 1, 2) = ? THEN SUBSTR(phone, 2)
                ELSE phone END, email, CAST(id AS CHAR)) AS identity_value', ['628', '08']);

        return DB::query()->fromSub($identified, 'identified_orders');
    }

    public function summaries(Builder $purchases, ?string $search = null): Builder
    {
        $customer = 'PARTITION BY identity_type, identity_value';
        $latest = 'ordered_at DESC, id DESC';
        $ranked = (clone $purchases)->select('*')
            ->selectRaw("ROW_NUMBER() OVER ($customer ORDER BY $latest) AS customer_rank")
            ->selectRaw("COUNT(*) OVER ($customer) AS purchase_count")
            ->selectRaw("SUM(grand_total) OVER ($customer) AS total_spent")
            ->selectRaw("FIRST_VALUE(customer_name) OVER ($customer ORDER BY CASE WHEN customer_name IS NULL THEN 1 ELSE 0 END, $latest) AS display_name")
            ->selectRaw("FIRST_VALUE(email) OVER ($customer ORDER BY CASE WHEN email IS NULL THEN 1 ELSE 0 END, $latest) AS display_email");

        if ($search !== null) {
            $term = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $matches = "LOWER(customer_name) LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'";
            $bindings = [$term, $term];

            if (preg_match('/\A[0-9+ ().-]+\z/', $search) && ($digits = preg_replace('/\D/', '', $search)) !== '') {
                $normalized = preg_replace('/\A(?:62|0)(?=8)/', '', $digits);
                $matches .= ' OR phone LIKE ? OR (identity_type = ? AND identity_value LIKE ?)';
                array_push($bindings, '%'.$digits.'%', 'phone', '%'.$normalized.'%');
            }

            $ranked->selectRaw("MAX(CASE WHEN $matches THEN 1 ELSE 0 END) OVER ($customer) AS matches_search", $bindings);
        }

        return DB::query()->fromSub($ranked, 'customer_summaries')
            ->where('customer_rank', 1)
            ->when($search !== null, fn (Builder $query) => $query->where('matches_search', 1))
            ->orderByDesc('ordered_at')->orderByDesc('id');
    }

    public function pageWithOutlets(Builder $query, int $shopId): LengthAwarePaginator
    {
        $page = $query->paginate(20);
        $branchNames = DB::table('branches')->where('shop_id', $shopId)
            ->whereIn('id', $page->getCollection()->pluck('branch_id')->filter()->unique()->all())
            ->pluck('name', 'id');

        return $page->through(function (object $purchase) use ($branchNames): object {
            $purchase->outlet = $branchNames->get($purchase->branch_id);

            return $purchase;
        });
    }

    public function orderItems(LengthAwarePaginator $orders): Collection
    {
        return DB::table('order_items')->whereIn('order_id', $orders->getCollection()->pluck('id')->all())
            ->where(fn (Builder $query) => $query->whereNull('status')->orWhere('status', '!=', 'cancelled'))
            ->orderBy('id')->get(['order_id', 'product_name', 'variant_name', 'quantity'])
            ->groupBy('order_id');
    }
}
