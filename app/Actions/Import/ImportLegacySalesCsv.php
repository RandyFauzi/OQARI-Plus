<?php

namespace App\Actions\Import;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportLegacySalesCsv
{
    /**
     * Parse and validate a legacy POS "Sales Detail" CSV without writing to the database.
     *
     * @return array{
     *     summary: array<string, mixed>,
     *     branches: array<int, array<string, mixed>>,
     *     unmapped_branches: array<int, string>,
     *     sample_rows: array<int, array<string, mixed>>,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function parse(UploadedFile $file, Shop $shop, bool $autoCreateBranches = false): array
    {
        $rawContent = (string) file_get_contents($file->getRealPath());
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $lines = preg_split("/\r\n|\n|\r/", $rawContent) ?: [];

        $headerIndex = null;
        $headers = [];

        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = array_map(
                static fn (?string $cell): string => mb_strtolower(trim((string) $cell)),
                str_getcsv($line)
            );

            if (in_array('no transaksi', $cells, true) && in_array('bill number', $cells, true)) {
                $headerIndex = $index;
                $headers = $cells;
                break;
            }
        }

        if ($headerIndex === null) {
            throw ValidationException::withMessages([
                'csv_file' => 'Format CSV tidak dikenali. Pastikan file merupakan ekspor Sales Detail yang memiliki kolom "No Transaksi" dan "Bill Number".',
            ]);
        }

        $col = array_flip($headers);
        $existingBranches = Branch::query()
            ->where('shop_id', $shop->id)
            ->get()
            ->keyBy(static fn (Branch $branch): string => mb_strtolower(trim($branch->name)));

        $timezone = (string) config('attendance.timezone', 'Asia/Makassar');
        $parsedRows = [];
        $branchStats = [];
        $unmappedBranches = [];
        $seenKeys = [];

        foreach (array_slice($lines, $headerIndex + 1) as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line);
            $noTransaksi = $this->cell($cells, $col, 'no transaksi');
            $billNumber = $this->cell($cells, $col, 'bill number');

            if ($noTransaksi === '' && $billNumber === '') {
                continue;
            }

            if (mb_strtolower($noTransaksi) === 'total') {
                continue;
            }

            $branchName = $this->cell($cells, $col, 'cabang') ?: 'Outlet Utama';
            $branchKey = mb_strtolower($branchName);
            $matchedBranch = $existingBranches->get($branchKey);
            $branchStatus = $matchedBranch ? 'matched' : ($autoCreateBranches ? 'will_create' : 'unmapped');

            if ($branchStatus === 'unmapped') {
                $unmappedBranches[$branchKey] = $branchName;
            }

            if (! isset($branchStats[$branchKey])) {
                $branchStats[$branchKey] = [
                    'name' => $matchedBranch?->name ?? $branchName,
                    'status' => $branchStatus,
                    'rows' => 0,
                    'omzet' => 0.0,
                ];
            }

            $salesTypeRaw = $this->cell($cells, $col, 'sales type');
            $isVoid = str_contains(mb_strtolower($salesTypeRaw), 'void') || str_contains(mb_strtolower($salesTypeRaw), 'cancel');

            $createdAt = $this->parseDateTime(
                $this->cell($cells, $col, 'sales in date'),
                $this->cell($cells, $col, 'sales in time'),
                $timezone
            );
            $paidAt = $this->parseDateTime(
                $this->cell($cells, $col, 'sales out date'),
                $this->cell($cells, $col, 'sales out time'),
                $timezone
            ) ?? $createdAt;

            [$orderChannel, $fulfillmentType] = $this->mapChannel($this->cell($cells, $col, 'mode penjualan'));
            $paymentMethod = $this->mapPaymentMethod($this->cell($cells, $col, 'metode pembayaran'));

            $subtotal = $this->parseMoney($this->cell($cells, $col, 'subtotal'));
            $diskonMenu = $this->parseMoney($this->cell($cells, $col, 'diskon menu'));
            $diskonNota = $this->parseMoney($this->cell($cells, $col, 'diskon nota'));
            $discountAmount = round($diskonMenu + $diskonNota, 2);
            $taxAmount = $this->parseMoney($this->cell($cells, $col, 'pajak total'));
            $serviceCharge = $this->parseMoney($this->cell($cells, $col, 'service charge total'));
            $rounding = $this->parseMoney($this->cell($cells, $col, 'rounding total'));
            $grandTotal = $this->parseMoney($this->cell($cells, $col, 'grand total'));

            $dedupKey = 'import:'.sha1($shop->id.'|'.$noTransaksi.'|'.$billNumber);
            $isDuplicateInFile = isset($seenKeys[$dedupKey]);
            $seenKeys[$dedupKey] = true;

            $customerName = $this->cell($cells, $col, 'nama pelanggan') ?: 'Pelanggan (Import)';
            $cashierName = $this->cell($cells, $col, 'kasir');
            $notes = $this->cell($cells, $col, 'notes');

            $parsedRows[] = [
                'no_transaksi' => $noTransaksi,
                'bill_number' => $billNumber,
                'branch_name' => $matchedBranch?->name ?? $branchName,
                'branch_key' => $branchKey,
                'branch_id' => $matchedBranch?->id,
                'branch_status' => $branchStatus,
                'customer_name' => Str::limit($customerName, 120, ''),
                'cashier_name' => $cashierName,
                'mode_raw' => $this->cell($cells, $col, 'mode penjualan'),
                'order_channel' => $orderChannel,
                'fulfillment_type' => $fulfillmentType,
                'payment_method_raw' => $this->cell($cells, $col, 'metode pembayaran'),
                'payment_method' => $paymentMethod,
                'sales_type' => $isVoid ? 'Void Sales' : 'Sales',
                'is_void' => $isVoid,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'service_charge_amount' => $serviceCharge,
                'rounding' => $rounding,
                'grand_total' => $grandTotal,
                'notes' => $notes,
                'checkout_request_id' => $dedupKey,
                'is_duplicate_in_file' => $isDuplicateInFile,
                'created_at' => $createdAt,
                'paid_at' => $paidAt,
                'date_label' => $createdAt->copy()->timezone($timezone)->format('d M Y H:i'),
            ];

            $branchStats[$branchKey]['rows']++;
            if (! $isVoid) {
                $branchStats[$branchKey]['omzet'] += $grandTotal;
            }
        }

        if ($parsedRows === []) {
            throw ValidationException::withMessages([
                'csv_file' => 'Tidak ada baris transaksi yang dapat dibaca dari file CSV ini.',
            ]);
        }

        $existingKeys = Order::withoutGlobalScope('branch')
            ->where('shop_id', $shop->id)
            ->whereIn('checkout_request_id', array_keys($seenKeys))
            ->pluck('checkout_request_id')
            ->flip();

        $validSalesCount = 0;
        $voidCount = 0;
        $duplicateCount = 0;
        $totalOmzet = 0.0;

        foreach ($parsedRows as &$row) {
            $isDuplicate = $row['is_duplicate_in_file'] || $existingKeys->has($row['checkout_request_id']);
            $row['is_duplicate'] = $isDuplicate;

            if ($isDuplicate) {
                $duplicateCount++;

                continue;
            }

            if ($row['is_void']) {
                $voidCount++;

                continue;
            }

            $validSalesCount++;
            $totalOmzet += $row['grand_total'];
        }
        unset($row);

        return [
            'summary' => [
                'total_rows' => count($parsedRows),
                'valid_sales_count' => $validSalesCount,
                'void_count' => $voidCount,
                'duplicate_count' => $duplicateCount,
                'importable_count' => $validSalesCount + $voidCount,
                'unmapped_branch_count' => count($unmappedBranches),
                'total_omzet' => round($totalOmzet, 2),
            ],
            'branches' => array_values($branchStats),
            'unmapped_branches' => array_values($unmappedBranches),
            'sample_rows' => array_slice($parsedRows, 0, 20),
            'rows' => $parsedRows,
        ];
    }

    /**
     * Execute the import idempotently inside a database transaction.
     *
     * @return array<string, mixed>
     */
    public function execute(User $owner, UploadedFile $file, bool $autoCreateBranches = false): array
    {
        $shop = $owner->shop;
        $parsed = $this->parse($file, $shop, $autoCreateBranches);

        if (! $autoCreateBranches && $parsed['unmapped_branches'] !== []) {
            throw ValidationException::withMessages([
                'csv_file' => 'Ada cabang yang belum terdaftar di OQARI ('.implode(', ', $parsed['unmapped_branches']).'). Aktifkan opsi "Buat cabang baru otomatis" atau buat cabangnya terlebih dahulu.',
            ]);
        }

        return DB::transaction(function () use ($owner, $shop, $parsed, $autoCreateBranches): array {
            $branchesByKey = Branch::query()
                ->where('shop_id', $shop->id)
                ->get()
                ->keyBy(static fn (Branch $branch): string => mb_strtolower(trim($branch->name)));

            $createdBranches = 0;

            if ($autoCreateBranches) {
                foreach ($parsed['branches'] as $branchInfo) {
                    $key = mb_strtolower(trim($branchInfo['name']));
                    if ($branchesByKey->has($key)) {
                        continue;
                    }

                    $branch = Branch::create([
                        'shop_id' => $shop->id,
                        'name' => $branchInfo['name'],
                        'slug' => $this->uniqueBranchSlug($shop->id, $branchInfo['name']),
                        'is_primary' => $branchesByKey->isEmpty(),
                        'is_active' => true,
                    ]);
                    $branchesByKey->put($key, $branch);
                    $createdBranches++;
                }

                if ($createdBranches > 0 && ! $shop->branches_enabled && $branchesByKey->count() > 1) {
                    $shop->forceFill(['branches_enabled' => true])->save();
                }
            }

            $importedSales = 0;
            $importedVoid = 0;
            $skippedDuplicates = 0;
            $importedOmzet = 0.0;

            foreach ($parsed['rows'] as $row) {
                if ($row['is_duplicate']) {
                    $skippedDuplicates++;

                    continue;
                }

                /** @var Branch|null $branch */
                $branch = $branchesByKey->get($row['branch_key']);
                if (! $branch) {
                    continue;
                }

                $order = Order::withoutGlobalScope('branch')->make([
                    'shop_id' => $shop->id,
                    'checkout_request_id' => $row['checkout_request_id'],
                    'customer_name' => $row['customer_name'],
                    'payment_method' => $row['payment_method'],
                    'payment_channel' => $row['mode_raw'] ?: null,
                    'subtotal' => $row['subtotal'],
                    'discount_amount' => $row['discount_amount'],
                    'discount_reason' => $row['discount_amount'] > 0 ? 'Import POS Lama' : null,
                    'tax_amount' => $row['tax_amount'],
                    'service_charge_amount' => $row['service_charge_amount'],
                    'rounding' => $row['rounding'],
                    'grand_total' => $row['grand_total'],
                    'amount_paid' => $row['is_void'] ? 0 : $row['grand_total'],
                    'change_amount' => 0,
                    'order_status' => $row['is_void'] ? 'CANCELLED' : 'COMPLETED',
                    'payment_status' => $row['is_void'] ? 'UNPAID' : 'PAID',
                    'fulfillment_type' => $row['fulfillment_type'],
                    'order_channel' => $row['order_channel'],
                    'merchant_order_code' => Str::limit($row['bill_number'] ?: $row['no_transaksi'], 80, ''),
                    'payment_reference' => Str::limit($row['no_transaksi'], 100, ''),
                    'notes' => trim(($row['cashier_name'] ? 'Kasir lama: '.$row['cashier_name'].'. ' : '').$row['notes']) ?: 'Import POS lama',
                    'paid_at' => $row['is_void'] ? null : $row['paid_at'],
                ]);
                $order->branch_id = $branch->id;
                $order->created_at = $row['created_at'];
                $order->updated_at = $row['paid_at'] ?? $row['created_at'];
                $order->save();

                if (! $row['is_void'] && $row['grand_total'] > 0) {
                    $payment = Payment::make([
                        'order_id' => $order->id,
                        'shop_id' => $shop->id,
                        'payment_method' => $row['payment_method'],
                        'amount' => $row['grand_total'],
                        'reference_number' => Str::limit($row['no_transaksi'], 100, ''),
                    ]);
                    $payment->created_at = $row['paid_at'] ?? $row['created_at'];
                    $payment->updated_at = $row['paid_at'] ?? $row['created_at'];
                    $payment->save();
                }

                if ($row['is_void']) {
                    $importedVoid++;
                } else {
                    $importedSales++;
                    $importedOmzet += $row['grand_total'];
                }
            }

            ActivityLog::withoutGlobalScope('branch')->create([
                'shop_id' => $shop->id,
                'user_id' => $owner->id,
                'action' => 'legacy_sales.imported',
                'description' => sprintf(
                    'Import data POS lama: %d transaksi sales, %d void, %d duplikat dilewati, %d cabang baru.',
                    $importedSales,
                    $importedVoid,
                    $skippedDuplicates,
                    $createdBranches
                ),
                'new_values' => [
                    'imported_sales' => $importedSales,
                    'imported_void' => $importedVoid,
                    'skipped_duplicates' => $skippedDuplicates,
                    'created_branches' => $createdBranches,
                    'total_omzet' => round($importedOmzet, 2),
                ],
            ]);

            return [
                'imported_sales' => $importedSales,
                'imported_void' => $importedVoid,
                'skipped_duplicates' => $skippedDuplicates,
                'created_branches' => $createdBranches,
                'total_omzet' => round($importedOmzet, 2),
            ];
        });
    }

