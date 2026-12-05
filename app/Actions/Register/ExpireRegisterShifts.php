<?php

namespace App\Actions\Register;

use App\Models\ActivityLog;
use App\Models\CashRegisterSession;
use App\Services\SchemaCompatibility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ExpireRegisterShifts
{
    public function __construct(private CalculateExpectedCash $calculateExpectedCash, private SchemaCompatibility $schema) {}

    public function cutoff(): CarbonImmutable
    {
        $time = CarbonImmutable::now(config('register.closing_timezone', 'Asia/Makassar'));
        $today = $time->setTime(23, 59);

        return ($time->lessThan($today) ? $today->subDay() : $today)->setTimezone(config('app.timezone'));
    }

    public function execute(?int $shopId = null): int
    {
        $cutoff = $this->cutoff();
        $eligible = CashRegisterSession::query()->where('status', 'OPEN')
            ->whereRaw('COALESCE(opened_at, created_at) < ?', [$cutoff])
            ->whereHas('register', fn (Builder $register) => $register
                ->when($shopId !== null, fn (Builder $query) => $query->where('shop_id', $shopId)));

        $closed = 0;
        (clone $eligible)->select('id')->chunkById(100, function ($sessions) use ($eligible, $cutoff, &$closed): void {
            foreach ($sessions as $candidate) {
                $closed += (int) DB::transaction(function () use ($eligible, $candidate, $cutoff): bool {
                    $session = (clone $eligible)->with('register')->lockForUpdate()->find($candidate->id);
                    if (! $session) {
                        return false;
                    }

                    $breakdown = $this->calculateExpectedCash->execute($session, true);
                    $session->update([
                        'status' => 'CLOSED',
                        'closed_at' => now(),
                        'expected_cash' => $breakdown['expected_cash'],
                        'actual_cash' => null,
                        'difference' => null,
                    ]);

                    $log = new ActivityLog([
                        'shop_id' => $session->register->shop_id,
                        'action' => 'register.auto_closed',
                        'entity_type' => CashRegisterSession::class,
                        'entity_id' => $session->id,
                        'description' => 'Shift #'.$session->id.' ditutup otomatis. Kas fisik belum dihitung.',
                        'new_values' => $breakdown + ['cutoff' => $cutoff->toIso8601String(), 'reconciliation_status' => 'UNCOUNTED'],
                    ]);
                    if ($this->schema->hasColumn('activity_logs', 'branch_id')) {
                        $log->forceFill(['branch_id' => $session->register->branch_id]);
                    }
                    $log->save();

                    return true;
                }, 3);
            }
        });

        return $closed;
    }
}
