<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Import\ImportLegacySalesCsv;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OwnerSalesImportController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $owner = $request->user();
        abort_unless($owner && $owner->role === 'owner' && $owner->shop_id, 403);
        $context->clear();

        $branches = Branch::query()
            ->where('shop_id', $owner->shop_id)
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get();

        $recentImports = ActivityLog::withoutGlobalScope('branch')
            ->where('shop_id', $owner->shop_id)
            ->where('action', 'legacy_sales.imported')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('Admin.Owner.import-sales', [
            'branches' => $branches,
            'recentImports' => $recentImports,
            'preview' => null,
            'importToken' => null,
            'autoCreateBranches' => true,
            'fileName' => null,
        ]);
    }

    public function preview(Request $request, BranchContext $context, ImportLegacySalesCsv $importer): View
    {
        $owner = $request->user();
        abort_unless($owner && $owner->role === 'owner' && $owner->shop_id, 403);
        $context->clear();

        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
            'auto_create_branches' => ['nullable', 'boolean'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['csv_file'];
        $autoCreateBranches = (bool) ($validated['auto_create_branches'] ?? false);

        $preview = $importer->parse($file, $owner->shop, $autoCreateBranches);

        $token = (string) Str::uuid();
        $relativePath = "imports/{$owner->shop_id}/{$token}.csv";
        Storage::disk('local')->put($relativePath, (string) file_get_contents($file->getRealPath()));

        $branches = Branch::query()
            ->where('shop_id', $owner->shop_id)
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get();

        $recentImports = ActivityLog::withoutGlobalScope('branch')
            ->where('shop_id', $owner->shop_id)
            ->where('action', 'legacy_sales.imported')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('Admin.Owner.import-sales', [
            'branches' => $branches,
            'recentImports' => $recentImports,
            'preview' => $preview,
            'importToken' => $token,
            'autoCreateBranches' => $autoCreateBranches,
            'fileName' => $file->getClientOriginalName(),
        ]);
    }

    public function store(Request $request, BranchContext $context, ImportLegacySalesCsv $importer): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner && $owner->role === 'owner' && $owner->shop_id, 403);
        $context->clear();

        $validated = $request->validate([
            'import_token' => ['nullable', 'uuid', 'required_without:csv_file'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:20480', 'required_without:import_token'],
            'auto_create_branches' => ['nullable', 'boolean'],
        ]);

        $autoCreateBranches = (bool) ($validated['auto_create_branches'] ?? false);
        $tempPathToDelete = null;

        if (! empty($validated['import_token'])) {
            $relativePath = "imports/{$owner->shop_id}/{$validated['import_token']}.csv";
            abort_unless(Storage::disk('local')->exists($relativePath), 404);
            $fullPath = Storage::disk('local')->path($relativePath);
            $file = new UploadedFile($fullPath, 'legacy-sales.csv', 'text/csv', null, true);
            $tempPathToDelete = $relativePath;
        } else {
            /** @var UploadedFile $file */
            $file = $validated['csv_file'];
        }

        try {
            $result = $importer->execute($owner, $file, $autoCreateBranches);
        } finally {
            if ($tempPathToDelete !== null) {
                Storage::disk('local')->delete($tempPathToDelete);
            }
        }

        return redirect()
            ->route('admin.owner.import.index')
            ->with('import_result', $result)
            ->with('success', sprintf(
                'Import berhasil: %d transaksi sales & %d void masuk ke database (%d duplikat dilewati).',
                $result['imported_sales'],
                $result['imported_void'],
                $result['skipped_duplicates']
            ));
    }
}
