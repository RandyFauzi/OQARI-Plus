<?php

namespace App\Models;

use App\Services\BranchContext;
use App\Services\OutletCrewSession;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\SchemaCompatibility;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

#[Hidden(['password', 'remember_token', 'permissions', 'account_version', 'crew_pin_hash', 'outlet_password_pending'])]
class User extends Authenticatable implements OAuthenticatable
{
    public function scopeUnarchived(Builder $query): Builder
    {
        if (in_array('archived_at', app(SchemaCompatibility::class)->columns('users'), true)) {
            $query->whereNull($query->qualifyColumn('archived_at'));
        }

        return $query;
    }

    protected $fillable = ['name', 'email', 'staff_code', 'password', 'shop_id', 'role'];

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'archived_at' => 'datetime',
            'password' => 'hashed',
            'outlet_password_pending' => 'boolean',
            'permissions' => 'array', 'is_active' => 'boolean', 'account_version' => 'integer',
        ];
    }

    public function isAccountActive(): bool
    {
        return $this->archived_at === null && (! array_key_exists('is_active', $this->getAttributes()) || $this->is_active === true);
    }

    public function hasCrewRole(): bool
    {
        return in_array($this->role, config('access.crew_roles'), true);
    }

    public static function usesStaffIdAuth(string $role): bool
    {
        return in_array($role, config('access.crew_roles'), true);
    }

    public function isStaffIdAccount(): bool
    {
        return self::usesStaffIdAuth((string) $this->role);
    }

    public static function generateNextStaffCode(int $shopId): string
    {
        $existingCodes = self::query()
            ->where('shop_id', $shopId)
            ->whereNotNull('staff_code')
            ->pluck('staff_code');

        $maxSeq = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^STF-(\d+)$/i', (string) $code, $matches)) {
                $maxSeq = max($maxSeq, (int) $matches[1]);
            }
        }

        $next = $maxSeq + 1;
        while (self::query()->where('shop_id', $shopId)->where('staff_code', sprintf('STF-%03d', $next))->exists()) {
            $next++;
        }

        return sprintf('STF-%03d', $next);
    }

    public function canUseMainLogin(): bool
    {
        if ($this->role === 'outlet') {
            return ! $this->outlet_password_pending && $this->shop?->branches_enabled
                && $this->shop->branches()->whereKey($this->outlet_branch_id)->where('is_active', true)->exists();
        }

        return in_array($this->role, ['owner', 'warehouse', 'central_kitchen', 'superadmin'], true);
    }

    /** @return list<string> */
    public function outletCrewPermissions(): array
    {
        if (! $this->hasCrewRole() || ! $this->isAccountActive()) {
            return [];
        }

        $role = config('access.branch_defaults.'.$this->role, config('access.defaults.'.$this->role, []));

        return array_values(array_intersect(config('access.outlet_crew_permissions'), $role, $this->permissions ?? $role));
    }

    /** @return list<string> */
    public function effectivePermissions(): array
    {
        if (! $this->isAccountActive() || ! $this->shop_id || $this->role === 'superadmin') {
            return [];
        }
        $catalog = array_keys(config('access.permissions'));
        if ($this->role === 'owner') {
            return $catalog;
        }
        if ($this->role === 'outlet') {
            $terminalPermissions = [
                'access-pos',
                'manage-payments',
                'manage-register',
                'view-orders',
                'manage-orders',
                'void-orders',
                'view-kitchen',
                'update-kitchen-status',
                'view-customers',
                'view-vouchers',
                'receive-stock',
                'manage-inventory',
                'view-inventory-controls',
            ];
            $crew = app(OutletCrewSession::class)->current($this);

            return array_values(array_unique([...$terminalPermissions, ...($crew?->outletCrewPermissions() ?? [])]));
        }
        if ($role = app(BranchContext::class)->roleFor($this)) {
            $allowed = config('access.branch_defaults.'.$role, config('access.defaults.'.$role, []));

            return array_values(array_intersect($allowed, $this->permissions ?? $catalog));
        }
        if ($this->permissions !== null) {
            return array_values(array_intersect($catalog, $this->permissions));
        }
        $defaults = config('access.defaults.'.$this->role, []);

        return in_array('*', $defaults, true) ? array_values(array_diff($catalog, ['manage-users'])) : $defaults;
    }

    public function homeRoute(): string
    {
        if ($this->role === 'outlet') {
            return 'admin.outlet.dashboard';
        }
        if ($this->role === 'central_kitchen') {
            return 'admin.production.index';
        }
        if ($this->role === 'superadmin') {
            return 'superadmin.dashboard';
        }
        if ($this->role === 'owner' && ! $this->shop_id) {
            return 'admin.dashboard';
        }
        if ($this->role === 'owner' && $this->shop?->branches_enabled && $this->shop?->onboarding_status === 'completed') {
            return 'admin.owner.dashboard';
        }
        if ($this->role === 'warehouse' && $this->can('access-warehouse')) {
            return 'admin.warehouse.index';
        }
        if (array_intersect(config('access.dashboard'), $this->effectivePermissions()) !== []) {
            return 'admin.dashboard';
        }
        foreach (['manage-users' => 'admin.users.index', 'access-pos' => 'admin.pos.index', 'view-kitchen' => 'admin.kitchen.index', 'manage-hpp' => 'admin.hpp.index', 'manage-register' => 'admin.register.index', 'view-attendance' => 'admin.attendance.report', 'record-attendance' => 'admin.attendance.index', 'view-own-schedule' => 'admin.my-schedule', 'view-orders' => 'admin.orders.index', 'view-purchases' => 'admin.purchases.index', 'view-production' => 'admin.production.index'] as $ability => $route) {
            if ($this->can($ability)) {
                return $route;
            }
        }

        return 'profile.edit';
    }

    public function branchMemberships(): HasMany
    {
        return $this->hasMany(BranchMembership::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function crewShifts(): HasMany
    {
        return $this->hasMany(CrewShift::class);
    }

    protected $hidden = ['password', 'remember_token', 'supervisor_pin_hash'];

    public function setSupervisorPin(string $pin): void
    {
        $this->supervisor_pin_hash = Hash::make($pin);
        $this->save();
    }

    public function verifySupervisorPin(string $pin): bool
    {
        if (! is_string($this->supervisor_pin_hash) || $this->supervisor_pin_hash === '') {
            return false;
        }

        return Hash::check($pin, $this->supervisor_pin_hash);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
