<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\CashRegisterSession;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OutletTerminalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_outlet_account_without_crew_login_can_access_pos_and_operational_pages_but_not_personal_pages(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'is_active' => true]);
        $outlet = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'outlet',
            'outlet_branch_id' => $branch->id,
            'outlet_password_pending' => false,
            'is_active' => true,
        ]);

        // Non-personal operational routes are accessible without crew login
        $this->actingAs($outlet)->get(route('admin.outlet.dashboard'))->assertOk();
        $this->actingAs($outlet)->get(route('admin.pos.index'))->assertOk();
        $this->actingAs($outlet)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($outlet)->get(route('admin.kitchen.index'))->assertOk();
        $this->actingAs($outlet)->get(route('admin.register.index'))->assertOk();
        $this->actingAs($outlet)->get(route('admin.inventory.index'))->assertOk();

        // Personal crew routes still require crew login
        $this->actingAs($outlet)->get(route('admin.attendance.index'))->assertForbidden();
        $this->actingAs($outlet)->get(route('admin.my-schedule'))->assertForbidden();
    }

    public function test_outlet_account_without_crew_login_can_submit_pos_order(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'is_active' => true]);
        $outlet = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'outlet',
            'outlet_branch_id' => $branch->id,
            'outlet_password_pending' => false,
            'is_active' => true,
        ]);

        $register = CashRegister::create([
            'shop_id' => $shop->id,
            'branch_id' => $branch->id,
            'name' => 'Kasir 1',
            'is_active' => true,
        ]);
        CashRegisterSession::create([
            'shop_id' => $shop->id,
            'branch_id' => $branch->id,
            'cash_register_id' => $register->id,
            'user_id' => $outlet->id,
            'opening_cash' => 100000,
            'status' => 'OPEN',
            'opened_at' => now(),
        ]);

        $category = Category::factory()->create(['shop_id' => $shop->id, 'name' => 'Minuman']);
        $product = Product::factory()->create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Kopi Susu',
            'price' => 20000,
        ]);

        $this->actingAs($outlet)
            ->postJson(route('admin.pos.orders.submit'), [
                'request_id' => '00000000-0000-4000-8000-000000000001',
                'items' => [['id' => $product->id, 'qty' => 1]],
                'payment_method' => 'CASH',
                'amount_paid' => 20000,
                'fulfillment_type' => 'TAKEAWAY',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_outlet_account_with_crew_login_unlocks_personal_attendance_and_schedule(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'is_active' => true]);
        $outlet = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'outlet',
            'outlet_branch_id' => $branch->id,
            'outlet_password_pending' => false,
            'is_active' => true,
        ]);
        User::factory()->create([
            'shop_id' => $shop->id,
            'email' => null,
            'password' => null,
            'staff_code' => 'STF-005',
            'role' => 'cashier',
            'crew_pin_hash' => Hash::make('123456'),
            'is_active' => true,
        ]);

        $this->actingAs($outlet)
            ->post(route('admin.outlet.crew.login'), [
                'staff_code' => 'STF-005',
                'password' => '123456',
            ])
            ->assertRedirect(route('admin.outlet.dashboard'));

        $this->actingAs($outlet)->get(route('admin.attendance.index'))->assertOk();
        $this->actingAs($outlet)->get(route('admin.my-schedule'))->assertOk();
    }
}
