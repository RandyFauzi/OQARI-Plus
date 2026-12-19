<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoidOrderItemRequest;
use App\Http\Requests\VoidOrderRequest;
use App\Models\User;
use App\Models\VoidReason;
use App\Services\OutletCrewSession;
use App\Services\VoidTransactionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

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

    public function voidOrder(VoidOrderRequest $request, int $order, VoidTransactionService $service, OutletCrewSession $crewSessions): JsonResponse
    {
        $payload = $request->validated();
        $payload['idempotency_key'] = $request->header('Idempotency-Key') ?: ($payload['idempotency_key'] ?? null);
        $actor = $this->resolveActor($request->user(), $crewSessions);

        try {
            $voidTx = $service->voidOrder($actor, $order, $payload);

            return response()->json([
                'success' => true,
                'void_transaction' => $voidTx,
                'order' => $voidTx->order()->first(),
            ]);
        } catch (ValidationException|ModelNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            Log::error('Order void failed', [
                'order_id' => $order,
                'user_id' => $actor->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);

            return response()->json([
                'message' => 'Gagal memproses void pesanan. Silakan coba lagi atau hubungi dukungan.',
            ], 500);
        }
    }

    public function voidItem(VoidOrderItemRequest $request, int $item, VoidTransactionService $service, OutletCrewSession $crewSessions): JsonResponse
    {
        $payload = $request->validated();
        $payload['idempotency_key'] = $request->header('Idempotency-Key') ?: ($payload['idempotency_key'] ?? null);
        $actor = $this->resolveActor($request->user(), $crewSessions);

        try {
            $voidTx = $service->voidOrderItem(
                $actor,
                $item,
                (float) $payload['quantity'],
                $payload,
            );

            return response()->json([
                'success' => true,
                'void_transaction' => $voidTx,
                'order' => $voidTx->order()->first(),
            ]);
        } catch (ValidationException|ModelNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            Log::error('Order item void failed', [
                'order_item_id' => $item,
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);

            return response()->json([
                'message' => 'Gagal memproses void item. Silakan coba lagi atau hubungi dukungan.',
            ], 500);
        }
    }

    private function resolveActor(User $user, OutletCrewSession $crewSessions): User
    {
        return $crewSessions->current($user) ?? $user;
    }
}
