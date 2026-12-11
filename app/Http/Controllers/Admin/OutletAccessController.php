<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Branch\IssueInitialOutletPassword;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\OutletCrewSession;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OutletAccessController extends Controller
{
    public function settings(Request $request): View
    {
        $shop = $this->ownedShop($request);
        $branches = $shop->branches()->where('is_active', true)->orderBy('name')->get();
        $accounts = $shop->users()->where('role', 'outlet')->get()->keyBy('outlet_branch_id');
        $crew = $this->crew($shop)->orderBy('name')->get();

        return view('Admin.Branches.access', compact('shop', 'branches', 'accounts', 'crew'));
    }

    public function saveAccount(Request $request, int $branch): RedirectResponse
    {
        $shop = $this->ownedShop($request);
        $branch = $shop->branches()->where('is_active', true)->findOrFail($branch)->id;
        $accountId = $shop->users()->where('outlet_branch_id', $branch)->value('id');
        $email = Rule::unique('users', 'email');
        if ($accountId) {
            $email->ignore($accountId);
        }
        $data = $request->validateWithBag('outlet'.$branch, [
            'email' => ['required', 'email', 'max:255', $email],
            'password' => [$accountId ? 'nullable' : 'required', 'string', 'max:72', Password::min(12), 'confirmed'],
        ]);

        DB::transaction(function () use ($shop, $branch, $data): void {
            $outlet = $shop->branches()->where('is_active', true)->lockForUpdate()->findOrFail($branch);
            $account = $shop->users()->where('outlet_branch_id', $branch)->lockForUpdate()->first()
                ?? new User(['shop_id' => $shop->id, 'role' => 'outlet']);
            $account->forceFill([
                'name' => $outlet->name,
                'email' => $data['email'],
                'outlet_branch_id' => $branch,
            ]);
            if (! empty($data['password'])) {
                $account->password = $data['password'];
                if ($account->outlet_password_pending) {
                    $account->outlet_password_pending = false;
                }
            }
            if ($account->isDirty(['email', 'password'])) {
                $account->account_version = (int) $account->account_version + 1;
                $account->remember_token = null;
            }
            $account->save();
        });

        return back()->with('success', 'Akun outlet disimpan.');
    }

    public function issueInitialPassword(Request $request, int $branch, IssueInitialOutletPassword $issue): Response
    {
        $credentials = $issue->execute($this->ownedShop($request), $branch);

        return response()->view('Admin.Branches.initial-outlet-password', $credentials)
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Frame-Options', 'DENY');
    }

    public function savePin(Request $request): RedirectResponse
    {
        $shop = $this->ownedShop($request);
        $data = $request->validateWithBag('crewPin', [
            'crew_id' => ['required', 'integer'],
            'password' => ['required', 'string', 'regex:/^\d{6}$/D', 'confirmed'],
        ]);

        $hash = Hash::make($data['password']);
        $crew = DB::transaction(function () use ($shop, $data, $hash): User {
            $crew = $this->crew($shop)->lockForUpdate()->findOrFail($data['crew_id']);
            $crew->forceFill([
                'crew_pin_hash' => $hash,
                'account_version' => (int) $crew->account_version + 1,
            ])->save();
            DB::table('outlet_crew_sessions')->where('crew_user_id', $crew->id)->whereNull('ended_at')->update(['ended_at' => now()]);

            return $crew;
        });

        return back()->with('success', 'PIN disimpan untuk '.$crew->name.'.');
    }

    public function enable(Request $request): RedirectResponse
    {
        $shop = $this->ownedShop($request);
        $branches = $shop->branches()->where('is_active', true)->pluck('id');
        $ready = $shop->users()->where('role', 'outlet')->unarchived()->where('is_active', true)
            ->where('outlet_password_pending', false)
            ->whereIn('outlet_branch_id', $branches)->count() === $branches->count();
        $hasCashier = $this->crew($shop)->whereNotNull('crew_pin_hash')->get()
            ->contains(fn (User $user): bool => in_array('manage-payments', $user->outletCrewPermissions(), true));

        if ($branches->isEmpty() || ! $ready || ! $hasCashier) {
            throw ValidationException::withMessages(['activation' => 'Siapkan akun setiap outlet aktif dan PIN untuk minimal satu Crew yang bisa menerima pembayaran.']);
        }

        $shop->forceFill(['outlet_login_enabled' => true])->save();

        return back()->with('success', 'Login Outlet dan Crew aktif untuk bisnis ini.');
    }

    public function dashboard(Request $request, BranchContext $context, OutletCrewSession $sessions): View
    {
        $outlet = $this->outlet($request);
        $crewList = $this->crew($outlet->shop)
            ->whereNotNull('crew_pin_hash')
            ->orderBy('name')
            ->get(['id', 'name', 'staff_code', 'role']);

        return view('Admin.Branches.outlet-dashboard', [
            'branch' => $context->branch(),
            'crew' => $sessions->current($outlet),
            'crewList' => $crewList,
        ]);
    }

    public function loginCrew(Request $request, OutletCrewSession $sessions): RedirectResponse
    {
        $outlet = $this->outlet($request);
        $data = $request->validate([
            'crew_id' => ['nullable', 'required_without:staff_code', 'integer', 'min:1'],
            'staff_code' => ['nullable', 'required_without:crew_id', 'string', 'max:32'],
            'password' => ['required', 'string', 'regex:/^\d{6}$/D'],
        ]);
        $identifier = ! empty($data['staff_code'])
            ? 'code:'.strtoupper(trim((string) $data['staff_code']))
            : 'id:'.(int) $data['crew_id'];
        $key = 'crew-pin:'.$outlet->shop_id.':'.$identifier;
        $terminalKey = 'crew-terminal:'.$outlet->id;
        $crew = RateLimiter::attempt($terminalKey, 30, function () use ($outlet, $data, $key): ?User {
            if (RateLimiter::tooManyAttempts($key, 5)) {
                return null;
            }

            $query = $this->crew($outlet->shop)->whereNotNull('crew_pin_hash');
            $crew = ! empty($data['staff_code'])
                ? $query->whereRaw('UPPER(staff_code) = ?', [strtoupper(trim((string) $data['staff_code']))])->first()
                : $query->find((int) $data['crew_id']);
            if (! $crew || ! Hash::check($data['password'], $crew->crew_pin_hash)) {
                RateLimiter::hit($key, 300);

                return null;
            }

            RateLimiter::clear($key);

            return $crew;
        }, 60);

        if (! $crew instanceof User) {
            throw ValidationException::withMessages(['staff_code' => 'ID Staff atau PIN tidak valid, atau percobaan masuk terlalu banyak.']);
        }

        $sessions->start($outlet, $crew);

        return redirect()->route('admin.outlet.dashboard');
    }

    public function logoutCrew(Request $request, OutletCrewSession $sessions): RedirectResponse
    {
        $sessions->end($this->outlet($request));
        $request->session()->regenerate();

        return redirect()->route('admin.outlet.dashboard');
    }

    private function ownedShop(Request $request): Shop
    {
        $user = $request->user();
        abort_unless($user->role === 'owner' && $user->shop?->branches_enabled && ! $user->shop->isSuspended(), 403);

        return $user->shop;
    }

    private function outlet(Request $request): User
    {
        abort_unless($request->user()->role === 'outlet', 403);

        return $request->user();
    }

    private function crew(Shop $shop): HasMany
    {
        return $shop->users()->unarchived()->where('is_active', true)->whereIn('role', config('access.crew_roles'));
    }
}
