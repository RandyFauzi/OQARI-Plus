<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\FinancialJournal;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_belongs_to_shop_blocks_cross_tenant_write_when_authenticated(): void
    {
        $shopA = Shop::factory()->create();
        $shopB = Shop::factory()->create();
        $userA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'owner']);

        $this->actingAs($userA);

        try {
            Category::create([
                'shop_id' => $shopB->id,
                'name' => 'Cross Tenant Category',
            ]);
            $this->fail('Expected NotFoundHttpException was not thrown.');
        } catch (NotFoundHttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }

        $this->assertDatabaseMissing('categories', [
            'shop_id' => $shopB->id,
            'name' => 'Cross Tenant Category',
        ]);
    }

    public function test_belongs_to_shop_auto_fills_shop_id_and_scopes_queries_to_authenticated_shop(): void
    {
        $shopA = Shop::factory()->create();
        $shopB = Shop::factory()->create();
        $userA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'owner']);
        $userB = User::factory()->create(['shop_id' => $shopB->id, 'role' => 'owner']);

        $this->actingAs($userA);
        $catA = Category::create(['name' => 'Category A']);
        $this->assertSame($shopA->id, $catA->shop_id);

        $this->actingAs($userB);
        $catB = Category::create(['name' => 'Category B']);
        $this->assertSame($shopB->id, $catB->shop_id);

        $this->actingAs($userA);
        $visibleIds = Category::query()->pluck('id')->all();

        $this->assertSame([$catA->id], $visibleIds);
    }

    public function test_resolve_branch_returns_forbidden_when_outlet_user_has_no_shop(): void
    {
        $outletUser = User::factory()->create([
            'shop_id' => null,
            'role' => 'outlet',
            'outlet_branch_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($outletUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_branch_manager_cannot_create_or_delete_financial_journal_for_another_branch(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $branchA = Branch::factory()->create(['shop_id' => $shop->id, 'is_active' => true]);
        $branchB = Branch::factory()->create(['shop_id' => $shop->id, 'is_active' => true]);

        $managerA = User::factory()->create(['shop_id' => $shop->id, 'role' => 'manager', 'permissions' => ['view-reports']]);
        $branchA->memberships()->create(['user_id' => $managerA->id, 'role' => 'manager']);

        $journalB = FinancialJournal::create([
            'shop_id' => $shop->id,
            'branch_id' => $branchB->id,
            'entry_date' => now()->toDateString(),
            'type' => FinancialJournal::TypeExpense,
            'category' => 'Beban Operasional',
            'payment_method' => 'CASH',
            'amount' => 10000,
            'description' => 'Pengeluaran Cabang B',
        ]);

        $this->actingAs($managerA)
            ->post(route('branch.admin.reports.journals.store', ['operatingBranch' => $branchA->slug]), [
                'entry_date' => now()->toDateString(),
                'branch_id' => $branchB->id,
                'type' => FinancialJournal::TypeExpense,
                'category' => 'Beban Operasional',
                'payment_method' => 'CASH',
                'amount' => 50000,
                'description' => 'Cross branch attempt',
            ])
            ->assertForbidden();

        $this->delete(route('branch.admin.reports.journals.destroy', ['operatingBranch' => $branchA->slug, 'id' => $journalB->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('financial_journals', ['id' => $journalB->id, 'deleted_at' => null]);
    }
}
