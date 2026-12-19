<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\FinancialJournal;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_reports_defaults_to_all_outlets_and_shows_per_outlet_breakdown(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'branches_enabled' => true]);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);

        $branchA = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Alpha', 'slug' => 'outlet-alpha', 'is_primary' => true]);
        $branchB = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Beta', 'slug' => 'outlet-beta', 'is_primary' => false]);

        $today = now(config('attendance.timezone'))->toDateString();

        $orderA = new Order([
            'shop_id' => $shop->id,
            'customer_name' => 'Budi',
            'subtotal' => 100000,
            'discount_amount' => 0,
            'total_cogs' => 40000,
            'grand_total' => 100000,
            'payment_status' => 'PAID',
            'order_status' => 'COMPLETED',
            'payment_method' => 'CASH',
            'fulfillment_type' => 'TAKEAWAY',
            'paid_at' => now(),
        ]);
        $orderA->branch_id = $branchA->id;
        $orderA->save();

        $orderB = new Order([
            'shop_id' => $shop->id,
            'customer_name' => 'Siti',
            'subtotal' => 200000,
            'discount_amount' => 0,
            'total_cogs' => 80000,
            'grand_total' => 200000,
            'payment_status' => 'PAID',
            'order_status' => 'COMPLETED',
            'payment_method' => 'QRIS',
            'fulfillment_type' => 'TAKEAWAY',
            'paid_at' => now(),
        ]);
        $orderB->branch_id = $branchB->id;
        $orderB->save();

        // Even when active_branch_id is in session, owner /admin/reports defaults to 'all'
        $response = $this->actingAs($owner)
            ->withSession(['active_branch_id' => $branchA->id])
            ->get(route('admin.reports.index', ['date' => $today, 'period' => 'daily']));

        $response->assertOk()
            ->assertSee('Laporan Keuangan per Outlet')
            ->assertSee('Outlet Alpha')
            ->assertSee('Outlet Beta')
            ->assertSee('Rp 300.000');

        // Filtering by branch_id scopes to that outlet only
        $filtered = $this->actingAs($owner)
            ->get(route('admin.reports.index', ['date' => $today, 'period' => 'daily', 'branch_id' => $branchA->id]));

        $filtered->assertOk()
            ->assertSee('Rp 100.000')
            ->assertDontSee('Laporan Keuangan per Outlet');
    }

    public function test_owner_can_create_export_and_delete_manual_journal_with_activity_log_and_tenant_isolation(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'branches_enabled' => true]);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Pusat', 'slug' => 'outlet-pusat', 'is_primary' => true]);

        $otherShop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $otherOwner = User::factory()->create(['role' => 'owner', 'shop_id' => $otherShop->id]);
        $otherBranch = Branch::factory()->create(['shop_id' => $otherShop->id, 'name' => 'Other Branch', 'slug' => 'other-branch']);

        $today = now(config('attendance.timezone'))->toDateString();

        // Cannot assign another shop's branch
        $this->actingAs($owner)
            ->post(route('admin.reports.journals.store'), [
                'entry_date' => $today,
                'branch_id' => $otherBranch->id,
                'type' => FinancialJournal::TypeExpense,
                'category' => 'Beban Operasional',
                'payment_method' => 'CASH',
                'amount' => 50000,
                'description' => 'Invalid cross-tenant branch',
            ])
            ->assertSessionHasErrors('branch_id');

        // Create manual journal
        $this->actingAs($owner)
            ->post(route('admin.reports.journals.store'), [
                'entry_date' => $today,
                'branch_id' => $branch->id,
                'type' => FinancialJournal::TypeExpense,
                'category' => 'Sewa & Utilitas',
                'payment_method' => 'TRANSFER',
                'amount' => 150000,
                'description' => 'Bayar tagihan listrik',
                'reference_no' => 'PLN-001',
            ])
            ->assertRedirect();

        $journal = FinancialJournal::where('shop_id', $shop->id)->firstOrFail();
        $this->assertSame('Bayar tagihan listrik', $journal->description);
        $this->assertSame($branch->id, $journal->branch_id);

        $this->assertDatabaseHas('activity_logs', [
            'shop_id' => $shop->id,
            'action' => 'financial_journal.created',
        ]);

        // Export CSV for journals
        $export = $this->actingAs($owner)
            ->get(route('admin.reports.index', ['date' => $today, 'period' => 'daily', 'type' => 'journals', 'format' => 'csv']));
        $export->assertOk();
        $this->assertStringContainsString('Bayar tagihan listrik', $export->streamedContent());

        // Other shop cannot delete this journal
        $this->actingAs($otherOwner)
            ->delete(route('admin.reports.journals.destroy', $journal->id))
            ->assertNotFound();

        // Owner can soft-delete journal
        $this->actingAs($owner)
            ->delete(route('admin.reports.journals.destroy', $journal->id))
            ->assertRedirect();

        $this->assertSoftDeleted('financial_journals', ['id' => $journal->id]);
        $this->assertSame(1, ActivityLog::where('shop_id', $shop->id)->where('action', 'financial_journal.deleted')->count());
    }

    public function test_outlet_sidebar_hides_laporan_keuangan_and_keeps_hitung_uang_kas(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'branches_enabled' => true]);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Cabang', 'slug' => 'outlet-cabang', 'is_primary' => true]);

        // Owner business-level dashboard shows Laporan Keuangan
        $this->actingAs($owner)
            ->get(route('admin.owner.dashboard'))
            ->assertOk()
            ->assertSee('Laporan Keuangan');

        // Inside outlet context, sidebar hides Laporan Keuangan and keeps Hitung Uang Kas
        $this->actingAs($owner)
            ->withSession(['active_branch_id' => $branch->id])
            ->get(route('branch.admin.dashboard', ['operatingBranch' => $branch->slug]))
            ->assertOk()
            ->assertSee('Hitung Uang Kas')
            ->assertDontSee('<span>Laporan Keuangan</span>', false);
    }

    public function test_owner_login_lands_on_owner_dashboard_and_can_filter_register_by_outlet(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'branches_enabled' => true]);
        $owner = User::factory()->create([
            'role' => 'owner',
            'shop_id' => $shop->id,
            'password' => bcrypt('password123'),
        ]);
        $branchA = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Satu', 'slug' => 'outlet-satu', 'is_primary' => true]);
        $branchB = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Dua', 'slug' => 'outlet-dua', 'is_primary' => false]);

        $this->withSession(['url.intended' => '/cabang/outlet-satu/admin/dashboard'])
            ->post('/admin/login', [
                'email' => $owner->email,
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.owner.dashboard', absolute: false));

        $this->actingAs($owner)
            ->get(route('admin.register.index'))
            ->assertOk()
            ->assertSee('Filter Kasir Outlet:')
            ->assertSee('Outlet Satu')
            ->assertSee('Outlet Dua');

        $this->actingAs($owner)
            ->get(route('admin.register.index', ['branch_id' => $branchB->id]))
            ->assertOk()
            ->assertSee('Outlet Dua');
    }

    public function test_owner_can_record_and_filter_warehouse_expenses_outside_outlets(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'branches_enabled' => true]);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Satu', 'slug' => 'outlet-satu', 'is_primary' => true]);
        $today = now(config('attendance.timezone'))->toDateString();

        // Warehouse journal (branch_id = null)
        $this->actingAs($owner)
            ->post(route('admin.reports.journals.store'), [
                'entry_date' => $today,
                'branch_id' => null,
                'type' => FinancialJournal::TypeExpense,
                'category' => 'Belanja Bahan',
                'payment_method' => 'TRANSFER',
                'amount' => 500000,
                'description' => 'Pembelian bahan baku gudang pusat',
                'filter_branch_id' => 'warehouse',
            ])
            ->assertRedirect(route('admin.reports.index', ['branch_id' => 'warehouse', 'tab' => 'journals']));

        // Outlet journal (should not appear when filtering warehouse)
        $this->actingAs($owner)
            ->post(route('admin.reports.journals.store'), [
                'entry_date' => $today,
                'branch_id' => $branch->id,
                'type' => FinancialJournal::TypeExpense,
                'category' => 'Beban Operasional',
                'payment_method' => 'CASH',
                'amount' => 75000,
                'description' => 'Beban listrik outlet satu',
            ])
            ->assertRedirect();

        // Combined view shows Gudang Utama / Pusat in breakdown
        $this->actingAs($owner)
            ->get(route('admin.reports.index', ['date' => $today, 'period' => 'daily']))
            ->assertOk()
            ->assertSee('Gudang Utama / Pusat')
            ->assertSee('Pembelian bahan baku gudang pusat');

        // Warehouse filter shows only warehouse journal
        $this->actingAs($owner)
            ->get(route('admin.reports.index', ['date' => $today, 'period' => 'daily', 'branch_id' => 'warehouse']))
            ->assertOk()
            ->assertSee('Laporan Keuangan — Gudang Utama / Pusat')
            ->assertSee('Pembelian bahan baku gudang pusat')
            ->assertDontSee('Beban listrik outlet satu')
            ->assertViewHas('manualExpenseTotal', 500000.0);
    }
}
