<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistTemplate extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id',
        'target_branch_id',
        'created_by',
        'title',
        'description',
        'frequency',
        'target_roles',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_roles' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ChecklistTemplateItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function targetBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'target_branch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(ChecklistRun::class);
    }

    public function appliesToBranch(?int $branchId): bool
    {
        return $this->target_branch_id === null || (int) $this->target_branch_id === (int) $branchId;
    }

    public function appliesToRole(string $role): bool
    {
        $roles = $this->target_roles ?? [];
        if ($roles === [] || in_array('all', $roles, true)) {
            return true;
        }

        if ($role === 'outlet') {
            return count(array_intersect($roles, config('access.crew_roles', []))) > 0;
        }

        return in_array($role, $roles, true);
    }
}
