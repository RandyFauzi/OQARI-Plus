<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Register\CalculateExpectedCash;
use App\Actions\Register\CloseRegister;
use App\Actions\Register\ExpireRegisterShifts;
use App\Http\Controllers\Controller;
use App\Http\Requests\CloseRegisterRequest;
use App\Http\Requests\RegisterHistoryRequest;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Order;
use App\Models\User;
use App\Models\VoidTransaction;
use App\Services\BranchContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function openShift(Request $request, ExpireRegisterShifts $expire)
    {
        if ($request->has('opening_cash') && is_string($request->opening_cash)) {
            $val = trim($request->opening_cash);
            if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $val)) {
                $val = str_replace('.', '', $val);
                $val = str_replace(',', '.', $val);
            } elseif (preg_match('/^\d+,\d+$/', $val)) {
                $val = str_replace(',', '.', $val);
            }
            $request->merge(['opening_cash' => $val]);
        }

        $request->validate([
            'opening_cash' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999.99'],
            'register_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = Auth::user();
        $expire->execute((int) $user->shop_id);

        return DB::transaction(function () use ($user, $request) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Check if this outlet/shop already has an active daily Petty Cash session (shared across devices & accounts)
            $existingOutletSession = CashRegisterSession::whereHas('register', fn ($query) => $query->where('shop_id', $user->shop_id))
                ->where('status', 'OPEN')
                ->latest('id')
                ->first();

            if ($existingOutletSession) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'session' => $existingOutletSession,
                        'reused' => true,
                    ]);
                }

                return redirect()->back()->with('success', 'Petty Cash harian sudah aktif dan otomatis digunakan.');
            }

            $registers = CashRegister::where('shop_id', $user->shop_id)->where('is_active', true);
            if ($branch = app(BranchContext::class)->branch()) {
                $branch->newQuery()->whereKey($branch->id)->lockForUpdate()->firstOrFail();
                $register = $request->filled('register_id')
                    ? (clone $registers)->findOrFail($request->integer('register_id'))
                    : (clone $registers)->whereDoesntHave('sessions', fn ($scope) => $scope->where('status', 'OPEN'))->orderBy('id')->first();
            } else {
                $user->shop()->lockForUpdate()->firstOrFail();
                $register = CashRegister::firstOrCreate(
                    ['shop_id' => $user->shop_id, 'name' => 'Main Register'],
                    ['is_active' => true],
                );
            }

            $occupied = $register?->sessions()->where('status', 'OPEN')->latest('id')->first();
            if ($occupied) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'session' => $occupied,
                        'reused' => true,
                    ]);
                }

                return redirect()->back()->with('success', 'Petty Cash harian sudah aktif dan siap digunakan.');
            }
            if (! $register) {
                throw ValidationException::withMessages(['register_id' => 'Tidak ada terminal kasir aktif yang tersedia.']);
            }

            $session = CashRegisterSession::create([
                'cash_register_id' => $register->id,
                'user_id' => $user->id,
                'opened_at' => now(),
                'opening_cash' => $request->opening_cash,
                'expected_cash' => $request->opening_cash,
                'actual_cash' => 0,
                'difference' => 0,
                'total_cash_sales' => 0,
                'total_qris_sales' => 0,
                'total_other_sales' => 0,
                'status' => 'OPEN',
            ]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'session' => $session,
                ]);
            }

            return redirect()->back()->with('success', 'Shift berhasil dibuka!');
        });
    }

    public function index(RegisterHistoryRequest $request, CalculateExpectedCash $calculateExpectedCash): View
    {
        $user = $request->user();
        app(ExpireRegisterShifts::class)->execute((int) $user->shop_id);
        $filters = $request->validated();
        $shop = $user->shop;
        $contextBranch = app(BranchContext::class)->branch();
        $branches = ($shop?->branches_enabled && $user->role === 'owner' && ! $contextBranch)
            ? Branch::where('shop_id', $user->shop_id)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();
        $selectedBranchId = $contextBranch?->id;
        if ($selectedBranchId === null && is_numeric($filters['branch_id'] ?? null) && (int) $filters['branch_id'] > 0) {
            $selectedBranchId = $branches->firstWhere('id', (int) $filters['branch_id'])?->id;
        }

        $scope = CashRegisterSession::whereHas('register', fn ($query) => $query
            ->where('shop_id', $user->shop_id)
            ->when($selectedBranchId !== null, fn ($q) => $q->where('branch_id', $selectedBranchId)));
        $displayTz = config('attendance.timezone') ?? config('app.timezone');
        $fromUtc = ! empty($filters['from'])
            ? CarbonImmutable::createFromFormat('Y-m-d', $filters['from'], $displayTz)->startOfDay()->utc()
            : null;
        $toUtc = ! empty($filters['to'])
            ? CarbonImmutable::createFromFormat('Y-m-d', $filters['to'], $displayTz)->endOfDay()->utc()
            : null;

        $canViewAllOutletSessions = $user->can('view-reports') || in_array($user->role, ['owner', 'outlet', 'admin', 'manager'], true);
        $closeable = (clone $scope)->when(! $canViewAllOutletSessions, fn ($query) => $query->where('user_id', $user->id));
        $openSessions = (clone $closeable)->where('status', 'OPEN')->with(['register:id,name,branch_id', 'register.branch:id,name', 'user:id,name'])
            ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$user->id])->latest('id')->get();
        if ($openSessions->isEmpty() && ! isset($filters['shift'])) {
            $openSessions = (clone $scope)->where('status', 'OPEN')->with(['register:id,name,branch_id', 'register.branch:id,name', 'user:id,name'])->latest('id')->limit(1)->get();
        }
        $activeSession = isset($filters['shift'])
            ? (clone $closeable)->whereKey($filters['shift'])
                ->where(fn ($query) => $query->where('status', 'OPEN')->orWhere(fn ($pending) => $pending
                    ->where('status', 'CLOSED')->whereNotNull('closed_at')->whereNull('actual_cash')->whereNull('difference')))
                ->firstOrFail()
            : $openSessions->first();
        $activeSession?->load(['register.branch:id,name', 'user', 'transactions' => fn ($query) => $query->whereNull('cancelled_at')->latest('id')]);
        $breakdown = $activeSession ? $calculateExpectedCash->execute($activeSession) : null;
        $history = (clone $scope)
            ->with(['user', 'register.branch:id,name'])
            ->withSum(['transactions as cash_in_total' => fn ($q) => $q->whereNull('cancelled_at')->where('type', 'CASH_IN')], 'amount')
            ->withSum(['transactions as cash_out_total' => fn ($q) => $q->whereNull('cancelled_at')->where('type', 'CASH_OUT')], 'amount')
            ->withSum(['transactions as void_refund_total' => fn ($q) => $q->whereNull('cancelled_at')->where('type', 'VOID_REFUND')], 'amount');
        if (! $canViewAllOutletSessions) {
            $history->where('user_id', $user->id);
        }
        if ($fromUtc) {
            $history->whereRaw('COALESCE(opened_at, created_at) >= ?', [$fromUtc]);
        }
        if ($toUtc) {
            $history->whereRaw('COALESCE(opened_at, created_at) <= ?', [$toUtc]);
        }
        if (! empty($filters['status'])) {
            if ($filters['status'] === 'UNCOUNTED') {
                $history->where(function ($query): void {
                    $query->where('status', '!=', 'CLOSED')->orWhereNull('actual_cash')->orWhereNull('difference');
                });
            } else {
                $history->where('status', 'CLOSED')->whereNotNull('actual_cash')->whereNotNull('difference');
                $operator = match ($filters['status']) {
                    'SHORT' => '<', 'OVER' => '>', default => '='
                };
                $history->where('difference', $operator, 0);
            }
        }
        if (! empty($filters['q'])) {
            $searchTerm = '%'.$filters['q'].'%';
            $history->where(function ($query) use ($searchTerm) {
                $query->where('id', 'like', $searchTerm)
                    ->orWhere('notes', 'like', $searchTerm)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $searchTerm))
                    ->orWhereHas('register', fn ($r) => $r->where('name', 'like', $searchTerm));
            });
        }

        $countsScope = (clone $scope);
        if (! $canViewAllOutletSessions) {
            $countsScope->where('user_id', $user->id);
        }
        if ($fromUtc) {
            $countsScope->whereRaw('COALESCE(opened_at, created_at) >= ?', [$fromUtc]);
        }
        if ($toUtc) {
            $countsScope->whereRaw('COALESCE(opened_at, created_at) <= ?', [$toUtc]);
        }
        $countItems = (clone $countsScope)->select('id', 'status', 'actual_cash', 'difference')->get();
        $statusCounts = [
            'ALL' => $countItems->count(),
            'BALANCED' => $countItems->where('status', 'CLOSED')->whereNotNull('actual_cash')->where('difference', '==', 0)->count(),
            'OVER' => $countItems->where('status', 'CLOSED')->whereNotNull('actual_cash')->where('difference', '>', 0)->count(),
            'SHORT' => $countItems->where('status', 'CLOSED')->whereNotNull('actual_cash')->where('difference', '<', 0)->count(),
            'UNCOUNTED' => $countItems->filter(fn ($s) => $s->status !== 'CLOSED' || is_null($s->actual_cash) || is_null($s->difference))->count(),
        ];

        $shop = $user->shop;
        $sessions = $history->latest('id')->paginate(20)->withQueryString();
        $shiftOrders = $activeSession
            ? Order::where('shop_id', $user->shop_id)
                ->where('payment_status', 'PAID')
                ->where('order_status', '!=', 'CANCELLED')
                ->whereRaw('COALESCE(paid_at, created_at) >= ?', [$activeSession->opened_at ?? $activeSession->created_at])
                ->when($activeSession->closed_at, fn ($query, $closedAt) => $query->whereRaw('COALESCE(paid_at, created_at) <= ?', [$closedAt]))
                ->latest('id')
                ->limit(100)
                ->get(['id', 'customer_name', 'payment_method', 'order_channel', 'fulfillment_type', 'grand_total', 'paid_at', 'created_at'])
            : collect();

        $shiftVoids = ($activeSession && Schema::hasTable('void_transactions'))
            ? VoidTransaction::where('shop_id', $user->shop_id)
                ->where('cash_register_session_id', $activeSession->id)
                ->with(['requester:id,name', 'approver:id,name', 'reason:id,label'])
                ->latest('id')
                ->get()
            : collect();

        $voidSummary = [
            'count' => $shiftVoids->count(),
            'total_void_amount' => round((float) $shiftVoids->sum('total_void_amount'), 2),
            'cash_refund_amount' => round((float) $shiftVoids->sum('cash_refund_amount'), 2),
            'non_cash_refund_amount' => round((float) $shiftVoids->sum('non_cash_refund_amount'), 2),
        ];

        return view('Admin.Register.index', compact(
            'activeSession',
            'openSessions',
            'breakdown',
            'sessions',
            'filters',
            'shop',
            'statusCounts',
            'shiftOrders',
            'shiftVoids',
            'voidSummary',
            'branches',
            'selectedBranchId',
        ));
    }

    public function closeShift(CloseRegisterRequest $request, CloseRegister $closeRegister): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $session = $closeRegister->execute($request->user(), (float) $validated['actual_cash'], $validated['notes'] ?? null, isset($validated['session_id']) ? (int) $validated['session_id'] : null, isset($validated['expected_cash_confirmation']) ? (float) $validated['expected_cash_confirmation'] : null);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'session' => $session, 'difference' => $session->difference]);
        }

        return redirect()->route('admin.register.index')->with('success', 'Shift berhasil ditutup dan hitung kas tersimpan. '.match ($session->reconciliation_status) {
            'SHORT' => 'Kas kurang', 'OVER' => 'Kas lebih', default => 'Kas sesuai'
        }.'.');
    }

    public function recordCashOut(Request $request, CalculateExpectedCash $calculateExpectedCash): JsonResponse|RedirectResponse
    {
        if ($request->has('amount') && is_string($request->amount)) {
            $val = trim($request->amount);
            if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $val)) {
                $val = str_replace('.', '', $val);
                $val = str_replace(',', '.', $val);
            } elseif (preg_match('/^\d+,\d+$/', $val)) {
                $val = str_replace(',', '.', $val);
            }
            $request->merge(['amount' => $val]);
        }

        $validated = $request->validate([
            'type' => ['nullable', 'in:CASH_IN,CASH_OUT'],
            'item' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:100', 'max:999999999.99'],
            'notes' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:50'],
        ], [
            'item.required' => 'Nama item atau sumber/keperluan wajib diisi.',
            'amount.required' => 'Nominal kas wajib diisi.',
            'amount.min' => 'Nominal minimal Rp 100.',
        ]);

        $type = ($validated['type'] ?? 'CASH_OUT') === 'CASH_IN' ? 'CASH_IN' : 'CASH_OUT';
        $isCashIn = $type === 'CASH_IN';
        $user = $request->user();

        return DB::transaction(function () use ($request, $calculateExpectedCash, $validated, $user, $type, $isCashIn): JsonResponse|RedirectResponse {
            $session = CashRegisterSession::whereHas('register', fn ($query) => $query->where('shop_id', $user->shop_id))
                ->where('status', 'OPEN')
                ->where('user_id', $user->id)
                ->latest('id')
                ->lockForUpdate()->first()
                ?? CashRegisterSession::whereHas('register', fn ($query) => $query->where('shop_id', $user->shop_id))
                    ->where('status', 'OPEN')
                    ->latest('id')
                    ->lockForUpdate()->first();

            if (! $session) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tidak ada shift kasir yang sedang aktif. Buka shift kasir terlebih dahulu untuk mencatat mutasi kas.',
                    ], 422);
                }

                return redirect()->back()->with('error', 'Tidak ada shift kasir yang sedang aktif. Buka shift kasir terlebih dahulu.');
            }

            $item = trim($validated['item']);
            $notes = ! empty($validated['notes']) ? trim($validated['notes']) : null;
            $rawCategory = ! empty($validated['category']) ? trim($validated['category']) : '';
            $categoryPrefix = ($rawCategory !== '' && ! in_array($rawCategory, ['Operasional', 'Top Up Modal'], true))
                ? '['.$rawCategory.'] '
                : '';
            $description = $notes ? "{$categoryPrefix}{$item} - {$notes}" : "{$categoryPrefix}{$item}";

            $transactionData = [
                'type' => $type,
                'amount' => (float) $validated['amount'],
                'description' => $description,
            ];

            if (Schema::hasColumn('cash_drawer_transactions', 'user_id')) {
                $transactionData['user_id'] = $user->id;
            }

            if (Schema::hasColumn('cash_drawer_transactions', 'shop_id')) {
                $transactionData['shop_id'] = $user->shop_id;
            }

            $transaction = $session->transactions()->create($transactionData);

            if (class_exists(ActivityLog::class)) {
                ActivityLog::create([
                    'shop_id' => $user->shop_id,
                    'user_id' => $user->id,
                    'action' => $isCashIn ? 'cash_drawer.cash_in' : 'cash_drawer.cash_out',
                    'entity_type' => CashRegisterSession::class,
                    'entity_id' => $session->id,
                    'description' => ($isCashIn ? 'Mencatat kas masuk / top up Rp ' : 'Mencatat kas keluar Rp ')
                        .number_format((float) $validated['amount'], 0, ',', '.')." ({$description})",
                    'ip_address' => $request->ip(),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                ]);
            }

            $breakdown = $calculateExpectedCash->execute($session);
            $successLabel = $isCashIn ? 'Kas masuk / Top Up' : 'Kas keluar';
            $successMessage = $successLabel.' sebesar Rp '.number_format((float) $validated['amount'], 0, ',', '.').' berhasil dicatat!';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMessage,
                    'transaction' => $transaction,
                    'breakdown' => $breakdown,
                ]);
            }

            return redirect()->back()->with('success', $successMessage);
        }, 3);
    }
}
