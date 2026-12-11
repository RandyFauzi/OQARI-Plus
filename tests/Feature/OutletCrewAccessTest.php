<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutletCrewAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_creates_only_missing_active_outlet_accounts_and_owner_can_issue_initial_password_once(): void
    {
        $shop = $this->business();
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $crew = $this->cashier($shop)->fresh();
        $new = Branch::factory()->create(['shop_id' => $shop->id]);
        $ready = Branch::factory()->create(['shop_id' => $shop->id]);
        $inactive = Branch::factory()->create(['shop_id' => $shop->id, 'is_active' => false]);
        $existing = $this->outlet($shop, $ready)->fresh();
        $dummy = User::factory()->create(['email' => 'outlet-'.$new->id.'@outlet.oqari.test'])->fresh();
        $otherOwner = User::factory()->create(['shop_id' => $this->business()->id, 'role' => 'owner']);

        $migration = require database_path('migrations/2026_12_05_133856_provision_existing_outlet_accounts.php');
        $migration->up();
        $migration->up();

        $account = User::where('outlet_branch_id', $new->id)->sole();
        $this->assertTrue($account->outlet_password_pending);
        $this->assertFalse($account->canUseMainLogin());
        $this->assertNotSame($dummy->email, $account->email);
        $this->assertDatabaseMissing('users', ['outlet_branch_id' => $inactive->id]);
        $this->assertSame($existing->getAttributes(), $existing->fresh()->getAttributes());
        $this->assertSame($dummy->getAttributes(), $dummy->fresh()->getAttributes());
        $this->assertSame($crew->getAttributes(), $crew->fresh()->getAttributes());

        $initialPassword = route('admin.branches.access.initial-password', $new);
        $this->actingAs($otherOwner)->post($initialPassword)->assertNotFound();
        $this->actingAs($crew)->post($initialPassword)->assertForbidden();
        $this->actingAs($owner)->get(route('admin.branches.index'))->assertOk()->assertSee('Aktifkan Login Outlet');
        $this->postJson(route('admin.branches.access.enable'))->assertUnprocessable()->assertJsonValidationErrors('activation');
        $issued = $this->post($initialPassword)->assertOk()->assertSee($account->email);
        $this->assertStringContainsString('no-store', (string) $issued->headers->get('Cache-Control'));
        $password = $issued->viewData('password');
        $this->assertTrue(Hash::check($password, $account->fresh()->password));
        $this->assertFalse($account->fresh()->outlet_password_pending);
        $this->post($initialPassword)->assertConflict();
        $this->get(route('admin.branches.index'))->assertOk()->assertDontSee($password);

        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login'), ['email' => $account->email, 'password' => $password])
            ->assertRedirect(route('admin.outlet.dashboard'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_owner_can_prepare_accounts_and_switch_a_business_to_outlet_only_pos(): void
    {
        $shop = $this->business();
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $cashier = $this->cashier($shop);
        $branch = Branch::factory()->create(['shop_id' => $shop->id]);
        $outside = Branch::factory()->create();

        $this->actingAs($owner)->get(route('admin.branches.index'))->assertOk()->assertSee($branch->name)->assertDontSee($outside->name);
        $this->postJson(route('admin.branches.access.enable'))->assertUnprocessable()->assertJsonValidationErrors('activation');
        $account = ['email' => 'outlet@example.test', 'password' => 'Outlet-Password123'];
        $this->put(route('admin.branches.update', $outside), [
            'name' => $outside->name,
            'outlet_email' => $account['email'],
            'outlet_password' => $account['password'],
        ])->assertNotFound();
        $this->put(route('admin.branches.update', $branch), [
            'name' => $branch->name,
            'outlet_email' => $account['email'],
            'outlet_password' => $account['password'],
        ])->assertSessionHasNoErrors();
        $this->put(route('admin.users.update', $cashier), [
            'name' => $cashier->name,
            'email' => $cashier->email,
            'role' => $cashier->role,
            'crew_pin' => '654321',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('654321', $cashier->fresh()->crew_pin_hash));
        $this->post(route('admin.branches.access.enable'))->assertSessionHasNoErrors();
        $this->assertTrue($shop->fresh()->outlet_login_enabled);
        $this->assertDatabaseHas('users', ['id' => $cashier->id, 'email' => $cashier->email, 'role' => 'cashier']);

        $this->get('/cabang/'.$branch->slug.'/admin/pos')->assertForbidden();
        $this->post(route('logout'))->assertRedirect();

        $this->postJson(route('login'), ['email' => $cashier->email, 'password' => 'password'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();
        $this->post(route('login'), $account)->assertRedirect(route('admin.outlet.dashboard'));
        $this->get(route('admin.outlet.dashboard'))->assertOk()->assertSee('Masuk Crew');
    }

    public function test_crew_can_work_across_outlets_without_memberships_and_logout_keeps_the_tablet_signed_in(): void
    {
        $shop = $this->business();
        $shop->forceFill(['outlet_login_enabled' => true])->save();
        $first = Branch::factory()->create(['shop_id' => $shop->id]);
        $second = Branch::factory()->create(['shop_id' => $shop->id]);
        $firstOutlet = $this->outlet($shop, $first);
        $secondOutlet = $this->outlet($shop, $second);
        $crew = $this->cashier($shop);
        $outsider = $this->cashier($this->business());

        $this->actingAs($firstOutlet)->get('/cabang/'.$second->slug.'/admin/outlet/dashboard')->assertNotFound();
        $this->get(route('admin.pos.index'))->assertForbidden();
        $this->post(route('admin.outlet.crew.login'), ['crew_id' => $outsider->id, 'password' => '123456'])->assertSessionHasErrors('crew_id');

        $this->post(route('admin.outlet.crew.login'), ['crew_id' => $crew->id, 'password' => '123456'])->assertRedirect();
        $this->get('/cabang/'.$first->slug.'/admin/outlet/dashboard')->assertOk()->assertSee($crew->name)->assertSee('Buka POS');
        $this->get('/cabang/'.$first->slug.'/admin/my-schedule')->assertOk()->assertSee($crew->name);
        $this->postJson('/cabang/'.$first->slug.'/admin/attendance', ['type' => 'check_in'])->assertOk();
        $this->assertDatabaseHas('attendances', ['branch_id' => $first->id, 'user_id' => $crew->id]);
        $this->delete('/cabang/'.$first->slug.'/admin/outlet/crew')->assertRedirect();
        $this->assertAuthenticatedAs($firstOutlet);
        $this->assertDatabaseHas('outlet_crew_sessions', ['crew_user_id' => $crew->id, 'branch_id' => $first->id]);
        $this->get('/cabang/'.$first->slug.'/admin/pos')->assertForbidden();

        $this->actingAs($secondOutlet)->post('/cabang/'.$second->slug.'/admin/outlet/crew', ['crew_id' => $crew->id, 'password' => '123456'])->assertRedirect();
        $this->get('/cabang/'.$second->slug.'/admin/outlet/dashboard')->assertOk()->assertSee($crew->name);
        $this->postJson('/cabang/'.$second->slug.'/admin/attendance', ['type' => 'check_out'])->assertUnprocessable();
        $this->assertDatabaseHas('outlet_crew_sessions', ['crew_user_id' => $crew->id, 'branch_id' => $second->id, 'ended_at' => null]);
        $this->assertDatabaseMissing('branch_memberships', ['user_id' => $crew->id]);

        $this->travel(9)->hours();
        $this->get('/cabang/'.$second->slug.'/admin/pos')->assertForbidden();
        $this->assertAuthenticatedAs($secondOutlet);
    }

    public function test_offline_pos_sync_uses_original_operator_after_crew_changes(): void
    {
        $shop = $this->business();
        $branch = Branch::factory()->create(['shop_id' => $shop->id]);
        $outlet = $this->outlet($shop, $branch);
        $first = $this->cashier($shop);
        $second = $this->cashier($shop);
        $prefix = '/cabang/'.$branch->slug;
        $register = CashRegister::create(['shop_id' => $shop->id, 'branch_id' => $branch->id, 'name' => 'Terminal A', 'is_active' => true]);
        $product = Product::factory()->create(['shop_id' => $shop->id, 'price' => 20000]);

        $this->actingAs($outlet)->post($prefix.'/admin/outlet/crew', ['crew_id' => $first->id, 'password' => '123456'])->assertRedirect();
        $this->postJson($prefix.'/shift/open', ['opening_cash' => 100000, 'register_id' => $register->id])->assertOk();
        $shift = CashRegisterSession::where('user_id', $outlet->id)->firstOrFail();
        $page = $this->get($prefix.'/admin/pos')->assertOk();
        preg_match('/operatorTicket: \x27([^\x27]+)\x27/', $page->getContent(), $match);
        $this->assertNotEmpty($match[1] ?? null);
        $ticket = json_decode('"'.$match[1].'"', true, flags: JSON_THROW_ON_ERROR);

        $this->delete($prefix.'/admin/outlet/crew')->assertRedirect();
        $this->post($prefix.'/admin/outlet/crew', ['crew_id' => $second->id, 'password' => '123456'])->assertRedirect();
        $payload = [
            'request_id' => (string) Str::uuid(),
            'register_session_id' => $shift->id,
            'offline_created_at' => now()->toIso8601String(),
            'items' => [['id' => $product->id, 'qty' => 1]],
            'payment_method' => 'CASH',
            'amount_paid' => 20000,
        ];
        $this->postJson($prefix.'/admin/pos/orders/sync-offline', $payload)->assertUnprocessable()->assertJsonValidationErrors('operator_ticket');
        $this->postJson($prefix.'/admin/pos/orders/sync-offline', $payload + ['operator_ticket' => $ticket])->assertOk();
        $this->assertDatabaseHas('orders', ['branch_id' => $branch->id, 'operator_id' => $first->id, 'payment_status' => 'PAID']);

        $this->delete($prefix.'/admin/outlet/crew')->assertRedirect();
        $this->postJson($prefix.'/shift/close', ['actual_cash' => 120000, 'session_id' => $shift->id])->assertOk();
        $this->assertDatabaseHas('cash_register_sessions', ['id' => $shift->id, 'status' => 'CLOSED']);
    }

    public function test_crew_cannot_use_main_login_and_follows_dynamic_outlet_placement(): void
    {
        $shop = $this->business();
        $branchA = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet A']);
        $branchB = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet B']);
        $outletA = $this->outlet($shop, $branchA);
        $outletB = $this->outlet($shop, $branchB);
        $crew = $this->cashier($shop);
        $warehouse = User::factory()->create(['shop_id' => $shop->id, 'role' => 'warehouse']);

        // Crew cannot log in on main /login page even when outlet_login_enabled is false
        $this->postJson(route('login'), ['email' => $crew->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();

        // Warehouse / non-crew back-office accounts can still log in on /login
        $this->post(route('login'), ['email' => $warehouse->email, 'password' => 'password'])->assertRedirect();
        $this->post(route('logout'))->assertRedirect();

        // Crew logs into Outlet A -> session & placement detected at Branch A
        $this->actingAs($outletA)->get(route('admin.outlet.dashboard'))->assertOk()->assertSee($crew->name);
        $this->post('/cabang/'.$branchA->slug.'/admin/outlet/crew', ['crew_id' => $crew->id, 'password' => '123456'])
            ->assertRedirect(route('admin.outlet.dashboard'));
        $this->assertDatabaseHas('outlet_crew_sessions', ['outlet_user_id' => $outletA->id, 'crew_user_id' => $crew->id, 'branch_id' => $branchA->id]);
        $this->delete('/cabang/'.$branchA->slug.'/admin/outlet/crew')->assertRedirect();

        // Same Crew logs into Outlet B -> session & placement detected at Branch B
        $this->actingAs($outletB)->post('/cabang/'.$branchB->slug.'/admin/outlet/crew', ['crew_id' => $crew->id, 'password' => '123456'])
            ->assertRedirect(route('admin.outlet.dashboard'));
        $this->assertDatabaseHas('outlet_crew_sessions', ['outlet_user_id' => $outletB->id, 'crew_user_id' => $crew->id, 'branch_id' => $branchB->id]);
    }

    protected function tearDown(): void
    {
        $this->app?->make(BranchContext::class)->clear();
        parent::tearDown();
    }

    private function business(): Shop
    {
        return Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
    }

    private function cashier(Shop $shop): User
    {
        return User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier', 'crew_pin_hash' => Hash::make('123456')]);
    }

    private function outlet(Shop $shop, Branch $branch): User
    {
        return User::factory()->create(['shop_id' => $shop->id, 'role' => 'outlet', 'outlet_branch_id' => $branch->id]);
    }
}
