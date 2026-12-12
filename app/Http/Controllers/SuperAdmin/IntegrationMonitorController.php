<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\McpConnection;
use App\Models\SuperAdminAuditLog;
use App\Models\WhatsappConnection;
use App\Models\WhatsappMessageLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class IntegrationMonitorController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'whatsapp');
        if (! in_array($tab, ['whatsapp', 'wa_logs', 'mcp'], true)) {
            $tab = 'whatsapp';
        }

        $statusFilter = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $hasWaConn = Schema::hasTable('whatsapp_connections');
        $hasWaLogs = Schema::hasTable('whatsapp_message_logs');
        $hasMcp = Schema::hasTable('mcp_connections');

        $counts = [
            'whatsapp' => $hasWaConn ? WhatsappConnection::withoutGlobalScope('shop')->count() : 0,
            'whatsapp_disconnected' => $hasWaConn ? WhatsappConnection::withoutGlobalScope('shop')->where('status', '!=', 'connected')->count() : 0,
            'wa_logs' => $hasWaLogs ? WhatsappMessageLog::withoutGlobalScope('shop')->where('status', 'failed')->count() : 0,
            'mcp' => $hasMcp ? McpConnection::query()->whereNull('revoked_at')->count() : 0,
        ];

        $emptyPaginator = new LengthAwarePaginator([], 0, 20);

        $whatsappConnections = $emptyPaginator;
        $whatsappLogs = $emptyPaginator;
        $mcpConnections = $emptyPaginator;

        if ($tab === 'whatsapp' && $hasWaConn) {
            $whatsappConnections = WhatsappConnection::withoutGlobalScope('shop')
                ->with('shop:id,name,slug')
                ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('phone_number', 'like', "%{$search}%")
                            ->orWhere('tenant_id', 'like', "%{$search}%")
                            ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', "%{$search}%"));
                    });
                })
                ->latest('updated_at')
                ->paginate(20)
                ->withQueryString();
        } elseif ($tab === 'wa_logs' && $hasWaLogs) {
            $whatsappLogs = WhatsappMessageLog::withoutGlobalScope('shop')
                ->with('shop:id,name,slug')
                ->when($statusFilter === 'failed' || $statusFilter === '', fn ($q) => $q->where('status', 'failed'))
                ->when($statusFilter === 'all', fn ($q) => $q)
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('phone', 'like', "%{$search}%")
                            ->orWhere('error', 'like', "%{$search}%")
                            ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', "%{$search}%"));
                    });
                })
                ->latest()
                ->paginate(20)
                ->withQueryString();
        } elseif ($tab === 'mcp' && $hasMcp) {
            $mcpConnections = McpConnection::query()
                ->with(['shop:id,name,slug', 'user:id,name,email'])
                ->when($statusFilter === 'active', fn ($q) => $q->whereNull('revoked_at'))
                ->when($statusFilter === 'revoked', fn ($q) => $q->whereNotNull('revoked_at'))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                    });
                })
                ->latest()
                ->paginate(20)
                ->withQueryString();
        }

        return view('SuperAdmin.integrations.index', compact(
            'tab',
            'statusFilter',
            'search',
            'counts',
            'whatsappConnections',
            'whatsappLogs',
            'mcpConnections',
        ));
    }

    public function revokeMcp(McpConnection $connection): RedirectResponse
    {
        if ($connection->revoked_at === null) {
            $connection->update(['revoked_at' => now()]);

            SuperAdminAuditLog::record(
                action: 'mcp_connection.revoked',
                targetType: 'McpConnection',
                targetId: null,
                targetLabel: "{$connection->name} (".($connection->shop?->name ?? 'Shop #'.$connection->shop_id).')',
                meta: ['connection_id' => $connection->id, 'shop_id' => $connection->shop_id],
            );
        }

        return back()->with('success', 'Koneksi MCP berhasil dicabut.');
    }
}
