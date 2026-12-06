<?php

namespace App\Models;

use App\Services\MediaService;
use App\Traits\BelongsToBranch;
use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistSubmission extends Model
{
    use BelongsToBranch, BelongsToShop;

    protected $fillable = [
        'checklist_run_id',
        'checklist_template_item_id',
        'shop_id',
        'branch_id',
        'submitted_by_user_id',
        'outlet_user_id',
        'evidence_photo_path',
        'notes',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ChecklistRun::class, 'checklist_run_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateItem::class, 'checklist_template_item_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function outletUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'outlet_user_id');
    }

    public function evidenceUrl(): ?string
    {
        return app(MediaService::class)->url($this->evidence_photo_path);
    }
}
