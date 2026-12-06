<?php

namespace App\Models;

use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistTemplateItem extends Model
{
    protected $fillable = [
        'checklist_template_id',
        'title',
        'instructions',
        'require_photo',
        'action_route',
        'action_label',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'require_photo' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ChecklistSubmission::class);
    }

    /** @return array<string, array{route: string, tab: ?string, label: string}> */
    public static function actionOptions(): array
    {
        return [
            'register' => ['route' => 'admin.register.index', 'tab' => null, 'label' => 'Hitung Uang Kas / Closing'],
            'register_petty' => ['route' => 'admin.register.index', 'tab' => 'petty', 'label' => 'Tab Petty Cash'],
            'register_pendapatan' => ['route' => 'admin.register.index', 'tab' => 'pendapatan', 'label' => 'Tab Pendapatan Harian'],
            'orders' => ['route' => 'admin.orders.index', 'tab' => null, 'label' => 'Pesanan Aktif'],
            'kitchen' => ['route' => 'admin.kitchen.index', 'tab' => null, 'label' => 'Layar Dapur'],
            'inventory' => ['route' => 'admin.inventory.index', 'tab' => null, 'label' => 'Bahan & Stok'],
            'pos' => ['route' => 'admin.pos.index', 'tab' => null, 'label' => 'Kasir / POS'],
        ];
    }

    public function actionUrl(): ?string
    {
        if (! $this->action_route) {
            return null;
        }

        $options = self::actionOptions();
        $option = $options[$this->action_route] ?? null;
        if (! $option) {
            return null;
        }

        $branch = app(BranchContext::class)->branch();
        $routeName = $branch ? 'branch.'.$option['route'] : $option['route'];
        $params = $branch ? ['operatingBranch' => $branch->slug] : [];
        if (! empty($option['tab'])) {
            $params['tab'] = $option['tab'];
        }

        return route($routeName, $params);
    }
}
