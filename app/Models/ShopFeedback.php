<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopFeedback extends Model
{
    use BelongsToShop, HasFactory;

    public const STATUS_UNREAD = 'unread';

    public const STATUS_READ = 'read';

    protected $table = 'shop_feedback';

    protected $fillable = [
        'shop_id',
        'branch_id',
        'sender_name',
        'sender_phone',
        'message',
        'status',
        'read_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isUnread(): bool
    {
        return $this->status === self::STATUS_UNREAD;
    }
}
