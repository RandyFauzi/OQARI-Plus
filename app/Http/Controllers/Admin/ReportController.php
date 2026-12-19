<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityLogs\RecordActivityLog;
use App\Actions\BuildFinancialReport;
use App\Actions\RenderAdminPage;
use App\Http\Controllers\Controller;
use App\Models\FinancialJournal;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, BuildFinancialReport $report, RenderAdminPage $renderPage): View|StreamedResponse
    {
        $this->authorize('view-reports');
        abort_unless($request->user()->shop_id, 403);
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'period' => ['nullable', 'in:daily,weekly,monthly,all'],
            'channel' => ['nullable', 'in:all,DINE_IN,TAKEAWAY,DELIVERY,GOJEK,SHOPEE,GRAB,WEB'],
            'payment_method' => ['nullable', 'in:all,CASH,QRIS,TRANSFER,OTHER'],
            'branch_id' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:csv,xls,xlsx'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'cash_out_page' => ['sometimes', 'integer', 'min:1'],
            'journal_page' => ['sometimes', 'integer', 'min:1'],
            'type' => ['nullable', 'in:orders,cash_out,journals'],
        ]);

        if ($request->user()->role === 'owner' && ! $request->has('branch_id') && ! $request->route()?->named('branch.*')) {
            $filters['branch_id'] = 'all';
        }

        $format = $filters['format'] ?? null;
        if (in_array($format, ['csv', 'xls', 'xlsx'], true)) {
            $exportType = $filters['type'] ?? 'orders';

            if ($exportType === 'cash_out') {
                $headers = ['ID', 'Waktu', 'Outlet / Cabang', 'Jenis', 'Keperluan / Keterangan', 'Dicatat Oleh', 'Sesi Shift', 'Nominal'];
                $dataRows = $report->cashOutRows($request->user(), $filters);
                $baseName = 'laporan-kas-masuk-keluar';
                $sheetTitle = 'Laporan Uang Masuk & Keluar Kasir';
            } elseif ($exportType === 'journals') {
                $headers = ['ID', 'Tanggal', 'Outlet / Pusat', 'Jenis', 'Kategori', 'Keterangan', 'Metode', 'Nominal', 'Dicatat Oleh'];
                $dataRows = $report->journalRows($request->user(), $filters);
                $baseName = 'jurnal-manual';
                $sheetTitle = 'Jurnal Manual Keuangan';
            } else {
                $headers = ['ID', 'Waktu', 'Pelanggan', 'Sumber / Jenis', 'Pembayaran', 'Penjualan Bersih', 'HPP Tersimpan', 'Laba Kotor', 'Total Tagihan'];
                $dataRows = $report->rows($request->user(), $filters);
                $baseName = 'laporan-keuangan';
                $sheetTitle = 'Laporan Keuangan Penjualan';
            }

            if ($format === 'csv') {
                $filename = $baseName.'.csv';

                return response()->streamDownload(function () use ($headers, $dataRows): void {
                    $stream = fopen('php://output', 'w');
                    fwrite($stream, "\xEF\xBB\xBF");
                    fputcsv($stream, $headers, ',', '"', '');
                    foreach ($dataRows as $row) {
                        fputcsv($stream, $row, ',', '"', '');
                    }
                    fclose($stream);
                }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
            }

            $filename = $baseName.'.xls';

            return response()->streamDownload(function () use ($sheetTitle, $headers, $dataRows): void {
                echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
                echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
                echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>'.htmlspecialchars($sheetTitle).'</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
                echo '<style>table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 11pt; } th { background-color: #f1f3f5; font-weight: bold; border: 0.5pt solid #d1d5db; padding: 6px 10px; text-align: left; } td { border: 0.5pt solid #e5e7eb; padding: 5px 10px; } .num { mso-number-format: "\#\,\#\#0"; text-align: right; }</style>';
                echo '</head><body>';
                echo '<h2>'.htmlspecialchars($sheetTitle).'</h2>';
                echo '<table border="1">';
                echo '<thead><tr>';
                foreach ($headers as $h) {
                    echo '<th>'.htmlspecialchars($h).'</th>';
                }
                echo '</tr></thead><tbody>';
                foreach ($dataRows as $row) {
                    echo '<tr>';
                    foreach ($row as $idx => $cell) {
                        $isNumeric = is_numeric($cell) && ! in_array($headers[$idx] ?? '', ['ID', 'Waktu', 'Tanggal'], true);
                        $class = $isNumeric ? ' class="num"' : '';
                        echo '<td'.$class.'>'.htmlspecialchars((string) $cell).'</td>';
                    }
                    echo '</tr>';
                }
                echo '</tbody></table></body></html>';
            }, $filename, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        return $renderPage->execute($request->user(), 'report', $report->execute($request->user(), $filters));
    }

    public function storeJournal(Request $request, RecordActivityLog $activityLog): RedirectResponse
    {
        $this->authorize('view-reports');
        abort_unless($request->user()->shop_id, 403);

        $validated = $request->validate([
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('shop_id', $request->user()->shop_id)],
            'type' => ['required', Rule::in([FinancialJournal::TypeIncome, FinancialJournal::TypeExpense])],
            'category' => ['required', 'string', 'max:60'],
            'payment_method' => ['required', Rule::in(['CASH', 'QRIS', 'TRANSFER', 'OTHER'])],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $activeBranch = app(BranchContext::class)->branch();
        $isOwner = $request->user()->role === 'owner';

        if (! $isOwner) {
            if ($activeBranch) {
                abort_if(
                    ! empty($validated['branch_id']) && (int) $validated['branch_id'] !== (int) $activeBranch->id,
                    403,
                );
                $branchId = $activeBranch->id;
            } elseif ($request->user()->shop?->branches_enabled) {
                abort(403);
            } else {
                $branchId = null;
            }
        } else {
            $branchId = ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        }

        $journal = FinancialJournal::create([
            'shop_id' => $request->user()->shop_id,
            'branch_id' => $branchId,
            'entry_date' => $validated['entry_date'],
            'type' => $validated['type'],
            'category' => $validated['category'],
            'payment_method' => $validated['payment_method'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'reference_no' => $validated['reference_no'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $activityLog->execute(
            'financial_journal.created',
            'Jurnal manual '.($journal->type === FinancialJournal::TypeIncome ? 'pemasukan' : 'pengeluaran').' dicatat: '.$journal->description,
            FinancialJournal::class,
            $journal->id,
            null,
            [
                'branch_id' => $journal->branch_id,
                'type' => $journal->type,
                'category' => $journal->category,
                'amount' => (float) $journal->amount,
            ],
            $request->user(),
        );

        return redirect()->route('admin.reports.index', array_filter([
            'branch_id' => $request->input('filter_branch_id'),
            'tab' => 'journals',
        ]))->with('success', 'Jurnal manual berhasil dicatat.');
    }

    public function destroyJournal(Request $request, int $id, RecordActivityLog $activityLog): RedirectResponse
    {
        $this->authorize('view-reports');
        abort_unless($request->user()->shop_id, 403);

        $activeBranch = app(BranchContext::class)->branch();
        $isOwner = $request->user()->role === 'owner';

        $journal = FinancialJournal::where('shop_id', $request->user()->shop_id)
            ->when(! $isOwner && $activeBranch, fn ($query) => $query->where('branch_id', $activeBranch->id))
            ->when(! $isOwner && ! $activeBranch && $request->user()->shop?->branches_enabled, fn ($query) => $query->whereRaw('1 = 0'))
            ->findOrFail($id);

        if ($journal->source_type !== null) {
            return redirect()->route('admin.reports.index', ['tab' => 'journals'])
                ->withErrors(['journal' => 'Jurnal otomatis dari penerimaan PO tidak dapat dihapus manual.']);
        }

        $activityLog->execute(
            'financial_journal.deleted',
            'Jurnal manual dihapus: '.$journal->description,
            FinancialJournal::class,
            $journal->id,
            [
                'branch_id' => $journal->branch_id,
                'type' => $journal->type,
                'category' => $journal->category,
                'amount' => (float) $journal->amount,
            ],
            null,
            $request->user(),
        );

        $journal->delete();

        return redirect()->route('admin.reports.index', ['tab' => 'journals'])
            ->with('success', 'Jurnal manual berhasil dihapus.');
    }
}
