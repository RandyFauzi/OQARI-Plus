<?php

namespace App\Actions\Payment;

use App\Actions\Register\ExpireRegisterShifts;
use App\Jobs\SendOrderReceiptEmail;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Processes payment for a confirmed, unpaid order.
 *
 * Responsibilities:
 * - Creates a Payment ledger record
 * - Marks order as PAID
 * - If payment_method = CASH: increments total_cash_sales on active CashRegisterSession
 * - If payment_method = QRIS: increments total_qris_sales (settlement handled separately)
 *
 * Does NOT process Xendit gateway calls — that is the gateway integration layer.
 */
class ProcessPayment
{
    /**
     * @param  string  $method  CASH | QRIS | TRANSFER | OTHER
     * @param  float  $amountPaid  Physical amount tendered by customer
     * @param  string|null  $reference  External reference (Xendit ID, transfer ref, etc.)
     */
    public function execute(Order $order, string $method, float $amountPaid, ?string $reference = null, ?int $registerSessionId = null, ?CarbonInterface $offlineCreatedAt = null): Payment
    {
        return DB::transaction(function () use ($order, $method, $amountPaid, $reference, $registerSessionId, $offlineCreatedAt) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->payment_status === 'PAID') {
                throw ValidationException::withMessages(['amount_paid' => 'Pesanan sudah dibayar.']);
            }
            if ($amountPaid < $order->grand_total) {
                throw ValidationException::withMessages(['amount_paid' => 'Jumlah pembayaran kurang.']);
            }

            $session = $this->paymentSession($order, $registerSessionId, $offlineCreatedAt);
            $change = $amountPaid - $order->grand_total;

            // 1. Create Payment record
            $payment = Payment::create([
                'shop_id' => $order->shop_id,
                'order_id' => $order->id,
                'payment_method' => $method,
                'amount' => $order->grand_total,
                'reference_number' => $reference,
            ]);

            // 2. Mark order as PAID
            $order->update([
                'payment_status' => 'PAID',
                'payment_method' => $method,
                'payment_reference' => $reference,
                'amount_paid' => $amountPaid,
                'change_amount' => $change,
                'paid_at' => now(),
            ]);

            match (strtoupper($method)) {
                'CASH' => $session->increment('total_cash_sales', $order->grand_total),
                'QRIS' => $session->increment('total_qris_sales', $order->grand_total),
                default => $session->increment('total_other_sales', $order->grand_total),
            };
            if ($session->status === 'CLOSED' && strtoupper($method) === 'CASH') {
                $session->increment('expected_cash', $order->grand_total);
            }

            if ($order->customer_email) {
                DB::afterCommit(function () use ($order) {
                    dispatch(new SendOrderReceiptEmail($order->id));
                });
            }

            return $payment;
        });
    }

    private function paymentSession(Order $order, ?int $registerSessionId, ?CarbonInterface $offlineCreatedAt): CashRegisterSession
    {
        $scope = CashRegisterSession::where('user_id', auth()->id())
            ->whereHas('register', fn ($query) => $query->where('shop_id', $order->shop_id));

        if ($registerSessionId !== null || $offlineCreatedAt !== null) {
            $session = $offlineCreatedAt ? (clone $scope)
                ->when($registerSessionId !== null, fn (Builder $query) => $query->whereKey($registerSessionId))
                ->whereRaw('COALESCE(opened_at, created_at) <= ?', [$offlineCreatedAt])
                ->where(fn (Builder $query) => $query->where('status', 'OPEN')->orWhere('closed_at', '>=', $offlineCreatedAt))
                ->latest('opened_at')->latest('id')->lockForUpdate()->first() : null;

            if ($session) {
                if ($session->status === 'OPEN' || ($session->status === 'CLOSED' && $session->actual_cash === null && $session->difference === null)) {
                    return $session;
                }
                throw ValidationException::withMessages(['amount_paid' => 'Kas shift asal sudah dihitung. Cocokkan transaksi offline dengan owner.']);
            }

            if ($registerSessionId !== null || (clone $scope)->where('closed_at', '>=', $offlineCreatedAt)->exists()) {
                throw ValidationException::withMessages(['amount_paid' => 'Shift asal transaksi offline tidak ditemukan. Cocokkan dengan owner.']);
            }
        }

        $cutoff = app(ExpireRegisterShifts::class)->cutoff();
        $session = (clone $scope)->where('status', 'OPEN')
            ->whereRaw('COALESCE(opened_at, created_at) >= ?', [$cutoff])->lockForUpdate()->first();

        // Fallback to any active daily session in the outlet/shop (shared across devices & Owner)
        if (! $session) {
            $session = CashRegisterSession::whereHas('register', fn ($query) => $query->where('shop_id', $order->shop_id))
                ->where('status', 'OPEN')
                ->whereRaw('COALESCE(opened_at, created_at) >= ?', [$cutoff])
                ->latest('opened_at')->latest('id')->lockForUpdate()->first();
        }

        // Owner never gets blocked by missing shift gate; auto-create today's 0-petty-cash register session
        if (! $session && auth()->user()?->role === 'owner') {
            $register = CashRegister::where('shop_id', $order->shop_id)->where('is_active', true)->orderBy('id')->first()
                ?? CashRegister::create(['shop_id' => $order->shop_id, 'name' => 'Main Register', 'is_active' => true]);

            $session = CashRegisterSession::create([
                'cash_register_id' => $register->id,
                'user_id' => auth()->id(),
                'opened_at' => now(),
                'opening_cash' => 0,
                'expected_cash' => 0,
                'actual_cash' => 0,
                'difference' => 0,
                'total_cash_sales' => 0,
                'total_qris_sales' => 0,
                'total_other_sales' => 0,
                'status' => 'OPEN',
            ]);
        }

        if (! $session) {
            throw ValidationException::withMessages(['amount_paid' => 'Buka shift kasir Anda sebelum menerima pembayaran.']);
        }

        return $session;
    }
}
