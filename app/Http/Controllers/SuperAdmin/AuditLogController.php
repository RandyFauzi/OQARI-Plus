<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SuperAdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $actorId = $request->query('actor_id');
        $action = (string) $request->query('action', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $search = trim((string) $request->query('search', ''));

        $logs = SuperAdminAuditLog::with('actor')
            ->when($actorId, fn ($query) => $query->where('actor_id', (int) $actorId))
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('target_label', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $actors = User::query()
            ->whereIn('id', SuperAdminAuditLog::query()->whereNotNull('actor_id')->distinct()->pluck('actor_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        $actions = SuperAdminAuditLog::query()
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('SuperAdmin.audit-logs.index', compact(
            'logs',
            'actors',
            'actions',
            'actorId',
            'action',
            'dateFrom',
            'dateTo',
            'search',
        ));
    }
}
