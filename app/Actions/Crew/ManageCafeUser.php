<?php

namespace App\Actions\Crew;

use App\Actions\Branch\ManageBranches;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\CashRegisterSession;
use App\Models\Shop;
use App\Models\User;
use App\Policies\CafeUserPolicy;
use App\Services\BranchContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ManageCafeUser
{
    public function __construct(private CafeUserPolicy $policy) {}

    /** @param array<string, mixed> $data */
    public function execute(User $actor, array $data, ?int $targetId = null): User
    {
        return DB::transaction(function () use ($actor, $data, $targetId): User {
            Shop::whereKey($actor->shop_id)->lockForUpdate()->firstOrFail();
            $actor = User::where('shop_id', $actor->shop_id)->whereKey($actor->id)->firstOrFail();
            abort_unless($actor->isAccountActive() && $actor->can('manage-users'), 403);
            $target = $targetId ? User::where('shop_id', $actor->shop_id)->unarchived()->where('role', '!=', 'superadmin')->whereKey($targetId)->lockForUpdate()->firstOrFail() : new User(['shop_id' => $actor->shop_id]);
            if ($targetId) {
                abort_unless($this->policy->update($actor, $target), 403);
            }
            $role = $data['role'] ?? $target->role;
            $allowedRoles = $actor->role === 'owner' ? array_keys(config('access.roles')) : ['cashier', 'barista', 'kitchen', 'crew'];
            abort_unless(in_array($role, $allowedRoles, true), 403);
            $permissions = array_key_exists('permissions', $data) ? $data['permissions'] : ($role === $target->role ? $target->permissions : null);
            $candidate = new User(['role' => $role, 'shop_id' => $actor->shop_id]);
            $candidate->permissions = $permissions;
            $effective = $candidate->effectivePermissions();
            if ($actor->role !== 'owner' && (array_diff($effective, $actor->effectivePermissions()) !== [] || in_array('manage-users', $effective, true))) {
                throw ValidationException::withMessages(['permissions' => 'Anda tidak dapat membagikan hak akses di luar kewenangan sendiri atau mendelegasikan pengelolaan user.']);
            }
            if (in_array('manage-users', $effective, true) && ! in_array($role, ['admin', 'manager'], true)) {
                throw ValidationException::withMessages(['permissions' => 'Pengelolaan user hanya dapat didelegasikan kepada Admin Cafe atau Manager.']);
            }
            foreach (config('access.dependencies') as $ability => $dependencies) {
                if (in_array($ability, $effective, true) && array_diff($dependencies, $effective) !== []) {
                    throw ValidationException::withMessages(['permissions' => 'Izin '.config('access.permissions.'.$ability.'.label').' membutuhkan: '.implode(', ', array_map(fn (string $key): string => config('access.permissions.'.$key.'.label'), $dependencies)).'.']);
                }
            }
            $before = $targetId ? $target->only(['name', 'email', 'staff_code', 'role', 'is_active', 'permissions']) : null;
            $isStaffIdRole = User::usesStaffIdAuth($role);
            $incomingEmail = array_key_exists('email', $data) ? $data['email'] : $target->email;
            if ($isStaffIdRole && trim((string) $incomingEmail) === '') {
                $incomingEmail = null;
            }
            $staffCode = array_key_exists('staff_code', $data) ? $data['staff_code'] : $target->staff_code;
            $staffCode = $staffCode !== null && trim((string) $staffCode) !== '' ? strtoupper(trim((string) $staffCode)) : null;
            if ($isStaffIdRole && $staffCode === null && (! $targetId || $role !== $target->role || array_key_exists('staff_code', $data))) {
                $staffCode = User::generateNextStaffCode((int) $actor->shop_id);
            }

            $target->fill([
                'name' => $data['name'] ?? $target->name,
                'email' => $incomingEmail,
                'staff_code' => $staffCode,
                'role' => $role,
            ]);
            $target->permissions = $permissions;
            $target->is_active = $data['is_active'] ?? ($targetId ? $target->is_active : true);
            if (! empty($data['password'])) {
                $target->password = $data['password'];
            }
            if (! empty($data['crew_pin'])) {
                $target->crew_pin_hash = Hash::make((string) $data['crew_pin']);
            }
            $accessChanged = $target->isDirty(['email', 'staff_code', 'role', 'permissions', 'is_active', 'password', 'crew_pin_hash']);
            if ($targetId && $accessChanged && CashRegisterSession::where('user_id', $target->id)->where('status', 'OPEN')->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Tutup shift kasir user ini sebelum mengubah akses, password, atau menonaktifkannya.']);
            }
            if ($targetId && $accessChanged && Attendance::withoutGlobalScope('branch')->where('shop_id', $actor->shop_id)->where('user_id', $target->id)->whereNull('checked_out_at')->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Selesaikan absensi staf sebelum mengubah akses, password, atau menonaktifkannya.']);
            }
            if ($targetId && $accessChanged) {
                $target->account_version++;
                $target->remember_token = null;
            }
            if ($target->isDirty('email')) {
                $target->email_verified_at = null;
            }
            $target->save();
            if (($branch = app(BranchContext::class)->branch()) && $target->isAccountActive() && (! $targetId || array_key_exists('role', $data))) {
                app(ManageBranches::class)->assign($branch, $target, $role);
            } elseif ($actor->role === 'owner' && $actor->shop?->branches_enabled && array_key_exists('branch_ids', $data)) {
                $branchIds = collect($data['branch_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
                $validBranches = $actor->shop->branches()->whereIn('id', $branchIds)->get();
                $target->branchMemberships()->whereNotIn('branch_id', $validBranches->pluck('id')->all())->delete();
                foreach ($validBranches as $assignBranch) {
                    app(ManageBranches::class)->assign($assignBranch, $target, $role);
                }
            }
            ActivityLog::create(['shop_id' => $actor->shop_id, 'user_id' => $actor->id, 'action' => $targetId ? 'user.access_updated' : 'user.created',
                'ip_address' => request()->ip(), 'user_agent' => mb_substr((string) request()->userAgent(), 0, 255), 'entity_type' => User::class, 'entity_id' => $target->id, 'description' => $targetId ? 'Memperbarui akun dan hak akses user' : 'Membuat akun cafe',
                'old_values' => $before, 'new_values' => $target->only(['name', 'email', 'staff_code', 'role', 'is_active', 'permissions'])]);

            return $target;
        }, 3);
    }
}
