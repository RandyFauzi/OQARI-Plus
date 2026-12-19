<?php

namespace App\Actions\Inventory;

use App\Models\FinancialJournal;
use App\Models\GoodsReceipt;
use Illuminate\Support\Facades\Schema;

class SyncGoodsReceiptToJournal
{
    public function execute(GoodsReceipt $receipt): ?FinancialJournal
    {
        if (! Schema::hasTable('financial_journals') || ! Schema::hasColumn('financial_journals', 'source_type')) {
            return null;
        }

        $receipt->loadMissing([
            'purchaseOrder.supplier:id,name',
            'items.purchaseOrderItem:id,unit_cost',
        ]);

        $order = $receipt->purchaseOrder;
        if (! $order || ! $order->shop_id) {
            return null;
        }

        $totalCost = round((float) $receipt->items->sum(function ($item): float {
            $qty = (float) $item->accepted_quantity;
            $unitCost = (float) ($item->purchaseOrderItem?->unit_cost ?? 0);

            return $qty > 0 && $unitCost > 0 ? $qty * $unitCost : 0.0;
        }), 2);

        if ($totalCost <= 0) {
            return null;
        }

        $timezone = config('attendance.timezone') ?? config('app.timezone');
        $entryDate = ($receipt->created_at ?? now())->timezone($timezone)->toDateString();
        $supplierName = $order->supplier?->name ?? 'Supplier';

        return FinancialJournal::updateOrCreate(
            [
                'shop_id' => $order->shop_id,
                'source_type' => GoodsReceipt::class,
                'source_id' => $receipt->id,
            ],
            [
                'branch_id' => null,
                'entry_date' => $entryDate,
                'type' => FinancialJournal::TypeExpense,
                'category' => 'Belanja Bahan',
                'payment_method' => 'TRANSFER',
                'amount' => $totalCost,
                'description' => 'Pembelian Bahan PO #'.$order->id.' · '.$supplierName.' ('.$receipt->delivery_reference.')',
                'reference_no' => $receipt->delivery_reference,
                'created_by' => $receipt->received_by ?? $order->created_by,
            ],
        );
    }

    public function backfillShop(int $shopId): int
    {
        if (
            ! Schema::hasTable('goods_receipts')
            || ! Schema::hasTable('financial_journals')
            || ! Schema::hasColumn('financial_journals', 'source_type')
        ) {
            return 0;
        }

        $existingReceiptIds = FinancialJournal::withTrashed()
            ->where('shop_id', $shopId)
            ->where('source_type', GoodsReceipt::class)
            ->whereNotNull('source_id')
            ->pluck('source_id')
            ->all();

        $receipts = GoodsReceipt::query()
            ->whereHas('purchaseOrder', fn ($q) => $q->where('shop_id', $shopId))
            ->when($existingReceiptIds !== [], fn ($q) => $q->whereNotIn('id', $existingReceiptIds))
            ->with(['purchaseOrder.supplier:id,name', 'items.purchaseOrderItem:id,unit_cost'])
            ->get();

        $count = 0;
        foreach ($receipts as $receipt) {
            if ($this->execute($receipt) !== null) {
                $count++;
            }
        }

        return $count;
    }
}
