<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BranchContext;
use App\Services\CustomerPurchaseQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class CustomerPurchaseController extends Controller
{
    public function __construct(private BranchContext $branches, private CustomerPurchaseQuery $customers) {}

    public function index(Request $request): Response
    {
        $filter = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $search = $filter['q'] ?? null;
        $scope = $this->scope($request);
        $purchases = $this->customers->purchases($scope['shopId'], $scope['branchId']);
        $customers = $this->customers->pageWithOutlets($this->customers->summaries($purchases, $search), $scope['shopId'])
            ->appends(array_filter(['q' => $search, 'outlet' => $scope['outletFilter']]));

        return $this->page('Admin.Customers.index', $scope + compact('customers', 'search'));
    }

    public function show(Request $request, int $purchase): Response
    {
        $scope = $this->scope($request);
        $purchases = $this->customers->purchases($scope['shopId'], $scope['branchId']);
        $selected = (clone $purchases)->where('id', $purchase)->first(['identity_type', 'identity_value']);
        abort_unless($selected, 404);

        $purchases->where('identity_type', $selected->identity_type)->where('identity_value', $selected->identity_value);
        $customer = $this->customers->summaries($purchases)->first();
        abort_unless($customer, 404);
        $orders = $this->customers->pageWithOutlets($purchases->orderByDesc('ordered_at')->orderByDesc('id'), $scope['shopId'])
            ->appends(array_filter(['outlet' => $scope['outletFilter']]));
        $items = $this->customers->orderItems($orders);

        return $this->page('Admin.Customers.show', $scope + compact('customer', 'orders', 'items'));
    }

    /** @return array{shopId: int, branchId: ?int, isBusiness: bool, outletFilter: ?int, outlets: Collection, scopeName: string, routePrefix: string} */
    private function scope(Request $request): array
    {
        $member = $request->user();
        abort_unless($member->shop_id && $member->role !== 'superadmin', 403);
        $isBusiness = $request->routeIs('admin.owner.customers.*');
        abort_if($isBusiness && $member->role !== 'owner', 403);

        $outlets = collect();
        $outletFilter = null;
        $branch = $this->branches->branch();
        if ($isBusiness) {
            $this->branches->clear();
            $filter = $request->validate(['outlet' => ['nullable', 'integer', 'min:1']]);
            $outlets = $member->shop->branches()->orderBy('name')->get(['id', 'name', 'is_active']);
            $outletFilter = isset($filter['outlet']) ? (int) $filter['outlet'] : null;
            $branch = $outlets->firstWhere('id', $outletFilter);
            abort_if($outletFilter !== null && ! $branch, 404);
        } else {
            abort_if($member->shop?->branches_enabled && ! $branch, 404);
        }

        return [
            'shopId' => $member->shop_id,
            'branchId' => $branch?->id,
            'isBusiness' => $isBusiness,
            'outletFilter' => $outletFilter,
            'outlets' => $outlets,
            'scopeName' => $branch?->name ?? ($isBusiness ? 'Semua outlet' : $member->shop->name),
            'routePrefix' => $isBusiness ? 'admin.owner.customers.' : 'admin.customers.',
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
