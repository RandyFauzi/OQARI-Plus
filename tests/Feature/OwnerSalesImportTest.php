<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OwnerSalesImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_owner_cannot_access_sales_import(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $manager = User::factory()->create(['role' => 'manager', 'shop_id' => $shop->id]);

        $this->actingAs($manager)
            ->get(route('admin.owner.import.index'))
            ->assertForbidden();

        $file = UploadedFile::fake()->createWithContent('sales.csv', $this->sampleCsv());

        $this->actingAs($manager)
            ->post(route('admin.owner.import.store'), [
                'csv_file' => $file,
                'auto_create_branches' => '1',
            ])
            ->assertForbidden();
    }

    public function test_owner_can_preview_and_import_legacy_pos_csv_idempotently(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'branches_enabled' => true]);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);
        Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Burgerkat Pramuka', 'slug' => 'burgerkat-pramuka', 'is_primary' => true]);

        $csvFile = UploadedFile::fake()->createWithContent('sales-detail.csv', $this->sampleCsv());

        $previewResponse = $this->actingAs($owner)
            ->post(route('admin.owner.import.preview'), [
                'csv_file' => $csvFile,
                'auto_create_branches' => '1',
            ])
            ->assertOk()
            ->assertViewHas('preview', function (array $preview): bool {
                return $preview['summary']['total_rows'] === 4
                    && $preview['summary']['valid_sales_count'] === 3
                    && $preview['summary']['void_count'] === 1
                    && $preview['summary']['duplicate_count'] === 0
                    && (float) $preview['summary']['total_omzet'] === 236000.0;
            });

        $token = $previewResponse->viewData('importToken');
        $this->assertNotEmpty($token);

        $this->actingAs($owner)
            ->post(route('admin.owner.import.store'), [
                'import_token' => $token,
                'auto_create_branches' => '1',
            ])
            ->assertRedirect(route('admin.owner.import.index'))
            ->assertSessionHas('import_result', function (array $result): bool {
                return $result['imported_sales'] === 3
                    && $result['imported_void'] === 1
                    && $result['skipped_duplicates'] === 0
                    && $result['created_branches'] === 1
                    && (float) $result['total_omzet'] === 236000.0;
            });

        $this->assertSame(2, Branch::query()->where('shop_id', $shop->id)->count());
        $this->assertSame(4, Order::withoutGlobalScope('branch')->where('shop_id', $shop->id)->count());
        $this->assertSame(3, Payment::query()->where('shop_id', $shop->id)->count());

        $goFoodOrder = Order::withoutGlobalScope('branch')
            ->where('shop_id', $shop->id)
            ->where('merchant_order_code', 'BILL-002')
            ->firstOrFail();
        $this->assertSame(Order::ChannelGojek, $goFoodOrder->order_channel);
        $this->assertSame('DELIVERY', $goFoodOrder->fulfillment_type);
        $this->assertSame('OTHER', $goFoodOrder->payment_method);
        $this->assertSame('COMPLETED', $goFoodOrder->order_status);
        $this->assertSame('PAID', $goFoodOrder->payment_status);
        $this->assertSame(3000.0, (float) $goFoodOrder->discount_amount);
        $this->assertSame(187000.0, (float) $goFoodOrder->grand_total);

        $voidOrder = Order::withoutGlobalScope('branch')
            ->where('shop_id', $shop->id)
            ->where('merchant_order_code', 'BILL-004')
            ->firstOrFail();
        $this->assertSame('CANCELLED', $voidOrder->order_status);
        $this->assertSame('UNPAID', $voidOrder->payment_status);
        $this->assertNull($voidOrder->paid_at);

        // Re-importing the exact same CSV skips all 4 rows cleanly
        $reuploadFile = UploadedFile::fake()->createWithContent('sales-detail.csv', $this->sampleCsv());
        $this->actingAs($owner)
            ->post(route('admin.owner.import.store'), [
                'csv_file' => $reuploadFile,
                'auto_create_branches' => '1',
            ])
            ->assertRedirect(route('admin.owner.import.index'))
            ->assertSessionHas('import_result', function (array $result): bool {
                return $result['imported_sales'] === 0
                    && $result['imported_void'] === 0
                    && $result['skipped_duplicates'] === 4;
            });

        $this->assertSame(4, Order::withoutGlobalScope('branch')->where('shop_id', $shop->id)->count());
        $this->assertSame(2, ActivityLog::withoutGlobalScope('branch')->where('shop_id', $shop->id)->where('action', 'legacy_sales.imported')->count());

        // Appears in Financial Report (all outlets combined: 3 sales = 236,000; primary branch Burgerkat Pramuka: 2 sales = 49,000)
        $pramuka = Branch::query()->where('shop_id', $shop->id)->where('name', 'Burgerkat Pramuka')->firstOrFail();
        $this->actingAs($owner)
            ->get(route('admin.reports.index', ['period' => 'all']))
            ->assertOk()
            ->assertViewHas('transactionsCount', 3)
            ->assertViewHas('netSales', 236000.0);

        $this->actingAs($owner)
            ->get(route('admin.reports.index', ['period' => 'all', 'branch_id' => $pramuka->id]))
            ->assertOk()
            ->assertViewHas('transactionsCount', 2)
            ->assertViewHas('netSales', 49000.0);

        // Switching to Burgerkat Veteran shows its 1 imported sale (187,000)
        $veteran = Branch::query()->where('shop_id', $shop->id)->where('name', 'Burgerkat Veteran')->firstOrFail();
        $this->actingAs($owner)
            ->get(route('branch.admin.reports.index', ['operatingBranch' => $veteran->slug, 'period' => 'all']))
            ->assertOk()
            ->assertViewHas('transactionsCount', 1)
            ->assertViewHas('netSales', 187000.0);
    }

    public function test_import_rejects_unmapped_branch_when_auto_create_is_disabled(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);
        Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Burgerkat Pramuka', 'slug' => 'burgerkat-pramuka', 'is_primary' => true]);

        $csvFile = UploadedFile::fake()->createWithContent('sales-detail.csv', $this->sampleCsv());

        $this->actingAs($owner)
            ->post(route('admin.owner.import.store'), [
                'csv_file' => $csvFile,
                'auto_create_branches' => '0',
            ])
            ->assertSessionHasErrors('csv_file');

        $this->assertSame(0, Order::withoutGlobalScope('branch')->where('shop_id', $shop->id)->count());
    }

    private function sampleCsv(): string
    {
        return implode("\n", [
            'Sales Detail',
            'Burgerkat',
            'Tanggal Generate : 06-12-2026 12:14:22',
            'Periode : 05-12-2026 - 05-12-2026',
            '',
            'No Transaksi,Bill Number,Sales In Date,Sales In Time,Sales Out Date,Sales Out Time,Cabang,Kasir,Mode Penjualan,Nama Pelanggan,Metode Pembayaran,Sales Type,Subtotal,Diskon Menu,Diskon Nota,Pajak Total,Service Charge Total,Rounding Total,Grand Total,Notes',
            'TRX-001,BILL-001,05-12-2026,10:00:00,05-12-2026,10:05:00,Burgerkat Pramuka,Kasir A,Take Away,Walk In,Cash (POS),Sales,"20,000.00",0.00,0.00,0.00,0.00,0.00,"20,000.00",',
            'TRX-002,BILL-002,05-12-2026,11:00:00,05-12-2026,11:10:00,Burgerkat Veteran,Kasir B,GoFood,Customer Gojek,Online (POS),Sales,"190,000.00","3,000.00",0.00,0.00,0.00,0.00,"187,000.00",Catatan order',
            'TRX-003,BILL-003,05-12-2026,12:00:00,05-12-2026,12:05:00,Burgerkat Pramuka,Kasir A,ShopeeFood,Customer Shopee,QRIS (POS),Sales,"29,000.00",0.00,0.00,0.00,0.00,0.00,"29,000.00",',
            'TRX-004,BILL-004,05-12-2026,13:00:00,05-12-2026,13:02:00,Burgerkat Pramuka,Kasir A,GrabFood,Customer Grab,Online (POS),Void Sales,"45,000.00",0.00,0.00,0.00,0.00,0.00,"45,000.00",Salah input',
        ]);
    }
}