    /**
     * @param  array<int, string|null>  $cells
     * @param  array<string, int>  $col
     */
    private function cell(array $cells, array $col, string $header): string
    {
        $idx = $col[$header] ?? null;
        if ($idx === null || ! array_key_exists($idx, $cells)) {
            return '';
        }

        return trim((string) $cells[$idx]);
    }

    private function parseMoney(string $value): float
    {
        $clean = trim(str_replace(['Rp', 'rp', ' '], '', $value));
        if ($clean === '' || $clean === '-') {
            return 0.0;
        }

        if (preg_match('/^-?[\d,]+(\.\d{1,2})$/', $clean)) {
            return round((float) str_replace(',', '', $clean), 2);
        }

        if (preg_match('/^-?[\d.]+(,\d{1,2})$/', $clean)) {
            return round((float) str_replace(['.', ','], ['', '.'], $clean), 2);
        }

        return round((float) str_replace(',', '', $clean), 2);
    }

    private function parseDateTime(string $date, string $time, string $timezone): ?Carbon
    {
        $date = trim($date);
        $time = trim($time);

        if ($date === '') {
            return now()->utc();
        }

        $dateTimeString = trim($date.' '.($time !== '' ? $time : '00:00:00'));

        foreach (['d-m-Y H:i:s', 'd-m-Y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'd/m/Y H:i:s', 'd/m/Y H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $dateTimeString, $timezone)->utc();
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($dateTimeString, $timezone)->utc();
        } catch (\Throwable) {
            return now()->utc();
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function mapChannel(string $mode): array
    {
        $normalized = mb_strtolower(trim($mode));

        return match (true) {
            str_contains($normalized, 'gofood') || str_contains($normalized, 'gojek') || str_contains($normalized, 'go-food') => [Order::ChannelGojek, 'DELIVERY'],
            str_contains($normalized, 'shopee') => [Order::ChannelShopee, 'DELIVERY'],
            str_contains($normalized, 'grab') => [Order::ChannelGrab, 'DELIVERY'],
            str_contains($normalized, 'dine') => [Order::ChannelDineIn, 'DINE_IN'],
            str_contains($normalized, 'delivery') => [Order::ChannelDelivery, 'DELIVERY'],
            default => [Order::ChannelTakeaway, 'TAKEAWAY'],
        };
    }

    private function mapPaymentMethod(string $method): string
    {
        $normalized = mb_strtolower(trim($method));

        return match (true) {
            str_contains($normalized, 'cash') || str_contains($normalized, 'tunai') => 'CASH',
            str_contains($normalized, 'qris') => 'QRIS',
            str_contains($normalized, 'transfer') || str_contains($normalized, 'bank') => 'TRANSFER',
            default => 'OTHER',
        };
    }

    private function uniqueBranchSlug(int $shopId, string $name): string
    {
        $base = Str::slug($name) ?: 'cabang';
        $slug = $base;
        $counter = 2;

        while (Branch::query()->where('shop_id', $shopId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
