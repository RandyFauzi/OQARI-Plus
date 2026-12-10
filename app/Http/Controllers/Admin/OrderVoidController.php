<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoidOrderItemRequest;
use App\Http\Requests\VoidOrderRequest;
use App\Models\VoidReason;
use App\Services\VoidTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderVoidController extends Controller
{
    public function reasons(Request $request): JsonResponse
    {
        $shopId = (int) $request->user()->shop_id;
        $reasons = VoidReason::ensureDefaultsForShop($shopId);

        return response()->json([
            'reasons' => $reasons->map(fn (VoidReason $r): array => [
                'id' => $r->id,
                'code' => $r->code,
                'label' => $r->label,
                'requires_note' => $r->requires_note,
                'requires_approval' => $r->requires_approval,
                'default_stock_action' => $r->default_stock_action,
            ])->values(),
        ]);
    }

    public function voidOrder(VoidOrderRequest $request, int $order, VoidTransactionService $service): JsonResponse
    {
        $payload = $request->validated();
        $payload['idempotency_key'] = $request->header('Idempotency-Key') ?: ($payload['idempotency_key'] ?? null);

        $voidTx = $service->voidOrder($request->user(), $order, $payload);

        return response()->json([
            'success' => true,
            'void_transaction' => $voidTx,
            'order' => $voidTx->order()->first(),
        ]);
    }

    public function voidItem(VoidOrderItemRequest $request, int $item, VoidTransactionService $service): JsonResponse
    {
        $payload = $request->validated();
        $payload['idempotency_key'] = $request->header('Idempotency-Key') ?: ($payload['idempotency_key'] ?? null);

        $voidTx = $service->voidOrderItem(
            $request->user(),
            $item,
            (float) $payload['quantity'],
            $payload,
        );

        return response()->json([
            'success' => true,
            'void_transaction' => $voidTx,
            'order' => $voidTx->order()->first(),
        ]);
    }
}
