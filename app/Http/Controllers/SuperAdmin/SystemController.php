<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformAnnouncement;
use App\Models\SuperAdminAuditLog;
use App\Models\SystemErrorLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function index(): View
    {
        $announcements = Schema::hasTable('platform_announcements')
            ? PlatformAnnouncement::with('creator:id,name')->latest()->get()
            : collect();

        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->orderByDesc('failed_at')->paginate(20)->withQueryString()
            : new LengthAwarePaginator([], 0, 20);

        $pendingJobsCount = Schema::hasTable('jobs')
            ? DB::table('jobs')->count()
            : 0;

        $errorLogs = Schema::hasTable('system_error_logs')
            ? SystemErrorLog::orderByRaw('resolved_at IS NOT NULL')->orderByDesc('last_seen_at')->paginate(15, ['*'], 'errors_page')->withQueryString()
            : new LengthAwarePaginator([], 0, 15);

        return view('SuperAdmin.system.index', compact('announcements', 'failedJobs', 'pendingJobsCount', 'errorLogs'));
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1000'],
            'type' => ['required', Rule::in(['info', 'warning', 'success'])],
        ]);

        $announcement = PlatformAnnouncement::create([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'type' => $validated['type'],
            'is_active' => true,
            'created_by' => $request->user()?->id,
        ]);

        SuperAdminAuditLog::record(
            action: 'announcement.created',
            targetType: 'PlatformAnnouncement',
            targetId: $announcement->id,
            targetLabel: $announcement->title,
            meta: ['type' => $announcement->type],
        );

        return back()->with('success', 'Pengumuman platform berhasil dipublikasikan.');
    }

    public function toggleAnnouncement(PlatformAnnouncement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        SuperAdminAuditLog::record(
            action: 'announcement.toggled',
            targetType: 'PlatformAnnouncement',
            targetId: $announcement->id,
            targetLabel: $announcement->title,
            meta: ['is_active' => $announcement->is_active],
        );

        return back()->with('success', $announcement->is_active ? 'Pengumuman diaktifkan.' : 'Pengumuman dinonaktifkan.');
    }

    public function destroyAnnouncement(PlatformAnnouncement $announcement): RedirectResponse
    {
        $title = $announcement->title;
        $id = $announcement->id;
        $announcement->delete();

        SuperAdminAuditLog::record(
            action: 'announcement.deleted',
            targetType: 'PlatformAnnouncement',
            targetId: $id,
            targetLabel: $title,
        );

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }

    public function retryFailedJob(string $uuid): RedirectResponse
    {
        if (! Schema::hasTable('failed_jobs') || ! DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            return back()->with('error', 'Failed job tidak ditemukan.');
        }

        Artisan::call('queue:retry', ['id' => [$uuid]]);

        SuperAdminAuditLog::record(
            action: 'failed_job.retried',
            targetType: 'FailedJob',
            targetId: null,
            targetLabel: $uuid,
        );

        return back()->with('success', 'Job dimasukkan kembali ke antrean.');
    }

    public function deleteFailedJob(string $uuid): RedirectResponse
    {
        if (! Schema::hasTable('failed_jobs')) {
            return back()->with('error', 'Tabel failed_jobs tidak tersedia.');
        }

        $deleted = DB::table('failed_jobs')->where('uuid', $uuid)->delete();
        if ($deleted === 0) {
            return back()->with('error', 'Failed job tidak ditemukan.');
        }

        SuperAdminAuditLog::record(
            action: 'failed_job.deleted',
            targetType: 'FailedJob',
            targetId: null,
            targetLabel: $uuid,
        );

        return back()->with('success', 'Failed job berhasil dihapus.');
    }

    public function resolveErrorLog(SystemErrorLog $errorLog): RedirectResponse
    {
        $errorLog->update([
            'resolved_at' => $errorLog->resolved_at ? null : now(),
        ]);

        SuperAdminAuditLog::record(
            action: $errorLog->resolved_at ? 'error_log.resolved' : 'error_log.reopened',
            targetType: 'SystemErrorLog',
            targetId: $errorLog->id,
            targetLabel: class_basename($errorLog->exception_class).' @ '.($errorLog->app_frame ?: $errorLog->file.':'.$errorLog->line),
        );

        return back()->with('success', $errorLog->resolved_at ? 'Error ditandai selesai.' : 'Error dibuka kembali.');
    }
}
