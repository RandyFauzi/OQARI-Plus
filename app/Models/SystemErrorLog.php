<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class SystemErrorLog extends Model
{
    use MassPrunable;

    protected $fillable = [
        'fingerprint',
        'exception_class',
        'message',
        'file',
        'line',
        'app_frame',
        'url',
        'method',
        'route_name',
        'shop_id',
        'shop_name',
        'branch_id',
        'user_id',
        'user_role',
        'ip_address',
        'request_payload',
        'trace_excerpt',
        'occurrences',
        'last_emailed_at',
        'last_seen_at',
        'resolved_at',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'occurrences' => 'integer',
        'line' => 'integer',
        'last_emailed_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function prunable(): Builder
    {
        $days = max(1, (int) config('error_alert.prune_days', 30));

        return static::where('last_seen_at', '<=', now()->subDays($days));
    }
}
