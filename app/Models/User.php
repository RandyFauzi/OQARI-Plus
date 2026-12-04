<?php

namespace App\Models;

use App\Services\BranchContext;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\SchemaCompatibility;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

#[Hidden(['password', 'remember_token', 'permissions', 'account_version'])]
class User extends Authenticatable implements OAuthenticatable
{
    public function scopeUnarchived(Builder $query): Builder
    {
        if (in_array('archived_at', app(SchemaCompatibility::class)->columns('users'), true)) {
            $query->whereNull($query->qualifyColumn('archived_at'));
        }

        return $query;
    }

    protected $fillable = ['name', 'email', 'password', 'shop_id', 'role'];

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
            'permissions' => 'array', 'is_active' => 'boolean', 'account_version' => 'integer',
        ];
    }

    public function isAccountActive(): bool
    {
        return $this->archived_at === null && (! array_key_exists('is_active', $this->getAttributes()) || $this->is_active === true);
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
        if ($this->role === 'superadmin') {
            return 'superadmin.dashboard';
        }
        if ($this->role === 'owner' && ! $this->shop_id) {
            return 'admin.dashboard';
        }
        if ($this->role === 'warehouse' && $this->can('access-warehouse')) {
            return 'admin.warehouse.index';
        }
        if (array_intersect(config('access.dashboard'), $this->effectivePermissions()) !== []) {
            return 'admin.dashboard';
        }
        foreach (['manage-users' => 'admin.users.index', 'access-pos' => 'admin.pos.index', 'view-kitchen' => 'admin.kitchen.index', 'manage-hpp' => 'admin.hpp.index', 'manage-register' => 'admin.register.index', 'view-attendance' => 'admin.attendance.report', 'record-attendance' => 'admin.attendance.index', 'view-own-schedule' => 'admin.my-schedule', 'view-orders' => 'admin.orders.index', 'view-purchases' => 'admin.purchases.index', 'view-production' => 'admin.production.index', 'view-inventory-controls' => 'admin.controls.index'] as $ability => $route) {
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

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
