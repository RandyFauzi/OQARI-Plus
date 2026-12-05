<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OutletCrewSession
{
    private const SESSION_KEY = 'outlet_crew_session_id';

    public function __construct(private Request $request) {}

    public function current(User $outlet): ?User
    {
        if ($outlet->role !== 'outlet' || ! $this->request->hasSession()) {
            return null;
        }

        $id = $this->request->session()->get(self::SESSION_KEY);
        if (! $id) {
            return null;
        }

        $attribute = self::SESSION_KEY.'.'.$outlet->id.'.'.$id;
        if (! $this->request->attributes->has($attribute)) {
            $session = $this->query($outlet, $id)->whereNull('ended_at')->where('expires_at', '>', now())->first();
            $crew = $session ? User::where('shop_id', $outlet->shop_id)->find($session->crew_user_id) : null;
            $this->request->attributes->set($attribute, $crew?->hasCrewRole() && $crew->isAccountActive()
                && (int) $crew->account_version === (int) $session->account_version ? $crew : null);
            if ($session) {
                $this->request->attributes->set($attribute.'.expires_at', CarbonImmutable::parse($session->expires_at)->timestamp);
            }
        }

        return $this->request->attributes->get($attribute);
    }

    public function start(User $outlet, User $crew): void
    {
        $this->end($outlet);
        $now = now();
        $id = DB::table('outlet_crew_sessions')->insertGetId([
            'outlet_user_id' => $outlet->id,
            'crew_user_id' => $crew->id,
            'branch_id' => $outlet->outlet_branch_id,
            'account_version' => (int) $crew->account_version,
            'started_at' => $now,
            'expires_at' => $now->copy()->addHours(8),
        ]);
        $this->request->session()->put(self::SESSION_KEY, $id);
        $this->request->session()->regenerate();
    }

    public function end(User $outlet): void
    {
        if ($id = $this->request->session()->pull(self::SESSION_KEY)) {
            $this->query($outlet, $id)->whereNull('ended_at')->update(['ended_at' => now()]);
        }
    }

    public function offlineTicket(User $outlet, ?int $shiftId): ?string
    {
        $crew = $shiftId && $outlet->can('manage-payments') ? $this->current($outlet) : null;

        return $crew ? Crypt::encryptString(json_encode([
            $outlet->id, $outlet->outlet_branch_id, $shiftId, $crew->id,
            $this->expiresAt($outlet), now()->addDays(7)->timestamp,
        ], JSON_THROW_ON_ERROR)) : null;
    }

    public function expiresAt(User $outlet): ?int
    {
        if (! $this->current($outlet)) {
            return null;
        }

        $id = $this->request->session()->get(self::SESSION_KEY);

        return $this->request->attributes->get(self::SESSION_KEY.'.'.$outlet->id.'.'.$id.'.expires_at');
    }

    public function paymentOperator(User $outlet, array $data): ?int
    {
        if ($outlet->role !== 'outlet') {
            return null;
        }
        if (empty($data['is_offline_sync'])) {
            return $this->current($outlet)?->id ?? throw ValidationException::withMessages(['operator' => 'Masuk sebagai Crew kasir terlebih dahulu.']);
        }

        try {
            $ticket = json_decode(Crypt::decryptString($data['operator_ticket'] ?? ''), true);
        } catch (DecryptException) {
            $ticket = null;
        }

        if (! is_array($ticket) || count($ticket) !== 6 || $ticket[0] !== $outlet->id
            || (int) $ticket[1] !== (int) $outlet->outlet_branch_id || $ticket[2] !== (int) ($data['register_session_id'] ?? 0)
            || empty($data['offline_created_at']) || CarbonImmutable::parse($data['offline_created_at'])->timestamp >= $ticket[4]
            || $ticket[5] <= now()->timestamp) {
            throw ValidationException::withMessages(['operator_ticket' => 'Sesi Crew untuk pesanan offline ini tidak valid.']);
        }

        return User::where('shop_id', $outlet->shop_id)->whereKey($ticket[3])->value('id');
    }

    private function query(User $outlet, int $id): Builder
    {
        return DB::table('outlet_crew_sessions')->where('id', $id)
            ->where('outlet_user_id', $outlet->id)->where('branch_id', $outlet->outlet_branch_id);
    }
}
