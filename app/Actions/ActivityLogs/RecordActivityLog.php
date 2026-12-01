<?php

namespace App\Actions\ActivityLogs;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class RecordActivityLog
{
    /**
     * Record an audit log entry for an authenticated shop action.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function execute(
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
    ): void {
        $user = $actor ?? Auth::user();
        if (! class_exists(ActivityLog::class) || ! $user instanceof User || ! $user->shop_id) {
            return;
        }

        ActivityLog::create([
            'shop_id' => $user->shop_id,
            'user_id' => $user->id,
            'action' => $action,
            'description' => $description,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
        ]);
    }
}
