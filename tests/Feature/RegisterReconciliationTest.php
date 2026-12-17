<?php

namespace Tests\Feature;

use App\Actions\Branch\ManageBranches;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use App\Models\VoidReason;
use App\Models\VoidTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegisterReconciliationTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([150000, 'BALANCED', 0])]
    #[TestWith([140000, 'SHORT', -10000])]
    #[TestWith([160000, 'OVER', 10000])]
    public function test_closing_stores_correct_status_and_audited_snapshot(int $actual, string $status, int $difference): void
    {
        [$cashier, $session] = $this->scenario();
        $response = $this->actingAs($cashier)->postJson(route('shift.close'), ['session_id' => $session->id, 'actual_cash' => $actual, 'notes' => 'Hitung ulang selesai']);
        $response->assertOk()->assertJsonPath('session.reconciliation_status', $status);
        $this->assertDatabaseHas('cash_register_sessions', ['id' => $session->id, 'status' => 'CLOSED', 'expected_cash' => 150000, 'actual_cash' => $actual, 'difference' => $difference]);
        $this->assertNotNull($session->fresh()->closed_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'register.closed', 'entity_id' => $session->id, 'shop_id' => $cashier->shop_id]);
        $this->assertSame($status, json_decode(DB::table('activity_logs')->sole()->new_values, true)['reconciliation_status']);
    }

    public function test_active_shift_is_uncounted_and_preview_does_not_close_it(): void
    {
        [$cashier, $session] = $this->scenario();
        $this->assertSame('UNCOUNTED', $session->reconciliation_status);
        $this->actingAs($cashier)->get(route('admin.register.index'))->assertOk()->assertSee('Kas seharusnya')->assertSee('150.000,00')->assertSee('Belum dihitung');
        $this->assertSame('OPEN', $session->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_cash_movements_include_only_own_shop_and_uncancelled_amounts(): void
    {
        [$cashier, $session] = $this->scenario();
        $this->movement($cashier, $session, 'CASH_IN', 25000);
        $this->movement($cashier, $session, 'CASH_OUT', 10000);
        $this->movement($cashier, $session, 'CASH_OUT', 50000, true);
        $other = Shop::factory()->create();
        DB::table('cash_drawer_transactions')->insert(['shop_id' => $other->id, 'user_id' => $cashier->id, 'cash_register_session_id' => $session->id, 'type' => 'CASH_IN', 'amount' => 999, 'description' => 'Foreign record']);
        $this->actingAs($cashier)->postJson(route('shift.close'), ['actual_cash' => 165000])->assertOk()->assertJsonPath('session.reconciliation_status', 'BALANCED');
        $this->assertEquals(165000, $session->fresh()->expected_cash);
        $audit = json_decode(DB::table('activity_logs')->first()->new_values, true);
        $this->assertEquals(25000, $audit['cash_in']);
        $this->assertEquals(10000, $audit['cash_out']);
    }

    public function test_decimal_cash_is_preserved_without_false_discrepancy(): void
    {
        [$cashier, $session] = $this->scenario();
        $session->update(['opening_cash' => 100.10, 'total_cash_sales' => 0.20]);
        $this->actingAs($cashier)->postJson(route('shift.close'), ['actual_cash' => 100.30])->assertOk()->assertJsonPath('session.reconciliation_status', 'BALANCED');
        $this->assertSame('100.30', $session->fresh()->actual_cash);
        $this->assertSame('0.00', $session->fresh()->difference);
    }

    public function test_thousand_separator_dots_and_commas_are_normalized_on_shift_close(): void
    {
        [$cashier, $session] = $this->scenario();
        $response = $this->actingAs($cashier)->postJson(route('shift.close'), [
            'session_id' => $session->id,
            'actual_cash' => '150.000',
        ]);
        $response->assertOk()->assertJsonPath('session.reconciliation_status', 'BALANCED');
        $this->assertEquals(150000, $session->fresh()->actual_cash);
    }

    #[TestWith([140000, null])]
    #[TestWith([160000, '   '])]
    public function test_discrepancy_requires_explanation_and_rolls_back(int $actual, ?string $notes): void
    {
        [$cashier, $session] = $this->scenario();
        $this->actingAs($cashier)->postJson(route('shift.close'), ['actual_cash' => $actual, 'notes' => $notes])->assertUnprocessable()->assertJsonValidationErrors('notes');
        $this->assertSame('OPEN', $session->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_closed_shift_cannot_be_overwritten_by_repeat_request(): void
    {
        [$cashier, $session] = $this->scenario();
        $this->actingAs($cashier)->postJson(route('shift.close'), ['actual_cash' => 150000])->assertOk();
        $this->postJson(route('shift.close'), ['actual_cash' => 1, 'notes' => 'Overwrite'])->assertUnprocessable();
        $this->assertSame('150000.00', $session->fresh()->actual_cash);
        $this->assertDatabaseCount('activity_logs', 1);
    }

    public function test_old_page_cannot_close_a_different_active_session(): void
    {
        [$cashier, $session] = $this->scenario();
        $this->actingAs($cashier)->postJson(route('shift.close'), ['actual_cash' => 150000])->assertOk();
        $this->postJson(route('shift.open'), ['opening_cash' => 100])->assertOk();
        $this->postJson(route('shift.close'), ['session_id' => $session->id, 'actual_cash' => 100])->assertUnprocessable()->assertJsonValidationErrors('session_id');
        $this->assertDatabaseHas('cash_register_sessions', ['user_id' => $cashier->id, 'status' => 'OPEN']);
    }

    public function test_cash_changed_after_preview_requires_recount(): void
    {
        [$cashier, $session] = $this->scenario();
        $session->increment('total_cash_sales', 1000);
        $this->actingAs($cashier)->postJson(route('shift.close'), ['actual_cash' => 150000, 'expected_cash_confirmation' => 150000, 'notes' => 'Counted'])->assertUnprocessable()->assertJsonValidationErrors('actual_cash');
        $this->assertSame('OPEN', $session->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_cashier_sees_only_own_history_and_cannot_close_colleagues_session(): void
    {
        [$cashier, $session] = $this->scenario();
        $colleague = User::factory()->create(['shop_id' => $cashier->shop_id, 'role' => 'cashier']);
        $other = CashRegisterSession::create(['cash_register_id' => $session->cash_register_id, 'user_id' => $colleague->id, 'status' => 'CLOSED', 'opening_cash' => 0, 'actual_cash' => 0, 'expected_cash' => 0, 'difference' => 0, 'notes' => 'Colleague private']);
        $this->actingAs($cashier)->get(route('admin.register.index'))->assertOk()->assertDontSee('Colleague private');
        $this->postJson(route('shift.close'), ['session_id' => $other->id, 'actual_cash' => 150000])->assertUnprocessable();
        $this->assertSame('OPEN', $session->fresh()->status);
    }

    public function test_owner_can_select_and_close_a_colleagues_shift_in_the_current_outlet(): void
    {
        [$cashier, $session] = $this->scenario();
        $owner = User::factory()->create(['shop_id' => $cashier->shop_id, 'role' => 'owner']);
        $branches = app(ManageBranches::class);
        $branch = $branches->enable($owner->shop, 'Outlet Utama');
        $otherBranch = $branches->create($owner->shop, 'Outlet Lain');
        $payload = ['session_id' => $session->id, 'actual_cash' => 150000];

        $this->actingAs($owner)->get(route('branch.admin.register.index', ['operatingBranch' => $branch->slug, 'shift' => $session->id]))
            ->assertOk()->assertSee($cashier->name)->assertSee('Tutup Shift');
        $this->postJson(route('branch.shift.close', ['operatingBranch' => $otherBranch->slug]), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('session_id');
        $this->postJson(route('branch.shift.close', ['operatingBranch' => $branch->slug]), $payload)
            ->assertOk()->assertJsonPath('session.reconciliation_status', 'BALANCED');
        $this->assertDatabaseHas('activity_logs', ['entity_id' => $session->id, 'user_id' => $owner->id, 'action' => 'register.closed']);
        $this->assertSame($cashier->id, $session->fresh()->user_id);

        $this->postJson(route('branch.shift.open', ['operatingBranch' => $branch->slug]), ['opening_cash' => 100000])->assertOk();
    }

    public function test_cutoff_closes_an_unchecked_shift_without_inventing_cash_and_allows_owner_to_reconcile_later(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 23:58:00', 'Asia/Makassar')->utc());
        [$cashier, $session] = $this->scenario();
        $owner = User::factory()->create(['shop_id' => $cashier->shop_id, 'role' => 'owner']);

        $this->artisan('register:close-expired')->assertSuccessful();
        $this->assertSame('OPEN', $session->fresh()->status);

        $this->travel(1)->minute();
        $this->artisan('register:close-expired')->assertSuccessful();
        $this->artisan('register:close-expired')->assertSuccessful();
        $session->refresh();
        $closedAt = $session->closed_at->toIso8601String();
        $this->assertSame('CLOSED', $session->status);
        $this->assertNull($session->actual_cash);
        $this->assertNull($session->difference);
        $this->assertSame('150000.00', $session->expected_cash);
        $this->assertDatabaseCount('activity_logs', 1);

        $this->actingAs($owner)->get(route('admin.register.index', ['tab' => 'riwayat']))->assertOk()->assertSee('Hitung kas');
        $this->get(route('admin.register.index', ['shift' => $session->id]))->assertOk()->assertSee('Simpan Hitung Kas');
        $this->travel(1)->hour();
        $this->postJson(route('shift.close'), ['session_id' => $session->id, 'actual_cash' => 150000])
            ->assertOk()->assertJsonPath('session.reconciliation_status', 'BALANCED');
        $this->assertSame($closedAt, $session->fresh()->closed_at->toIso8601String());
        $this->assertDatabaseHas('activity_logs', ['entity_id' => $session->id, 'user_id' => $owner->id, 'action' => 'register.reconciled']);
    }

    public function test_opening_a_shift_catches_up_when_the_scheduler_has_not_run(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 17:00:00', 'Asia/Makassar')->utc());
        [$cashier, $session] = $this->scenario();
        $this->travel(1)->day();

        $this->actingAs($cashier)->postJson(route('shift.open'), ['opening_cash' => 90000])->assertOk();
        $this->assertDatabaseHas('cash_register_sessions', ['id' => $session->id, 'status' => 'CLOSED', 'actual_cash' => null]);
        $this->assertDatabaseHas('cash_register_sessions', ['user_id' => $cashier->id, 'status' => 'OPEN', 'opening_cash' => 90000]);
    }

    public function test_manager_sees_own_cafe_history_and_filters_status_and_dates(): void
    {
        [$cashier, $session] = $this->scenario();
        $session->update(['status' => 'CLOSED', 'opened_at' => '2026-10-20 08:00:00', 'closed_at' => '2026-10-20 16:00:00', 'expected_cash' => 150000, 'actual_cash' => 140000, 'difference' => -10000, 'notes' => '<script>Counted</script>']);
        [$foreign, $foreignSession] = $this->scenario();
        $foreignSession->update(['notes' => 'Foreign secret']);
        $manager = User::factory()->create(['shop_id' => $cashier->shop_id, 'role' => 'manager']);
        $this->actingAs($manager)->get(route('admin.register.index', ['status' => 'SHORT', 'from' => '2026-10-20', 'to' => '2026-10-20']))->assertOk()->assertSee('<script>Counted</script>')->assertDontSee('<script>Counted</script>', false)->assertDontSee('Foreign secret');
        $this->get(route('admin.register.index', ['status' => 'BALANCED']))->assertOk()->assertDontSee('Counted');
        $this->get(route('admin.register.index', ['to' => '2026-10-20']))->assertOk();
    }

    #[TestWith(['actual_cash', -1])]
    #[TestWith(['actual_cash', 1.001])]
    #[TestWith(['actual_cash', 1000000000])]
    #[TestWith(['difference', 0])]
    #[TestWith(['expected_cash', 150000])]
    #[TestWith(['reconciliation_status', 'BALANCED'])]
    public function test_invalid_and_forged_financial_values_are_rejected(string $field, mixed $value): void
    {
        [$cashier, $session] = $this->scenario();
        $payload = ['actual_cash' => 150000];
        $payload[$field] = $value;
        $this->actingAs($cashier)->postJson(route('shift.close'), $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame('OPEN', $session->fresh()->status);
    }

    #[TestWith([100.29, 'SHORT', '-0.01'])]
    #[TestWith([100.31, 'OVER', '0.01'])]
    public function test_single_cent_discrepancy_is_not_rounded_away(float $actual, string $status, string $difference): void
    {
        [$cashier, $session] = $this->scenario();
        $session->update(['opening_cash' => 100.10, 'total_cash_sales' => 0.20]);
        $this->actingAs($cashier)->postJson(route('shift.close'), ['actual_cash' => $actual, 'notes' => 'Counted twice'])->assertOk()->assertJsonPath('session.reconciliation_status', $status);
        $this->assertSame($difference, $session->fresh()->difference);
    }

    public function test_invalid_history_filters_are_rejected(): void
    {
        [$cashier, $session] = $this->scenario();
        $this->actingAs($cashier)->getJson(route('admin.register.index', ['status' => 'UNKNOWN']))->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->getJson(route('admin.register.index', ['from' => '2026-10-21', 'to' => '2026-10-20']))->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_access_requires_permission_and_shop(): void
    {
        $this->getJson(route('admin.register.index'))->assertUnauthorized();
        [$cashier, $session] = $this->scenario();
        $cashier->update(['role' => 'barista']);
        $this->actingAs($cashier)->get(route('admin.register.index'))->assertForbidden();
        $this->postJson(route('shift.close'), ['actual_cash' => 150000])->assertForbidden();
        $cashier->update(['role' => 'owner', 'shop_id' => null]);
        $this->get(route('admin.register.index'))->assertForbidden();
    }

    public function test_html_closing_redirects_to_saved_result(): void
    {
        [$cashier, $session] = $this->scenario();
        $this->actingAs($cashier)->post(route('shift.close'), ['actual_cash' => 150000])->assertRedirect(route('admin.register.index'))->assertSessionHas('success');
        $this->get(route('admin.register.index'))->assertOk()->assertSee('Shift berhasil ditutup')->assertSee('Kas sesuai');
    }

    public function test_legacy_cash_movements_without_shop_column_use_session_register_scope(): void
    {
        [$cashier, $session] = $this->scenario();
        $this->movement($cashier, $session, 'CASH_IN', 25000);
        $this->movement($cashier, $session, 'CASH_OUT', 10000);
        $this->movement($cashier, $session, 'CASH_IN', 50000, true);
        [$otherCashier, $otherSession] = $this->scenario();
        $this->movement($otherCashier, $otherSession, 'CASH_IN', 900000);
        Schema::table('cash_drawer_transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('shop_id'));
        $this->actingAs($cashier)->get(route('admin.register.index'))->assertOk()->assertSee('165.000,00');
        $this->postJson(route('shift.close'), ['actual_cash' => 165000])->assertOk()->assertJsonPath('session.reconciliation_status', 'BALANCED');
        $this->assertSame('165000.00', $session->fresh()->expected_cash);
        $this->assertSame('OPEN', $otherSession->fresh()->status);
    }

    public function test_record_cash_out_successfully_records_transaction_and_updates_expected_cash(): void
    {
        [$cashier, $session] = $this->scenario();
        // Initial expected cash: opening (100.000) + cash sales (50.000) = 150.000

        $response = $this->actingAs($cashier)->postJson(route('shift.cash-out'), [
            'item' => 'Beli Es Batu',
            'amount' => 15000,
            'notes' => '2 kantong es kristal',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('breakdown.cash_out', 15000)
            ->assertJsonPath('breakdown.expected_cash', 135000);

        $this->assertDatabaseHas('cash_drawer_transactions', [
            'shop_id' => $cashier->shop_id,
            'user_id' => $cashier->id,
            'cash_register_session_id' => $session->id,
            'type' => 'CASH_OUT',
            'amount' => 15000,
            'description' => 'Beli Es Batu - 2 kantong es kristal',
        ]);

        // Verifikasi pada halaman rekonsiliasi kas
        $this->actingAs($cashier)->get(route('admin.register.index'))
            ->assertOk()
            ->assertSee('135.000,00')
            ->assertSee('15.000,00')
            ->assertSee('Beli Es Batu - 2 kantong es kristal');
    }

    public function test_record_cash_out_validates_required_fields(): void
    {
        [$cashier] = $this->scenario();

        $response = $this->actingAs($cashier)->postJson(route('shift.cash-out'), [
            'item' => '',
            'amount' => 0,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['item', 'amount']);
    }

    public function test_record_cash_out_fails_if_no_active_shift(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $cashier = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);

        $response = $this->actingAs($cashier)->postJson(route('shift.cash-out'), [
            'item' => 'Beli Gas',
            'amount' => 22000,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_record_cash_out_succeeds_even_when_legacy_table_lacks_user_id_and_shop_id_columns(): void
    {
        [$cashier, $session] = $this->scenario();

        Schema::table('cash_drawer_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_id');
            $table->dropConstrainedForeignId('user_id');
        });

        $response = $this->actingAs($cashier)->postJson(route('shift.cash-out'), [
            'item' => 'Beli Es Kristal',
            'amount' => 20000,
            'notes' => 'Kas keluar legacy',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('breakdown.cash_out', 20000)
            ->assertJsonPath('breakdown.expected_cash', 130000);

        $this->assertDatabaseHas('cash_drawer_transactions', [
            'cash_register_session_id' => $session->id,
            'type' => 'CASH_OUT',
            'amount' => 20000,
            'description' => 'Beli Es Kristal - Kas keluar legacy',
        ]);
    }

    public function test_open_shift_reuses_existing_active_session_without_error(): void
    {
        [$cashier, $session] = $this->scenario();

        $this->actingAs($cashier)
            ->from(route('admin.register.index'))
            ->post(route('shift.open'), ['opening_cash' => 100000])
            ->assertRedirect(route('admin.register.index'))
            ->assertSessionHas('success', 'Petty Cash harian sudah aktif dan otomatis digunakan.');

        $this->actingAs($cashier)
            ->postJson(route('shift.open'), ['opening_cash' => 100000])
            ->assertOk()
            ->assertJson(['success' => true, 'reused' => true])
            ->assertJsonPath('session.id', $session->id);
        $this->assertDatabaseCount('cash_register_sessions', 1);
    }

    public function test_daily_petty_cash_is_shared_across_outlet_devices_and_owner_is_never_blocked(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $cashier1 = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $cashier2 = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);

        // Owner never sees blocking Petty Cash modal even before any shift is opened
        $this->actingAs($owner)->get(route('admin.pos.index'))
            ->assertOk()
            ->assertViewHas('requiresShiftGate', false);

        // Cashier1 fills daily Petty Cash once
        $this->actingAs($cashier1)->get(route('admin.pos.index'))
            ->assertOk()
            ->assertViewHas('requiresShiftGate', true);
        $this->actingAs($cashier1)->postJson(route('shift.open'), ['opening_cash' => 150000])
            ->assertOk();

        // Cashier2 on another device automatically shares the open daily session (not prompted again) & sees it on Hitung Uang Kas
        $this->actingAs($cashier2)->get(route('admin.pos.index'))
            ->assertOk()
            ->assertViewHas('requiresShiftGate', false);
        $this->actingAs($cashier2)->get(route('admin.register.index'))
            ->assertOk()
            ->assertSee('150.000');

        // Concurrent shift.open from Cashier2 reuses the active session without throwing error
        $this->actingAs($cashier2)->postJson(route('shift.open'), ['opening_cash' => 150000])
            ->assertOk()
            ->assertJsonPath('reused', true);
    }

    public function test_cash_in_and_cash_out_movements_update_petty_cash_balance(): void
    {
        [$cashier, $session] = $this->scenario();

        // Top Up / Kas Masuk (CASH_IN)
        $this->actingAs($cashier)->postJson(route('shift.cash-out'), [
            'type' => 'CASH_IN',
            'item' => 'Top Up Kembalian',
            'category' => 'Kembalian',
            'amount' => '50.000',
            'notes' => 'Tambahan pecahan kecil',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaction.type', 'CASH_IN')
            ->assertJsonPath('breakdown.cash_in', 50000)
            ->assertJsonPath('breakdown.petty_cash_balance', 150000);

        // Pengeluaran Kecil (CASH_OUT)
        $this->actingAs($cashier)->postJson(route('shift.cash-out'), [
            'type' => 'CASH_OUT',
            'item' => 'Beli Es Batu',
            'category' => 'Operasional',
            'amount' => 15000,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaction.type', 'CASH_OUT')
            ->assertJsonPath('breakdown.cash_out', 15000)
            ->assertJsonPath('breakdown.petty_cash_balance', 135000);

        $this->assertDatabaseHas('cash_drawer_transactions', [
            'cash_register_session_id' => $session->id,
            'type' => 'CASH_IN',
            'amount' => 50000,
        ]);
        $this->assertDatabaseHas('cash_drawer_transactions', [
            'cash_register_session_id' => $session->id,
            'type' => 'CASH_OUT',
            'amount' => 15000,
        ]);
    }

    public function test_outlet_history_visibility_tabs_and_timezone_date_filter(): void
    {
        [$cashier, $session] = $this->scenario();
        $cashier->shop->forceFill(['branches_enabled' => true])->save();
        $branch = Branch::factory()->create(['shop_id' => $cashier->shop_id, 'is_active' => true]);
        $session->register->forceFill(['branch_id' => $branch->id])->save();
        $outlet = User::factory()->create([
            'shop_id' => $cashier->shop_id,
            'role' => 'outlet',
            'outlet_branch_id' => $branch->id,
            'outlet_password_pending' => false,
            'is_active' => true,
        ]);

        // Shift opened at 2026-12-11 06:00 WITA (which is 2026-12-10 22:00 UTC)
        $session->update([
            'opened_at' => CarbonImmutable::parse('2026-12-11 06:00:00', 'Asia/Makassar')->utc(),
            'status' => 'CLOSED',
            'closed_at' => CarbonImmutable::parse('2026-12-11 14:00:00', 'Asia/Makassar')->utc(),
            'expected_cash' => 150000,
            'actual_cash' => 150000,
            'difference' => 0,
        ]);

        // All 4 tabs are accepted without validation redirect
        foreach (['hitung', 'petty', 'pendapatan', 'riwayat'] as $tab) {
            $this->actingAs($outlet)->get(route('admin.register.index', ['tab' => $tab]))->assertOk();
        }

        // Outlet account can see cashier's closed shift in Riwayat Tutup Kasir for local date 2026-12-11
        $this->actingAs($outlet)->get(route('admin.register.index', [
            'tab' => 'riwayat',
            'from' => '2026-12-11',
            'to' => '2026-12-11',
        ]))
            ->assertOk()
            ->assertSee('Shift #'.$session->id)
            ->assertSee($cashier->name);
    }

    public function test_branch_register_index_renders_shift_with_and_without_void_transactions(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branch = app(ManageBranches::class)->enable($shop, 'Outlet Utama');
        $register = CashRegister::where('branch_id', $branch->id)->firstOrFail();
        $session = CashRegisterSession::create([
            'cash_register_id' => $register->id,
            'user_id' => $owner->id,
            'opened_at' => now(),
            'status' => 'OPEN',
            'opening_cash' => 100000,
            'expected_cash' => 100000,
            'actual_cash' => 0,
            'difference' => 0,
        ]);

        // 1. Shift tanpa void tetap tampil normal
        $this->actingAs($owner)
            ->get(route('branch.admin.register.index', ['operatingBranch' => $branch->slug]))
            ->assertOk()
            ->assertViewHas('voidSummary', [
                'count' => 0,
                'total_void_amount' => 0.0,
                'cash_refund_amount' => 0.0,
                'non_cash_refund_amount' => 0.0,
            ]);

        // 2. Shift dengan transaksi void terkait order tetap tampil tanpa kolom orders.order_number
        $order = Order::create([
            'shop_id' => $shop->id,
            'branch_id' => $branch->id,
            'customer_name' => 'Pelanggan Void',
            'payment_method' => 'CASH',
            'subtotal' => 45000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'service_charge_amount' => 0,
            'grand_total' => 45000,
            'total_cogs' => 15000,
            'order_status' => 'VOIDED',
            'payment_status' => 'REFUNDED',
            'fulfillment_type' => 'TAKEAWAY',
        ]);

        $reason = VoidReason::create([
            'code' => 'CUSTOMER_CANCEL_TEST',
            'label' => 'Batal Pelanggan',
            'requires_note' => false,
            'requires_approval' => false,
            'default_stock_action' => 'restock',
            'is_active' => true,
        ]);

        VoidTransaction::create([
            'shop_id' => $shop->id,
            'branch_id' => $branch->id,
            'void_number' => 'VOID-TEST-001',
            'order_id' => $order->id,
            'cash_register_session_id' => $session->id,
            'scope' => 'order',
            'void_reason_id' => $reason->id,
            'reason_code' => $reason->code,
            'total_void_amount' => 45000,
            'cash_refund_amount' => 30000,
            'non_cash_refund_amount' => 15000,
            'requested_by' => $owner->id,
            'approved_by' => $owner->id,
            'voided_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('branch.admin.register.index', ['operatingBranch' => $branch->slug]))
            ->assertOk()
            ->assertSee('VOID-TEST-001')
            ->assertSee('#'.$order->id)
            ->assertSee('45.000')
            ->assertSee('30.000')
            ->assertSee('15.000')
            ->assertViewHas('voidSummary', [
                'count' => 1,
                'total_void_amount' => 45000.0,
                'cash_refund_amount' => 30000.0,
                'non_cash_refund_amount' => 15000.0,
            ]);
    }

    /** @return array{User, CashRegisterSession} */
    private function scenario(): array
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $cashier = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $register = CashRegister::create(['shop_id' => $shop->id, 'name' => 'Register', 'is_active' => true]);
        $session = CashRegisterSession::create(['cash_register_id' => $register->id, 'user_id' => $cashier->id, 'opened_at' => now(), 'status' => 'OPEN', 'opening_cash' => 100000, 'total_cash_sales' => 50000, 'total_qris_sales' => 70000, 'total_other_sales' => 30000, 'actual_cash' => 0, 'difference' => 0]);

        return [$cashier, $session];
    }

    private function movement(User $cashier, CashRegisterSession $session, string $type, float $amount, bool $cancelled = false): void
    {
        DB::table('cash_drawer_transactions')->insert(['shop_id' => $cashier->shop_id, 'user_id' => $cashier->id, 'cash_register_session_id' => $session->id, 'type' => $type, 'amount' => $amount, 'description' => 'Test', 'cancelled_at' => $cancelled ? now() : null]);
    }
}
